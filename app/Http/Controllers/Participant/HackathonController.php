<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Guild;
use App\Models\GuildInvitation;
use App\Models\Hackathon;
use App\Models\HackathonGroup;
use App\Models\HackathonRegistration;
use App\Models\Squad;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HackathonController extends Controller
{
    /**
     * Catálogo de exploração de hackathons para participantes autenticados.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();

        $query = Hackathon::with(['organization', 'stages', 'challenges'])
            ->whereIn('status', ['published', 'registration', 'in_progress', 'submission', 'voting', 'finished']);

        // Filtro por texto (título, descrição, categoria ou nome da organização)
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhereHas('organization', function ($orgQuery) use ($search) {
                      $orgQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filtro por modalidade
        if ($request->filled('modality')) {
            $query->where('modality', $request->query('modality'));
        }

        // Filtro por tipo de inscrição
        if ($request->filled('registration_type')) {
            $regType = $request->query('registration_type');
            if ($regType === 'individual') {
                $query->whereIn('registration_type', ['individual', 'individual_or_team']);
            } elseif ($regType === 'team_only') {
                $query->where('registration_type', 'team_only');
            }
        }

        // Filtro por status mapeado do frontend
        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === 'open') {
                $query->where(function ($q) {
                    $q->where('status', 'registration')
                      ->orWhere(function ($sub) {
                          $sub->where('status', 'published')
                              ->where('registration_start_date', '<=', now())
                              ->where(function ($sub2) {
                                  $sub2->whereNull('registration_end_date')
                                       ->orWhere('registration_end_date', '>=', now());
                              });
                      });
                });
            } elseif ($status === 'upcoming') {
                $query->where('status', 'published');
            } elseif ($status === 'in_progress') {
                $query->whereIn('status', ['in_progress', 'submission', 'voting']);
            } elseif ($status === 'finished') {
                $query->where('status', 'finished');
            } else {
                $query->where('status', $status);
            }
        }

        // Filtro por inscrições do próprio usuário
        if ($user && $request->filled('my_status')) {
            $myStatus = $request->query('my_status');
            if ($myStatus === 'registered') {
                $query->whereHas('registrations', function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->where('status', '!=', 'cancelled');
                });
            } elseif ($myStatus === 'not_registered') {
                $query->whereDoesntHave('registrations', function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->where('status', '!=', 'cancelled');
                });
            }
        }

        // Ordenação
        $sort = $request->query('sort', 'latest');
        if ($sort === 'deadline') {
            $query->orderByRaw('CASE WHEN registration_end_date IS NULL THEN 1 ELSE 0 END, registration_end_date ASC');
        } elseif ($sort === 'title') {
            $query->orderBy('title', 'asc');
        } elseif ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->latest();
        }

        $hackathons = $query->withCount(['registrations', 'projects'])
            ->paginate(12)
            ->withQueryString();

        // Mapear inscrições do usuário para cada hackathon listado
        $userRegistrations = [];
        if ($user) {
            $userRegistrations = HackathonRegistration::where('user_id', $user->id)
                ->whereIn('hackathon_id', $hackathons->pluck('id'))
                ->where('status', '!=', 'cancelled')
                ->get()
                ->keyBy('hackathon_id');
        }

        $hackathons->through(function ($h) use ($userRegistrations) {
            $reg = $userRegistrations[$h->id] ?? null;
            $h->is_registered = !empty($reg);
            $h->user_registration = $reg ? [
                'id' => $reg->id,
                'status' => $reg->status,
                'participation_type' => $reg->participation_type,
                'guild_id' => $reg->guild_id,
            ] : null;

            return $h;
        });

        // Carrega squads do usuário para o modal de inscrição
        $userTeams = [];
        if ($user) {
            $userTeams = $user->squads()->with('members')->get();
        }

        return Inertia::render('Participant/Dashboard/Hackathons', [
            'hackathons' => $hackathons,
            'filters' => $request->only(['search', 'modality', 'status', 'registration_type', 'my_status', 'sort']),
            'userTeams' => $userTeams,
        ]);
    }

    /**
     * Hub interno do participante para um Hackathon em que está inscrito
     */
    public function view(Request $request, string $id): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $hackathon = Hackathon::with([
            'organization:id,name,logo,description',
            'stages' => function ($q) {
                $q->orderBy('order', 'asc');
            },
            'challenges' => function ($q) {
                $q->orderBy('order', 'asc');
            },
            'evaluationCriteria' => function ($q) {
                $q->orderBy('order', 'asc');
            },
        ])->where(function ($q) use ($id) {
            $q->where('id', $id)->orWhere('slug', $id);
        })->firstOrFail();

        // Obtém a inscrição do participante no hackathon
        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->with([
                'group.members:id,name,email,avatar',
                'group.leader:id,name,email,avatar',
                'guild.members:id,name,email,avatar',
                'guild.leader:id,name,email,avatar',
            ])
            ->first();

        // Se o usuário não estiver inscrito, redireciona para a página pública
        if (!$registration) {
            return redirect()->route('hackathon.show', $hackathon->slug)
                ->with('warning', 'Você ainda não está inscrito neste Hackathon.');
        }

        $myGroup = $registration->group;
        $isLeader = false;
        $joinRequests = [];
        $availableGroups = [];

        if ($myGroup) {
            $isLeader = ($myGroup->leader_id === $user->id);

            // Se for o líder, carrega as solicitações de entrada pendentes
            if ($isLeader && $myGroup->origin_guild_id) {
                $joinRequests = GuildInvitation::where('guild_id', $myGroup->origin_guild_id)
                    ->where('type', 'request')
                    ->where('status', 'pending')
                    ->with('inviter:id,name,email,avatar')
                    ->latest()
                    ->get();
            }
        } else {
            // Se o participante está sem grupo (avulso):
            // Carrega equipes ativas que aceitam membros e possuem vagas
            $maxMembers = $hackathon->max_team_members ?: 5;
            $groups = HackathonGroup::where('hackathon_id', $hackathon->id)
                ->where('status', 'active')
                ->with([
                    'members:id,name,email,avatar',
                    'leader:id,name,email,avatar',
                    'originGuild:id,name,is_looking_for_members',
                ])
                ->get();

            // Identifica solicitações que o participante já enviou
            $myPendingGuildIds = GuildInvitation::where('inviter_id', $user->id)
                ->where('type', 'request')
                ->where('status', 'pending')
                ->pluck('guild_id')
                ->toArray();

            $availableGroups = $groups->filter(function ($g) use ($maxMembers) {
                $hasVacancy = $g->members->count() < $maxMembers;
                $isLooking = $g->originGuild ? $g->originGuild->is_looking_for_members : true;
                return $hasVacancy && $isLooking;
            })->map(function ($g) use ($myPendingGuildIds) {
                $g->has_pending_request = in_array($g->origin_guild_id, $myPendingGuildIds);
                return $g;
            })->values();
        }

        return Inertia::render('Participant/Dashboard/Hackathon/Hub', [
            'hackathon' => $hackathon,
            'registration' => $registration,
            'myGroup' => $myGroup,
            'isLeader' => $isLeader,
            'joinRequests' => $joinRequests,
            'availableGroups' => $availableGroups,
            'canCreateTeam' => $hackathon->allowsParticipantTeamCreation(),
        ]);
    }

    /**
     * Solicitação de entrada de um participante avulso em uma equipe do hackathon
     */
    public function requestJoinGroup(Request $request, string $id, string $groupId): RedirectResponse
    {
        $user = Auth::user();
        $hackathon = Hackathon::where('id', $id)->orWhere('slug', $id)->firstOrFail();

        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->firstOrFail();

        if ($registration->hackathon_group_id) {
            return redirect()->back()->withErrors(['group' => 'Você já faz parte de uma equipe neste Hackathon.']);
        }

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where('id', $groupId)
            ->firstOrFail();

        if ($hackathon->max_team_members && $group->members()->count() >= $hackathon->max_team_members) {
            return redirect()->back()->withErrors(['group' => 'Esta equipe já atingiu o limite de integrantes.']);
        }

        // Garante que o grupo possua uma Guild vinculada
        if (!$group->origin_guild_id) {
            $guild = Guild::create([
                'name' => $group->name,
                'slug' => Str::slug($group->name) . '-' . Str::random(6),
                'creator_id' => $group->leader_id ?: $user->id,
                'leader_id' => $group->leader_id ?: $user->id,
                'status' => 'active',
                'is_looking_for_members' => true,
            ]);
            $group->update(['origin_guild_id' => $guild->id, 'origin_team_id' => $guild->id]);
            foreach ($group->members as $m) {
                $guild->members()->syncWithoutDetaching([
                    $m->id => [
                        'id' => (string) Str::uuid(),
                        'role' => ($m->id === $group->leader_id ? 'leader' : 'member'),
                        'joined_at' => now(),
                    ]
                ]);
            }
        }

        $guildId = $group->origin_guild_id;

        // Verifica se já existe solicitação pendente
        $existing = GuildInvitation::where('guild_id', $guildId)
            ->where('inviter_id', $user->id)
            ->where('type', 'request')
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return redirect()->back()->with('info', 'Você já possui uma solicitação pendente para esta equipe.');
        }

        GuildInvitation::create([
            'guild_id' => $guildId,
            'team_id' => $guildId,
            'inviter_id' => $user->id,
            'invitee_id' => $group->leader_id,
            'email' => $user->email,
            'type' => 'request',
            'status' => 'pending',
            'token' => Str::random(40),
            'expires_at' => now()->addDays(7),
        ]);

        if ($group->leader) {
            NotificationService::notify(
                $group->leader,
                'guild_join_request',
                'Nova Solicitação de Ingresso',
                "{$user->name} solicitou entrar na sua equipe '{$group->name}' no Hackathon '{$hackathon->title}'."
            );
        }

        AuditService::log('hackathon.join_request_created', $hackathon, null, [
            'group_id' => $group->id,
            'user_id' => $user->id,
        ], $hackathon->organization_id, $hackathon->id);

        return redirect()->back()->with('success', 'Solicitação de entrada enviada com sucesso ao líder da equipe!');
    }

    /**
     * Líder da equipe aprova a solicitação de entrada de um participante
     */
    public function acceptJoinRequest(Request $request, string $id, string $requestId): RedirectResponse
    {
        $user = Auth::user();
        $hackathon = Hackathon::where('id', $id)->orWhere('slug', $id)->firstOrFail();

        $invitation = GuildInvitation::where('type', 'request')->findOrFail($requestId);

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where('origin_guild_id', $invitation->guild_id)
            ->firstOrFail();

        if ($group->leader_id !== $user->id) {
            abort(403, 'Apenas o líder da equipe pode aprovar solicitações de entrada.');
        }

        if ($hackathon->max_team_members && $group->members()->count() >= $hackathon->max_team_members) {
            return redirect()->back()->withErrors(['request' => 'A equipe já atingiu o limite de integrantes.']);
        }

        $applicant = User::findOrFail($invitation->inviter_id);
        $applicantReg = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where('user_id', $applicant->id)
            ->where('status', '!=', 'cancelled')
            ->firstOrFail();

        DB::transaction(function () use ($invitation, $group, $applicant, $applicantReg, $hackathon) {
            $invitation->update(['status' => 'accepted']);

            $group->members()->syncWithoutDetaching([
                $applicant->id => [
                    'id' => (string) Str::uuid(),
                    'role' => 'member',
                    'joined_at' => now(),
                ]
            ]);

            if ($group->origin_guild_id) {
                $guild = Guild::find($group->origin_guild_id);
                if ($guild) {
                    $guild->members()->syncWithoutDetaching([
                        $applicant->id => [
                            'id' => (string) Str::uuid(),
                            'role' => 'member',
                            'joined_at' => now(),
                        ]
                    ]);
                }
            }

            $applicantReg->update([
                'hackathon_group_id' => $group->id,
                'guild_id' => $group->origin_guild_id,
                'team_id' => $group->origin_guild_id,
                'participation_type' => 'team',
                'is_eligible' => true,
                'notes' => null,
            ]);

            GuildInvitation::where('inviter_id', $applicant->id)
                ->where('type', 'request')
                ->where('status', 'pending')
                ->where('id', '!=', $invitation->id)
                ->update(['status' => 'cancelled']);

            NotificationService::notify(
                $applicant,
                'guild_request_accepted',
                'Solicitação de Ingresso Aprovada!',
                "Sua solicitação para entrar na equipe '{$group->name}' no Hackathon '{$hackathon->title}' foi aprovada pelo líder!"
            );

            AuditService::log('hackathon.join_request_accepted', $hackathon, null, [
                'group_id' => $group->id,
                'applicant_id' => $applicant->id,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', "Participante {$applicant->name} adicionado à equipe com sucesso!");
    }

    /**
     * Líder recusa solicitação de entrada
     */
    public function declineJoinRequest(Request $request, string $id, string $requestId): RedirectResponse
    {
        $user = Auth::user();
        $hackathon = Hackathon::where('id', $id)->orWhere('slug', $id)->firstOrFail();

        $invitation = GuildInvitation::where('type', 'request')->findOrFail($requestId);

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where('origin_guild_id', $invitation->guild_id)
            ->firstOrFail();

        if ($group->leader_id !== $user->id) {
            abort(403, 'Apenas o líder da equipe pode recusar solicitações de entrada.');
        }

        $invitation->update(['status' => 'declined']);

        return redirect()->back()->with('success', 'Solicitação recusada.');
    }

    /**
     * Participante avulso cria uma equipe no hackathon
     */
    public function createGroup(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $hackathon = Hackathon::where('id', $id)->orWhere('slug', $id)->firstOrFail();

        if (!$hackathon->allowsParticipantTeamCreation()) {
            return redirect()->back()->withErrors(['group' => 'A criação de equipes por participantes não é permitida neste Hackathon.']);
        }

        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->firstOrFail();

        if ($registration->hackathon_group_id) {
            return redirect()->back()->withErrors(['group' => 'Você já faz parte de uma equipe neste Hackathon.']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'technologies' => 'nullable|array',
            'technologies.*' => 'string|max:50',
        ]);

        DB::transaction(function () use ($hackathon, $user, $registration, $validated) {
            $squad = Squad::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . Str::random(6),
                'description' => $validated['description'] ?? null,
                'technologies' => $validated['technologies'] ?? [],
                'creator_id' => $user->id,
                'leader_id' => $user->id,
                'created_by_organization' => false,
            ]);

            $group = HackathonGroup::create([
                'hackathon_id' => $hackathon->id,
                'origin_squad_id' => $squad->id,
                'origin_team_id' => $squad->id,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . substr($hackathon->id, 0, 8) . '-' . Str::random(4),
                'description' => $validated['description'] ?? null,
                'technologies' => $validated['technologies'] ?? [],
                'leader_id' => $user->id,
                'status' => 'active',
            ]);

            $group->members()->syncWithoutDetaching([
                $user->id => [
                    'id' => (string) Str::uuid(),
                    'role' => 'leader',
                    'joined_at' => now(),
                ],
            ]);

            $squad->members()->syncWithoutDetaching([
                $user->id => [
                    'id' => (string) Str::uuid(),
                    'role' => 'leader',
                    'joined_at' => now(),
                ],
            ]);

            $minReq = $hackathon->min_team_members ?: 1;
            $isEligible = ($minReq <= 1);
            $notes = !$isEligible
                ? "Squad criado. Convide pelo menos {$minReq} membros para validar sua equipe."
                : null;

            $registration->update([
                'hackathon_group_id' => $group->id,
                'squad_id' => $squad->id,
                'team_id' => $squad->id,
                'participation_type' => 'team',
                'is_eligible' => $isEligible,
                'notes' => $notes,
            ]);

            GuildInvitation::where('inviter_id', $user->id)
                ->where('type', 'request')
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            AuditService::log('hackathon.participant_team_created', $hackathon, null, [
                'group_id' => $group->id,
                'squad_id' => $squad->id,
                'user_id' => $user->id,
                'name' => $group->name,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Equipe criada com sucesso! Você agora é o líder.');
    }

    /**
     * Alterna o status se a equipe está buscando novos membros
     */
    public function toggleGroupRecruitment(Request $request, string $id, string $groupId): RedirectResponse
    {
        $user = Auth::user();
        $hackathon = Hackathon::where('id', $id)->orWhere('slug', $id)->firstOrFail();

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where('id', $groupId)
            ->firstOrFail();

        if ($group->leader_id !== $user->id) {
            abort(403, 'Apenas o líder pode alterar as configurações da equipe.');
        }

        if ($group->origin_guild_id) {
            $guild = Guild::find($group->origin_guild_id);
            if ($guild) {
                $guild->update(['is_looking_for_members' => !$guild->is_looking_for_members]);
            }
        }

        return redirect()->back()->with('success', 'Status de recrutamento atualizado.');
    }
}
