<?php

namespace App\Services;

use App\Models\Guild;
use App\Models\Hackathon;
use App\Models\HackathonGroup;
use App\Models\HackathonRegistration;
use App\Models\Squad;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationService
{
    /**
     * Valida se o hackathon está com o período de inscrições ativo
     */
    public function validateRegistrationWindow(Hackathon $hackathon): void
    {
        if ($hackathon->status === 'draft') {
            throw new Exception('Este Hackathon ainda está em rascunho e não aceita inscrições.');
        }

        if ($hackathon->status === 'finished') {
            throw new Exception('Este Hackathon já foi encerrado.');
        }

        $now = Carbon::now();

        if ($hackathon->registration_start_date && $now->lt($hackathon->registration_start_date)) {
            $formattedStart = $hackathon->registration_start_date->format('d/m/Y H:i');
            throw new Exception("As inscrições para este Hackathon abrem apenas em {$formattedStart}.");
        }

        if ($hackathon->registration_end_date && $now->gt($hackathon->registration_end_date)) {
            throw new Exception('O período de inscrições para este Hackathon já foi encerrado.');
        }

        // Se o status geral não permite inscrições e o prazo de registro não é explícito
        if (!in_array($hackathon->status, ['registration', 'published'])) {
            if (!$hackathon->registration_end_date || $now->gt($hackathon->registration_end_date)) {
                throw new Exception('As inscrições para este evento não estão abertas no momento.');
            }
        }
    }

    /**
     * Inscrição individual de participante no Hackathon
     */
    public function registerIndividual(Hackathon $hackathon, User $user, array $answers = [], array $documents = []): HackathonRegistration
    {
        // 1. Validação do período de inscrições
        $this->validateRegistrationWindow($hackathon);

        // 2. Validação da modalidade
        $isTeamOnly = $hackathon->requiresTeam();
        if ($isTeamOnly && !$hackathon->allow_team_creation && !$hackathon->allow_org_team_management) {
            throw new Exception('Este Hackathon aceita exclusivamente inscrições por equipe.');
        }

        // 3. Verifica se o usuário já possui inscrição individual ou por equipe ativa
        $existing = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            if ($existing->guild_id || $existing->hackathon_group_id) {
                throw new Exception('Você já está inscrito neste Hackathon através de uma equipe.');
            }
            throw new Exception('Você já possui uma inscrição ativa neste Hackathon.');
        }

        // 4. Limite de participantes individuais
        if ($hackathon->max_participants) {
            $totalActive = HackathonRegistration::where('hackathon_id', $hackathon->id)
                ->whereIn('status', ['approved', 'pending'])
                ->count();

            if ($totalActive >= $hackathon->max_participants) {
                throw new Exception('O limite máximo de participantes para este Hackathon foi atingido.');
            }
        }

        $initialStatus = $hackathon->auto_approve_registrations ? 'approved' : 'pending';
        $isEligible = !$isTeamOnly;
        $notes = $isTeamOnly ? 'Inscrição individual registrada. Aguardando formação ou ingresso em equipe válida.' : null;

        return DB::transaction(function () use ($hackathon, $user, $initialStatus, $isEligible, $notes, $answers, $documents) {
            $registration = HackathonRegistration::updateOrCreate(
                [
                    'hackathon_id' => $hackathon->id,
                    'user_id' => $user->id,
                ],
                [
                    'guild_id' => null,
                    'team_id' => null,
                    'hackathon_group_id' => null,
                    'participation_type' => 'individual',
                    'status' => $initialStatus,
                    'is_eligible' => $isEligible,
                    'notes' => $notes,
                    'custom_answers' => $answers,
                    'submitted_documents' => $documents,
                    'approved_at' => $initialStatus === 'approved' ? Carbon::now() : null,
                    'approved_by' => $initialStatus === 'approved' ? $user->id : null,
                ]
            );

            AuditService::log(
                'registration.individual_created',
                $registration,
                null,
                $registration->toArray(),
                $hackathon->organization_id,
                $hackathon->id
            );

            NotificationService::notify(
                $user,
                'registration_created',
                'Inscrição Individual Realizada',
                "Sua inscrição individual no Hackathon '{$hackathon->title}' foi confirmada. Status: {$initialStatus}."
            );

            return $registration;
        });
    }

    /**
     * Inscrição de equipe (Guild) no Hackathon
     */
    /**
     * Inscrição coletiva de um Squad em um Hackathon
     */
    public function registerSquad(Hackathon $hackathon, Squad $squad, User $user, array $answers = [], array $documents = []): HackathonRegistration
    {
        return $this->registerTeam($hackathon, $squad, $user, $answers, $documents);
    }

    /**
     * Inscrição de equipe (Squad ou compatibilidade legada Guild) em um Hackathon
     */
    public function registerTeam(Hackathon $hackathon, Squad|Guild $team, User $user, array $answers = [], array $documents = []): HackathonRegistration
    {
        // 1. Validação de período
        $this->validateRegistrationWindow($hackathon);

        // 2. Validação da modalidade
        if (!$hackathon->allowsTeamRegistration()) {
            throw new Exception('Este Hackathon aceita apenas inscrições individuais.');
        }

        // 3. Validação do modo de formação de equipes
        if ($hackathon->team_formation_mode === 'by_organization') {
            throw new Exception('A formação e inscrição de equipes neste Hackathon é organizada exclusivamente pela instituição organizadora.');
        }

        // 4. Validação de permissão do usuário sobre o squad/equipe
        $isLeader = ($team->leader_id === $user->id);
        $isMember = $team->members()->where('users.id', $user->id)->exists();

        if (!$isLeader && !$isMember) {
            throw new Exception('Apenas o líder ou integrantes do squad podem inscrevê-lo no Hackathon.');
        }

        // 5. Validação da quantidade de integrantes exigida pelo hackathon
        $memberCount = $team->members()->count();
        if ($hackathon->min_team_members && $memberCount < $hackathon->min_team_members) {
            throw new Exception("O squad possui {$memberCount} integrante(s), mas o mínimo exigido pelo hackathon é de {$hackathon->min_team_members} integrante(s). Convide mais integrantes antes de inscrevê-lo.");
        }

        if ($hackathon->max_team_members && $memberCount > $hackathon->max_team_members) {
            throw new Exception("O squad possui {$memberCount} integrantes, excedendo o limite máximo permitido de {$hackathon->max_team_members} integrantes.");
        }

        // 6. Validação de liderança formal obrigatória
        if ($hackathon->requiresTeamLeader()) {
            if (empty($team->leader_id)) {
                throw new Exception('Este Hackathon exige a definição de um líder formal para concluir a inscrição do squad.');
            }
            if (!$team->members()->where('users.id', $team->leader_id)->exists()) {
                throw new Exception('O líder designado deve ser um integrante confirmado do squad.');
            }
        }

        $isSquad = $team instanceof Squad;
        $teamColumn = $isSquad ? 'squad_id' : 'guild_id';

        // 7. Verifica se o squad já realizou inscrição neste hackathon
        $existingTeamReg = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where($teamColumn, $team->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existingTeamReg) {
            throw new Exception('Este squad já realizou inscrição neste Hackathon.');
        }

        // 8. Verifica exclusividade dos integrantes
        $members = $team->members()->get();
        foreach ($members as $member) {
            $inAnotherTeam = HackathonRegistration::where('hackathon_id', $hackathon->id)
                ->where('user_id', $member->id)
                ->where(function ($q) use ($teamColumn, $team) {
                    $q->whereNotNull('hackathon_group_id')
                        ->orWhere(function ($sub) use ($teamColumn, $team) {
                            $sub->whereNotNull($teamColumn)->where($teamColumn, '!=', $team->id);
                        });
                })
                ->where('status', '!=', 'cancelled')
                ->exists();

            if ($inAnotherTeam) {
                throw new Exception("O integrante '{$member->name}' já está inscrito em outro squad neste Hackathon.");
            }
        }

        // 9. Limite máximo de equipes
        if ($hackathon->max_teams) {
            $approvedOrPending = HackathonRegistration::where('hackathon_id', $hackathon->id)
                ->whereNotNull('hackathon_group_id')
                ->whereIn('status', ['approved', 'pending'])
                ->distinct('hackathon_group_id')
                ->count('hackathon_group_id');

            if ($approvedOrPending >= $hackathon->max_teams) {
                throw new Exception('O limite máximo de squads para este Hackathon foi atingido.');
            }
        }

        $initialStatus = $hackathon->auto_approve_registrations ? 'approved' : 'pending';

        return DB::transaction(function () use ($hackathon, $team, $isSquad, $user, $members, $initialStatus, $answers, $documents) {
            $groupCriteria = [
                'hackathon_id' => $hackathon->id,
                $isSquad ? 'origin_squad_id' : 'origin_guild_id' => $team->id,
            ];

            $groupValues = [
                'origin_squad_id' => $isSquad ? $team->id : null,
                'origin_guild_id' => $isSquad ? null : $team->id,
                'origin_team_id' => $team->id,
                'name' => $team->name,
                'slug' => Str::slug($team->name) . '-' . substr($hackathon->id, 0, 8),
                'description' => $team->description,
                'technologies' => $team->technologies,
                'leader_id' => $team->leader_id ?: $user->id,
                'status' => 'active',
            ];

            $group = HackathonGroup::updateOrCreate($groupCriteria, $groupValues);

            foreach ($members as $member) {
                $role = ($team->leader_id === $member->id) ? 'leader' : 'member';
                $group->members()->syncWithoutDetaching([
                    $member->id => [
                        'id' => (string) Str::uuid(),
                        'role' => $role,
                        'joined_at' => now(),
                    ],
                ]);
            }

            $baseRegData = [
                'squad_id' => $isSquad ? $team->id : null,
                'guild_id' => $isSquad ? null : $team->id,
                'team_id' => $team->id,
                'hackathon_group_id' => $group->id,
                'participation_type' => 'team',
                'status' => $initialStatus,
                'is_eligible' => true,
                'notes' => null,
                'approved_at' => $initialStatus === 'approved' ? Carbon::now() : null,
                'approved_by' => $initialStatus === 'approved' ? $user->id : null,
            ];

            $initiatorRegistration = HackathonRegistration::updateOrCreate(
                [
                    'hackathon_id' => $hackathon->id,
                    'user_id' => $user->id,
                ],
                array_merge($baseRegData, [
                    'custom_answers' => $answers,
                    'submitted_documents' => $documents,
                ])
            );

            foreach ($members as $member) {
                if ($member->id !== $user->id) {
                    HackathonRegistration::updateOrCreate(
                        [
                            'hackathon_id' => $hackathon->id,
                            'user_id' => $member->id,
                        ],
                        $baseRegData
                    );
                }
            }

            AuditService::log(
                'registration.team_created',
                $group,
                null,
                $group->toArray(),
                $hackathon->organization_id,
                $hackathon->id
            );

            if ($isSquad) {
                NotificationService::notifySquad(
                    $team,
                    'registration_team_created',
                    'Inscrição do Squad Confirmada',
                    "Seu squad '{$team->name}' foi inscrito no Hackathon '{$hackathon->title}'. Status: {$initialStatus}."
                );
            } else {
                NotificationService::notifyGuild(
                    $team,
                    'registration_team_created',
                    'Inscrição da Equipe Confirmada',
                    "Sua equipe '{$team->name}' foi inscrita no Hackathon '{$hackathon->title}'. Status: {$initialStatus}."
                );
            }

            return $initiatorRegistration;
        });
    }

    /**
     * Cancelamento de inscrição por participante ou líder de equipe
     */
    public function cancelRegistration(HackathonRegistration $registration, User $user): void
    {
        $hackathon = $registration->hackathon;

        DB::transaction(function () use ($registration, $user, $hackathon) {
            // Se for inscrição em equipe (Squad ou Guild legada) e o usuário for o líder, cancela a inscrição da equipe inteira
            if ($registration->squad_id || $registration->guild_id) {
                $team = $registration->squad_id ? $registration->squad : $registration->guild;
                $isLeader = ($team && $team->leader_id === $user->id);

                if ($isLeader) {
                    $query = HackathonRegistration::where('hackathon_id', $registration->hackathon_id);
                    if ($registration->squad_id) {
                        $query->where('squad_id', $registration->squad_id);
                    } else {
                        $query->where('guild_id', $registration->guild_id);
                    }
                    $query->update(['status' => 'cancelled']);

                    if ($registration->hackathon_group_id) {
                        HackathonGroup::where('id', $registration->hackathon_group_id)->update(['status' => 'inactive']);
                    }

                    AuditService::log('registration.team_cancelled', $registration, null, [
                        'squad_id' => $registration->squad_id,
                        'guild_id' => $registration->guild_id,
                    ], $hackathon?->organization_id, $hackathon?->id);
                    return;
                }
            }

            // Inscrição individual ou membro cancelando a própria participação
            $registration->update(['status' => 'cancelled']);

            // Se pertencia a um grupo, desvincula do grupo
            if ($registration->hackathon_group_id) {
                DB::table('hackathon_group_members')
                    ->where('hackathon_group_id', $registration->hackathon_group_id)
                    ->where('user_id', $user->id)
                    ->delete();
            }

            AuditService::log('registration.cancelled', $registration, null, ['user_id' => $user->id], $hackathon?->organization_id, $hackathon?->id);
        });
    }

    /**
     * Atualização do status da inscrição pela organização (aprovação, rejeição, desqualificação)
     */
    public function updateStatus(HackathonRegistration $registration, string $status, User $adminUser, ?string $reason = null): HackathonRegistration
    {
        return DB::transaction(function () use ($registration, $status, $adminUser, $reason) {
            $oldStatus = $registration->status;
            $approvedAt = in_array($status, ['approved']) ? Carbon::now() : null;

            // Se for equipe, atualiza todos os membros vinculados ao mesmo grupo
            if ($registration->guild_id) {
                HackathonRegistration::where('hackathon_id', $registration->hackathon_id)
                    ->where('guild_id', $registration->guild_id)
                    ->update([
                        'status' => $status,
                        'rejection_reason' => $reason,
                        'approved_at' => $approvedAt,
                        'approved_by' => $adminUser->id,
                    ]);
            } else {
                $registration->update([
                    'status' => $status,
                    'rejection_reason' => $reason,
                    'approved_at' => $approvedAt,
                    'approved_by' => $adminUser->id,
                ]);
            }

            $registration->refresh();

            AuditService::log(
                'registration.status_updated',
                $registration,
                ['status' => $oldStatus],
                ['status' => $status, 'reason' => $reason],
                $registration->hackathon?->organization_id,
                $registration->hackathon_id
            );

            NotificationService::notify(
                $registration->user,
                'registration_status_updated',
                'Status da Inscrição Atualizado',
                "Sua inscrição no Hackathon '{$registration->hackathon?->title}' foi atualizada para: {$status}." . ($reason ? " Motivo: {$reason}" : "")
            );

            return $registration;
        });
    }
}
