<?php

namespace App\Services;

use App\Mail\SquadInvitationMail;
use App\Models\HackathonGroup;
use App\Models\Project;
use App\Models\Squad;
use App\Models\SquadInvitation;
use App\Models\User;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SquadService
{
    /**
     * Cria um novo Squad. Todo Squad possui obrigatoriamente um líder.
     */
    public function createSquad(User $creator, array $data, bool $createdByOrganization = false): Squad
    {
        $name = trim($data['name'] ?? '');
        if ($name === '') {
            throw new Exception('O nome do squad é obrigatório.');
        }

        $slug = $this->generateUniqueSlug($name);
        $logoPath = null;

        if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $logoPath = $data['logo']->store('squads/logos', 'public');
        } elseif (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            $logoPath = $data['image']->store('squads/logos', 'public');
        } elseif (!empty($data['logo']) && is_string($data['logo'])) {
            $logoPath = $data['logo'];
        }

        $technologies = isset($data['technologies'])
            ? (is_array($data['technologies']) ? $data['technologies'] : (json_decode($data['technologies'], true) ?: []))
            : [];

        $leaderId = !empty($data['leader_id']) ? $data['leader_id'] : $creator->id;
        $leader = User::findOrFail($leaderId);

        return DB::transaction(function () use ($creator, $leader, $data, $name, $slug, $logoPath, $technologies, $createdByOrganization) {
            $squad = Squad::create([
                'creator_id' => $creator->id,
                'leader_id' => $leader->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'logo' => $logoPath,
                'area_of_focus' => $data['area_of_focus'] ?? null,
                'technologies' => $technologies,
                'created_by_organization' => $createdByOrganization,
            ]);

            // Vincula o líder obrigatório
            $squad->members()->attach($leader->id, [
                'id' => (string) Str::uuid(),
                'role' => 'leader',
                'joined_at' => now(),
            ]);

            // Se o criador for diferente do líder e não for criação administrativa, vincula-o como membro
            if ($creator->id !== $leader->id && !$createdByOrganization) {
                $squad->members()->syncWithoutDetaching([
                    $creator->id => [
                        'id' => (string) Str::uuid(),
                        'role' => 'member',
                        'joined_at' => now(),
                    ],
                ]);
            }

            // Convites iniciais (enviados pelo líder)
            if (!empty($data['invite_emails'])) {
                $emails = is_array($data['invite_emails'])
                    ? $data['invite_emails']
                    : preg_split('/[\s,;]+/', (string) $data['invite_emails'], -1, PREG_SPLIT_NO_EMPTY);

                foreach ($emails as $email) {
                    $email = trim($email);
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        try {
                            $this->inviteMember($squad, $leader, $email);
                        } catch (Exception $e) {
                            Log::warning("Falha ao enviar convite inicial de squad para {$email}: {$e->getMessage()}");
                        }
                    }
                }
            }

            AuditService::log('squad.created', $squad, null, [
                'name' => $squad->name,
                'leader_id' => $squad->leader_id,
                'created_by_organization' => $createdByOrganization,
            ]);

            return $squad->load(['members', 'leader', 'creator']);
        });
    }

    /**
     * Atualiza dados do Squad (apenas líder).
     */
    public function updateSquad(Squad $squad, array $data, User $actor): Squad
    {
        $this->authorizeLeader($squad, $actor);

        $updateData = [];

        if (isset($data['name']) && trim($data['name']) !== '') {
            $newName = trim($data['name']);
            $updateData['name'] = $newName;
            if ($newName !== $squad->name) {
                $updateData['slug'] = $this->generateUniqueSlug($newName, $squad->id);
            }
        }

        if (array_key_exists('description', $data)) {
            $updateData['description'] = $data['description'];
        }

        if (array_key_exists('area_of_focus', $data)) {
            $updateData['area_of_focus'] = $data['area_of_focus'];
        }

        if (array_key_exists('technologies', $data)) {
            $updateData['technologies'] = is_array($data['technologies'])
                ? $data['technologies']
                : (json_decode($data['technologies'], true) ?: []);
        }

        if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
            if ($squad->logo && Storage::disk('public')->exists($squad->logo)) {
                Storage::disk('public')->delete($squad->logo);
            }
            $updateData['logo'] = $data['logo']->store('squads/logos', 'public');
        } elseif (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($squad->logo && Storage::disk('public')->exists($squad->logo)) {
                Storage::disk('public')->delete($squad->logo);
            }
            $updateData['logo'] = $data['image']->store('squads/logos', 'public');
        }

        $oldValues = $squad->only(array_keys($updateData));
        $squad->update($updateData);

        AuditService::log('squad.updated', $squad, $oldValues, $updateData);

        return $squad->fresh(['members', 'leader', 'creator']);
    }

    /**
     * Exclui o Squad (apenas líder).
     */
    public function deleteSquad(Squad $squad, User $actor): void
    {
        $this->authorizeLeader($squad, $actor);

        DB::transaction(function () use ($squad) {
            $squad->invitations()->where('status', 'pending')->update(['status' => 'cancelled']);
            $squad->delete();

            AuditService::log('squad.deleted', $squad, ['name' => $squad->name], null);
        });
    }

    /**
     * Substituição da liderança feita exclusivamente pelo líder atual.
     */
    public function transferLeadership(Squad $squad, User $newLeader, User $actor): Squad
    {
        $this->authorizeLeader($squad, $actor);

        if ($squad->leader_id === $newLeader->id) {
            throw new Exception('Este integrante já é o líder atual do squad.');
        }

        if (!$squad->isMember($newLeader)) {
            throw new Exception('O novo líder deve ser um integrante ativo do squad.');
        }

        $oldLeaderId = $squad->leader_id;

        DB::transaction(function () use ($squad, $newLeader, $oldLeaderId, $actor) {
            if ($oldLeaderId && $squad->members()->where('users.id', $oldLeaderId)->exists()) {
                $squad->members()->updateExistingPivot($oldLeaderId, ['role' => 'member']);
            }

            $squad->members()->updateExistingPivot($newLeader->id, ['role' => 'leader']);
            $squad->update(['leader_id' => $newLeader->id]);

            // Sincroniza grupos em hackathons ativos (não finalizados)
            $activeGroups = HackathonGroup::where('origin_squad_id', $squad->id)
                ->whereHas('hackathon', fn ($q) => $q->whereNotIn('status', ['finished', 'cancelled']))
                ->get();

            foreach ($activeGroups as $group) {
                if ($group->members()->where('users.id', $newLeader->id)->exists()) {
                    if ($oldLeaderId && $group->members()->where('users.id', $oldLeaderId)->exists()) {
                        $group->members()->updateExistingPivot($oldLeaderId, ['role' => 'member']);
                    }
                    $group->members()->updateExistingPivot($newLeader->id, ['role' => 'leader']);
                    $group->update(['leader_id' => $newLeader->id]);
                }
            }

            AuditService::log('squad.leadership_transferred', $squad, [
                'leader_id' => $oldLeaderId,
            ], [
                'leader_id' => $newLeader->id,
                'transferred_by' => $actor->id,
            ]);
        });

        NotificationService::send(
            $newLeader,
            'Liderança de Squad transferida',
            "Você agora é o líder do squad '{$squad->name}'.",
            'squad_leadership_transferred',
            ['squad_id' => $squad->id]
        );

        return $squad->fresh(['members', 'leader', 'creator']);
    }

    /**
     * Convida integrante para o Squad (exclusivo do líder).
     */
    public function inviteMember(Squad $squad, User $actor, string $emailOrUsername): SquadInvitation
    {
        $this->authorizeLeader($squad, $actor);

        $identifier = trim($emailOrUsername);
        if ($identifier === '') {
            throw new Exception('Informe um e-mail ou nome de usuário válido.');
        }

        $invitee = User::where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        $email = $invitee ? $invitee->email : $identifier;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Usuário não encontrado e o identificador informado não é um e-mail válido.');
        }

        if ($invitee && $squad->isMember($invitee)) {
            throw new Exception('Este usuário já faz parte do squad.');
        }

        $existing = SquadInvitation::where('squad_id', $squad->id)
            ->where('status', 'pending')
            ->where(function ($q) use ($invitee, $email) {
                if ($invitee) {
                    $q->where('invitee_id', $invitee->id)->orWhere('email', $email);
                } else {
                    $q->where('email', $email);
                }
            })
            ->first();

        if ($existing) {
            if ($existing->isExpired()) {
                $existing->update(['status' => 'cancelled']);
            } else {
                throw new Exception('Já existe um convite pendente para este usuário neste squad.');
            }
        }

        $token = Str::random(48);

        $invitation = SquadInvitation::create([
            'squad_id' => $squad->id,
            'inviter_id' => $actor->id,
            'invitee_id' => $invitee?->id,
            'email' => $email,
            'type' => 'invite',
            'status' => 'pending',
            'token' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
        ]);

        if ($invitee) {
            NotificationService::send(
                $invitee,
                'Convite para Squad',
                "{$actor->name} convidou você para o squad '{$squad->name}'.",
                'squad_invitation',
                ['squad_id' => $squad->id, 'invitation_id' => $invitation->id, 'token' => $token]
            );
        }

        try {
            Mail::to($email)->send(new SquadInvitationMail($squad, $invitation, $actor, $token));
        } catch (Exception $e) {
            Log::warning("Falha ao enviar e-mail de convite de squad para {$email}: {$e->getMessage()}");
        }

        AuditService::log('squad.member_invited', $squad, null, [
            'invitation_id' => $invitation->id,
            'email' => $email,
            'invitee_id' => $invitee?->id,
        ]);

        $invitation->plainToken = $token;

        return $invitation;
    }

    public function resendInvitation(SquadInvitation $invitation, User $actor): SquadInvitation
    {
        $squad = $invitation->squad;
        $this->authorizeLeader($squad, $actor);

        if ($invitation->status !== 'pending') {
            throw new Exception('Apenas convites pendentes podem ser reenviados.');
        }

        $token = Str::random(48);
        $invitation->update([
            'token' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
        ]);

        try {
            Mail::to($invitation->email)->send(new SquadInvitationMail($squad, $invitation, $actor, $token));
        } catch (Exception $e) {
            Log::warning("Falha ao reenviar e-mail de convite de squad: {$e->getMessage()}");
        }

        $invitation->plainToken = $token;

        return $invitation;
    }

    public function cancelInvitation(SquadInvitation $invitation, User $actor): void
    {
        $squad = $invitation->squad;
        $this->authorizeLeader($squad, $actor);

        if ($invitation->status !== 'pending') {
            throw new Exception('Este convite não está mais pendente.');
        }

        $invitation->update(['status' => 'cancelled']);
    }

    public function acceptInvitation(SquadInvitation $invitation, User $user): Squad
    {
        $this->authorizeInvitee($invitation, $user);

        if ($invitation->status !== 'pending' || $invitation->isExpired()) {
            throw new Exception('Este convite não está mais disponível ou expirou.');
        }

        $squad = $invitation->squad;

        DB::transaction(function () use ($invitation, $squad, $user) {
            if (!$squad->isMember($user)) {
                $squad->members()->attach($user->id, [
                    'id' => (string) Str::uuid(),
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            $invitation->update([
                'status' => 'accepted',
                'invitee_id' => $user->id,
            ]);

            AuditService::log('squad.invitation_accepted', $squad, null, [
                'user_id' => $user->id,
                'invitation_id' => $invitation->id,
            ]);
        });

        return $squad->fresh(['members', 'leader']);
    }

    public function declineInvitation(SquadInvitation $invitation, User $user): void
    {
        $this->authorizeInvitee($invitation, $user);

        if ($invitation->status !== 'pending') {
            throw new Exception('Este convite já foi processado.');
        }

        $invitation->update(['status' => 'declined']);
    }

    public function acceptInvitationByToken(string $token, User $user): Squad
    {
        $hashed = hash('sha256', $token);
        $invitation = SquadInvitation::with('squad')
            ->where(function ($q) use ($token, $hashed) {
                $q->where('token', $hashed)->orWhere('token', $token);
            })
            ->where('status', 'pending')
            ->firstOrFail();

        return $this->acceptInvitation($invitation, $user);
    }

    public function declineInvitationByToken(string $token, User $user): void
    {
        $hashed = hash('sha256', $token);
        $invitation = SquadInvitation::where(function ($q) use ($token, $hashed) {
            $q->where('token', $hashed)->orWhere('token', $token);
        })
            ->where('status', 'pending')
            ->firstOrFail();

        $this->declineInvitation($invitation, $user);
    }

    /**
     * Remove um integrante (apenas o líder, que não pode remover a si mesmo).
     */
    public function removeMember(Squad $squad, User $member, User $actor): void
    {
        $this->authorizeLeader($squad, $actor);

        if ($squad->leader_id === $member->id) {
            throw new Exception('O líder não pode ser removido. Transfira a liderança antes.');
        }

        if (!$squad->isMember($member)) {
            throw new Exception('O usuário informado não faz parte deste squad.');
        }

        DB::transaction(function () use ($squad, $member, $actor) {
            $squad->members()->detach($member->id);

            AuditService::log('squad.member_removed', $squad, [
                'removed_user_id' => $member->id,
            ], [
                'removed_by' => $actor->id,
            ]);
        });
    }

    /**
     * Integrante sai do Squad.
     * Todo Squad precisa de líder: o líder só pode sair se for o último membro
     * ou após transferir a liderança para outro integrante.
     */
    public function leaveSquad(Squad $squad, User $user): void
    {
        if (!$squad->isMember($user)) {
            throw new Exception('Você não faz parte deste squad.');
        }

        $membersCount = $squad->members()->count();

        if ($squad->isLeader($user) && $membersCount > 1) {
            throw new Exception('Como líder do squad, transfira a liderança para outro integrante antes de sair.');
        }

        DB::transaction(function () use ($squad, $user, $membersCount) {
            $squad->members()->detach($user->id);

            if ($membersCount <= 1) {
                $squad->invitations()->where('status', 'pending')->update(['status' => 'cancelled']);
                $squad->delete();
            }

            AuditService::log('squad.member_left', $squad, ['user_id' => $user->id], null);
        });
    }

    /**
     * Retorna todos os projetos já desenvolvidos por este Squad.
     */
    public function getProjects(Squad $squad): Collection
    {
        $groupIds = $squad->hackathonGroups()->pluck('id');

        return Project::with(['hackathon.organization', 'group', 'result'])
            ->where(function ($query) use ($squad, $groupIds) {
                $query->where('squad_id', $squad->id);
                if ($groupIds->isNotEmpty()) {
                    $query->orWhereIn('hackathon_group_id', $groupIds);
                }
            })
            ->latest('submitted_at')
            ->latest('created_at')
            ->get();
    }

    /**
     * Retorna o histórico de participações em hackathons e colocações deste Squad.
     */
    public function getHackathonHistory(Squad $squad): Collection
    {
        $groups = HackathonGroup::with([
            'hackathon.organization',
            'members',
            'projects.result',
            'result',
        ])
            ->where('origin_squad_id', $squad->id)
            ->latest('created_at')
            ->get();

        return $groups->map(function (HackathonGroup $group) {
            $result = $group->result;
            $project = $group->projects->first();

            if (!$result && $project) {
                $result = $project->result;
            }

            return [
                'hackathon_group_id' => $group->id,
                'hackathon' => $group->hackathon ? [
                    'id' => $group->hackathon->id,
                    'title' => $group->hackathon->title,
                    'slug' => $group->hackathon->slug,
                    'status' => $group->hackathon->status,
                    'modality' => $group->hackathon->modality,
                    'start_date' => $group->hackathon->start_date,
                    'end_date' => $group->hackathon->end_date,
                    'organization' => $group->hackathon->organization ? [
                        'id' => $group->hackathon->organization->id,
                        'name' => $group->hackathon->organization->name,
                    ] : null,
                ] : null,
                'group_name' => $group->name,
                'status' => $group->status,
                'members' => $group->members->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'username' => $m->username,
                    'role' => $m->pivot?->role ?? 'member',
                ])->values(),
                'project' => $project ? [
                    'id' => $project->id,
                    'title' => $project->title,
                    'short_description' => $project->short_description,
                    'github_repository_url' => $project->github_repository_url,
                    'demo_url' => $project->demo_url,
                    'status' => $project->status,
                ] : null,
                'placement' => $result?->placement,
                'final_score' => $result?->final_score,
                'award_title' => $result?->award_title,
                'is_podium' => (bool) ($result?->is_podium ?? false),
                'published_at' => $result?->published_at,
                'participated_at' => $group->created_at,
            ];
        })->values();
    }

    private function authorizeLeader(Squad $squad, User $actor): void
    {
        if (!$squad->isLeader($actor)) {
            throw new Exception('Apenas o líder do squad pode executar esta ação.');
        }
    }

    private function authorizeInvitee(SquadInvitation $invitation, User $user): void
    {
        $matchesId = $invitation->invitee_id && $invitation->invitee_id === $user->id;
        $matchesEmail = $invitation->email && strtolower($invitation->email) === strtolower($user->email);

        if (!$matchesId && !$matchesEmail) {
            throw new Exception('Este convite não foi direcionado à sua conta.');
        }
    }

    private function generateUniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'squad';
        $slug = $base;
        $counter = 1;

        while (
            Squad::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
