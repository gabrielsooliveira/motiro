<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EvaluationCriterion;
use App\Models\Guild;
use App\Models\Hackathon;
use App\Models\HackathonChallenge;
use App\Models\HackathonGroup;
use App\Models\HackathonRegistration;
use App\Models\HackathonStage;
use App\Models\Organization;
use App\Models\Squad;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ContextService;
use App\Services\EvaluationService;
use App\Services\HackathonService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HackathonController extends Controller
{
    public function __construct(
        protected EvaluationService $evaluationService,
        protected HackathonService $hackathonService
    ) {}

    /**
     * Public discovery of hackathons
     */
    public function index(Request $request): Response
    {
        $query = Hackathon::with('organization')
            ->whereIn('status', ['published', 'registration', 'submission', 'voting', 'finished']);

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('modality')) {
            $query->where('modality', $request->query('modality'));
        }

        $hackathons = $query->withCount(['registrations', 'projects'])->latest()->paginate(12)->withQueryString();

        return Inertia::render('Site/Hackathon/Index', [
            'hackathons' => $hackathons,
            'filters' => $request->only(['search', 'modality']),
        ]);
    }

    /**
     * Public page of a hackathon
     */
    public function show(string $slug): Response
    {
        $hackathon = Hackathon::with([
            'organization',
            'stages',
            'evaluationCriteria',
            'registrations.team.members',
            'projects.team',
        ])
        ->where('slug', $slug)
        ->firstOrFail();

        $user = Auth::user();
        $userTeams = [];
        $userRegisteredTeamId = null;

        if ($user) {
            // Teams the user is leader of
            $userTeams = $user->ledTeams()->with('members')->get();
            // Check if user has an already registered team
            $registeredIds = $hackathon->registrations()->pluck('team_id')->toArray();
            $userTeamIds = $user->guilds()->pluck('guilds.id')->toArray();
            $intersect = array_intersect($registeredIds, $userTeamIds);
            $userRegisteredTeamId = !empty($intersect) ? reset($intersect) : null;
        }

        return Inertia::render('Site/Hackathon/Show', [
            'hackathon' => $hackathon,
            'teamsCount' => $hackathon->registrations()->where('status', 'approved')->count(),
            'userTeams' => $userTeams,
            'userRegisteredTeamId' => $userRegisteredTeamId,
        ]);
    }

    /**
     * Admin view for managing a Hackathon
     */
    public function manage(string $id): Response
    {
        $hackathon = Hackathon::with([
            'organization.users' => function ($q) {
                $q->wherePivot('is_active', true)->select('users.id', 'users.name', 'users.email', 'users.avatar');
            },
            'members.user:id,name,email,avatar',
            'challenges',
            'stages',
            'evaluationCriteria',
            'registrations.user:id,name,email,avatar',
            'registrations.group.members',
            'registrations.team.members',
            'groups.members',
            'groups.leader',
            'teams.members',
            'teams.leader',
            'projects.team',
            'projects.user',
            'judgeAssignments.judge',
            'conflictsOfInterest.user',
            'auditLogs.user',
        ])->findOrFail($id);

        $this->authorizeAdmin($hackathon);

        $user = Auth::user();
        $isOrgAdmin = $hackathon->organization && ($hackathon->organization->owner_id === $user->id || $user->isOrganizationAdmin($hackathon->organization_id));
        $isHackathonAdmin = $hackathon->members()->where('user_id', $user->id)->where('role', 'admin')->exists();

        return Inertia::render('Organization/Dashboard/Hackathon/Manage', [
            'hackathon' => $hackathon,
            'rankings' => $hackathon->results_published ? $this->evaluationService->calculateRankings($hackathon) : null,
            'canManageStaff' => \Illuminate\Support\Facades\Gate::allows('manageStaff', $hackathon),
            'canManageStages' => \Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon),
            'canManageParticipants' => \Illuminate\Support\Facades\Gate::allows('manageParticipants', $hackathon),
            'canUpdate' => \Illuminate\Support\Facades\Gate::allows('update', $hackathon),
        ]);
    }

    /**
     * Show form for creating a new Hackathon with stages and criteria/weights
     */
    public function create(Request $request): Response
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $organizations = Organization::where('owner_id', $user->id)
            ->orWhereHas('users', function ($q) use ($user) {
                $q->where('users.id', $user->id)
                  ->where('organization_user.is_active', true)
                  ->whereIn('organization_user.role', ['owner', 'admin', 'manager']);
            })
            ->get();

        if ($organizations->isEmpty()) {
            return redirect()->route('organization.select')->with('error', 'Você precisa estar vinculado a uma instituição como administrador para criar um Hackathon.');
        }

        $activeOrganization = ContextService::getActiveOrganization($request)
            ?? $organizations->firstWhere('id', $request->session()->get('active_organization_id'))
            ?? $organizations->first();

        return Inertia::render('Organization/Dashboard/Hackathon/Create', [
            'organizations' => $organizations,
            'activeOrganization' => $activeOrganization,
        ]);
    }

    /**
     * Create a new Hackathon
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'organization_id' => 'required|uuid|exists:organizations,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'modality' => 'required|in:presential,online,hybrid',
            'location' => 'nullable|string|max:255',
            'external_website' => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'livestream_url' => 'nullable|url|max:255',
            'status' => 'nullable|string|in:draft,published,registration,submission,voting,finished',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'registration_start_date' => 'nullable|date',
            'registration_end_date' => 'nullable|date|after_or_equal:registration_start_date',
            'registration_type' => 'nullable|in:individual,team_only,individual_or_team',
            'team_formation_mode' => 'nullable|in:by_participants,by_organization,both',
            'team_leader_required' => 'nullable|boolean',
            'allow_team_creation' => 'nullable|boolean',
            'allow_team_invites' => 'nullable|boolean',
            'allow_team_requests' => 'nullable|boolean',
            'allow_org_team_management' => 'nullable|boolean',
            'team_formation_deadline' => 'nullable|date',
            'team_management_deadline' => 'nullable|date',
            'min_team_members' => 'required|integer|min:1',
            'max_team_members' => 'required|integer|gte:min_team_members',
            'max_teams' => 'nullable|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'rules' => 'nullable|string',
            'total_prize_pool' => 'nullable|string|max:255',
            'prizes' => 'nullable|array',
            'prizes.*.title' => 'nullable|string|max:255',
            'prizes.*.place' => 'nullable|string|max:255',
            'prizes.*.amount' => 'nullable|string|max:255',
            'prizes.*.description' => 'nullable|string',
            'prize_details' => 'nullable|string',
            'stages' => 'nullable|array',
            'stages.*.name' => 'required|string|max:255',
            'stages.*.description' => 'nullable|string',
            'stages.*.start_date' => 'required|date',
            'stages.*.end_date' => 'required|date',
            'stages.*.order' => 'nullable|integer',
            'stages.*.allowed_actions' => 'nullable|array',
            'criteria' => 'nullable|array',
            'criteria.*.name' => 'required|string|max:255',
            'criteria.*.description' => 'nullable|string',
            'criteria.*.weight' => 'required|numeric|min:0|max:100',
            'criteria.*.min_score' => 'nullable|numeric',
            'criteria.*.max_score' => 'nullable|numeric',
            'criteria.*.order' => 'nullable|integer',
            'challenges' => 'nullable|array',
            'challenges.*.title' => 'required_with:challenges|string|max:255',
            'challenges.*.problem' => 'nullable|string',
            'challenges.*.objective' => 'nullable|string',
            'challenges.*.context' => 'nullable|string',
            'challenges.*.expected_results' => 'nullable|string',
            'challenges.*.requirements' => 'nullable|string',
            'challenges.*.technologies' => 'nullable|array',
            'challenges.*.order' => 'nullable|integer',
        ]);

        $organization = Organization::findOrFail($validated['organization_id']);
        if (!\Illuminate\Support\Facades\Gate::allows('createHackathon', $organization)) {
            abort(403, 'Acesso não autorizado para criar hackathons nesta instituição.');
        }

        try {
            $hackathon = $this->hackathonService->createHackathon($user, $validated);

            return redirect()->route('hackathon.manage.index', $hackathon->id)
                ->with('success', 'Hackathon criado com sucesso com etapas e pesos de entrega configurados!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['title' => $e->getMessage()]);
        }
    }

    /**
     * Store a new stage for an existing hackathon
     */
    public function storeStage(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar etapas ou critérios deste Hackathon.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'order' => 'nullable|integer',
            'allowed_actions' => 'nullable|array',
        ]);

        try {
            $this->hackathonService->storeStage($hackathon, $validated, Auth::user());

            return redirect()->back()->with('success', 'Etapa criada com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['name' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing stage
     */
    public function updateStage(Request $request, string $id, string $stageId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar etapas ou critérios deste Hackathon.');
        }

        $stage = HackathonStage::where('hackathon_id', $hackathon->id)->findOrFail($stageId);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date',
            'order' => 'nullable|integer',
            'allowed_actions' => 'nullable|array',
            'status' => 'nullable|string',
        ]);

        try {
            $this->hackathonService->updateStage($stage, $validated, Auth::user());

            return redirect()->back()->with('success', 'Etapa atualizada com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['name' => $e->getMessage()]);
        }
    }

    /**
     * Delete an existing stage
     */
    public function destroyStage(string $id, string $stageId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar etapas deste Hackathon.');
        }

        $stage = HackathonStage::where('hackathon_id', $hackathon->id)->findOrFail($stageId);

        try {
            $this->hackathonService->deleteStage($stage, Auth::user());

            return redirect()->back()->with('success', 'Etapa removida com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['stage' => $e->getMessage()]);
        }
    }

    /**
     * Store a new criterion / delivery weight
     */
    public function storeCriterion(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para configurar critérios de avaliação.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'weight' => 'required|numeric|min:0|max:100',
            'min_score' => 'nullable|numeric|min:0',
            'max_score' => 'nullable|numeric',
            'order' => 'nullable|integer',
        ]);

        try {
            $this->hackathonService->storeCriterion($hackathon, $validated, Auth::user());

            return redirect()->back()->with('success', 'Critério / Entrega criado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['name' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing criterion
     */
    public function updateCriterion(Request $request, string $id, string $criterionId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar critérios de avaliação.');
        }

        $criterion = EvaluationCriterion::where('hackathon_id', $hackathon->id)->findOrFail($criterionId);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'weight' => 'sometimes|numeric|min:0|max:100',
            'min_score' => 'nullable|numeric|min:0',
            'max_score' => 'nullable|numeric',
            'order' => 'nullable|integer',
        ]);

        try {
            $this->hackathonService->updateCriterion($criterion, $validated, Auth::user());

            return redirect()->back()->with('success', 'Critério / Entrega atualizado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['name' => $e->getMessage()]);
        }
    }

    /**
     * Delete an existing criterion
     */
    public function destroyCriterion(string $id, string $criterionId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para remover critérios de avaliação.');
        }

        $criterion = EvaluationCriterion::where('hackathon_id', $hackathon->id)->findOrFail($criterionId);

        try {
            $this->hackathonService->deleteCriterion($criterion, Auth::user());

            return redirect()->back()->with('success', 'Critério / Entrega removido com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['criterion' => $e->getMessage()]);
        }
    }

    /**
     * Store a new challenge for an existing hackathon
     */
    public function storeChallenge(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para gerenciar desafios deste Hackathon.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'problem' => 'nullable|string',
            'objective' => 'nullable|string',
            'context' => 'nullable|string',
            'expected_results' => 'nullable|string',
            'requirements' => 'nullable|string',
            'technologies' => 'nullable|array',
            'order' => 'nullable|integer',
        ]);

        try {
            $this->hackathonService->storeChallenge($hackathon, $validated, Auth::user());

            return redirect()->back()->with('success', 'Desafio adicionado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['title' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing challenge
     */
    public function updateChallenge(Request $request, string $id, string $challengeId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar desafios deste Hackathon.');
        }

        $challenge = HackathonChallenge::where('hackathon_id', $hackathon->id)->findOrFail($challengeId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'problem' => 'nullable|string',
            'objective' => 'nullable|string',
            'context' => 'nullable|string',
            'expected_results' => 'nullable|string',
            'requirements' => 'nullable|string',
            'technologies' => 'nullable|array',
            'order' => 'nullable|integer',
        ]);

        try {
            $this->hackathonService->updateChallenge($challenge, $validated, Auth::user());

            return redirect()->back()->with('success', 'Desafio atualizado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['title' => $e->getMessage()]);
        }
    }

    /**
     * Delete an existing challenge
     */
    public function destroyChallenge(string $id, string $challengeId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStages', $hackathon)) {
            abort(403, 'Acesso não autorizado para remover desafios deste Hackathon.');
        }

        $challenge = HackathonChallenge::where('hackathon_id', $hackathon->id)->findOrFail($challengeId);

        try {
            $this->hackathonService->deleteChallenge($challenge, Auth::user());

            return redirect()->back()->with('success', 'Desafio removido com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['challenge' => $e->getMessage()]);
        }
    }

    /**
     * Update hackathon settings
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('update', $hackathon)) {
            abort(403, 'Acesso não autorizado para editar as configurações deste Hackathon.');
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'modality' => 'sometimes|in:presential,online,hybrid',
            'location' => 'nullable|string|max:255',
            'external_website' => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'livestream_url' => 'nullable|url|max:255',
            'status' => 'nullable|string|in:draft,published,registration,submission,voting,finished',
            'total_prize_pool' => 'nullable|string|max:255',
            'prizes' => 'nullable|array',
            'prizes.*.title' => 'nullable|string|max:255',
            'prizes.*.place' => 'nullable|string|max:255',
            'prizes.*.amount' => 'nullable|string|max:255',
            'prizes.*.description' => 'nullable|string',
            'prize_details' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'registration_start_date' => 'nullable|date',
            'registration_end_date' => 'nullable|date',
            'registration_type' => 'nullable|in:individual,team_only,individual_or_team',
            'team_formation_mode' => 'nullable|in:by_participants,by_organization,both',
            'team_leader_required' => 'nullable|boolean',
            'allow_team_creation' => 'nullable|boolean',
            'allow_team_invites' => 'nullable|boolean',
            'allow_team_requests' => 'nullable|boolean',
            'allow_org_team_management' => 'nullable|boolean',
            'team_formation_deadline' => 'nullable|date',
            'team_management_deadline' => 'nullable|date',
            'min_team_members' => 'sometimes|integer|min:1',
            'max_team_members' => 'sometimes|integer|gte:min_team_members',
            'max_teams' => 'nullable|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'rules' => 'nullable|string',
            'status' => 'nullable|string|in:draft,published,registration,submission,voting,finished',
        ]);

        try {
            $this->hackathonService->updateHackathon($hackathon, $validated, Auth::user());

            return redirect()->back()->with('success', 'Hackathon atualizado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['title' => $e->getMessage()]);
        }
    }

    /**
     * Update hackathon status directly
     */
    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('update', $hackathon)) {
            abort(403, 'Acesso não autorizado para alterar o status deste Hackathon.');
        }

        $validated = $request->validate([
            'status' => 'required|string|in:draft,published,registration,submission,voting,finished',
        ]);

        try {
            $this->hackathonService->updateStatus($hackathon, $validated['status'], Auth::user());

            $labels = [
                'draft' => 'Rascunho',
                'published' => 'Publicado',
                'registration' => 'Inscrições Abertas',
                'submission' => 'Submissão de Projetos',
                'voting' => 'Avaliação',
                'finished' => 'Encerrado',
            ];
            $label = $labels[$validated['status']] ?? $validated['status'];

            return redirect()->back()->with('success', "Status do hackathon atualizado para '{$label}' com sucesso!");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['status' => $e->getMessage()]);
        }
    }

    /**
     * Distribute projects to judges
     */
    public function distributeJudging(string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('manageStaff', $hackathon)) {
            abort(403, 'Acesso não autorizado para gerenciar ou distribuir projetos para jurados.');
        }

        $this->evaluationService->distributeProjects($hackathon);
        AuditService::log('hackathon.distribute_judging', $hackathon, null, null, $hackathon->organization_id, $hackathon->id);

        return redirect()->back()->with('success', 'Projetos distribuídos aos juízes com sucesso!');
    }

    /**
     * Publish hackathon final results
     */
    public function publishResults(string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        if (!\Illuminate\Support\Facades\Gate::allows('publishResults', $hackathon)) {
            abort(403, 'Acesso não autorizado para publicar resultados deste Hackathon.');
        }

        try {
            $this->hackathonService->publishResults($hackathon, Auth::user());

            return redirect()->back()->with('success', 'Resultados publicados oficialmente!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['hackathon' => $e->getMessage()]);
        }
    }

    /**
     * Aloca um participante avulso em uma equipe existente
     */
    public function assignParticipant(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $validated = $request->validate([
            'registration_id' => 'required|uuid',
            'team_id' => 'required|uuid',
        ]);

        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->findOrFail($validated['registration_id']);

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where(function ($q) use ($validated) {
                $q->where('id', $validated['team_id'])
                  ->orWhere('origin_squad_id', $validated['team_id'])
                  ->orWhere('origin_guild_id', $validated['team_id']);
            })
            ->firstOrFail();

        if ($hackathon->max_team_members && $group->members()->count() >= $hackathon->max_team_members) {
            return redirect()->back()->withErrors([
                'team_id' => "A equipe selecionada já atingiu a capacidade máxima de {$hackathon->max_team_members} integrantes."
            ]);
        }

        DB::transaction(function () use ($group, $registration, $hackathon) {
            $this->attachParticipantToGroup($group, $registration);
            AuditService::log('hackathon.participant_assigned', $hackathon, null, [
                'registration_id' => $registration->id,
                'user_id' => $registration->user_id,
                'group_id' => $group->id,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Participante alocado na equipe com sucesso!');
    }

    /**
     * Transfere um participante de uma equipe para outra
     */
    public function transferParticipant(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $validated = $request->validate([
            'registration_id' => 'required|uuid',
            'target_team_id' => 'required|uuid',
        ]);

        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->findOrFail($validated['registration_id']);

        $targetGroup = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where(function ($q) use ($validated) {
                $q->where('id', $validated['target_team_id'])
                  ->orWhere('origin_squad_id', $validated['target_team_id'])
                  ->orWhere('origin_guild_id', $validated['target_team_id']);
            })
            ->firstOrFail();

        if ($hackathon->max_team_members && $targetGroup->members()->count() >= $hackathon->max_team_members) {
            return redirect()->back()->withErrors([
                'target_team_id' => "A equipe de destino já atingiu o limite de {$hackathon->max_team_members} integrantes."
            ]);
        }

        DB::transaction(function () use ($targetGroup, $registration, $hackathon) {
            if ($registration->hackathon_group_id) {
                $oldGroup = HackathonGroup::find($registration->hackathon_group_id);
                if ($oldGroup) {
                    $oldGroup->members()->detach($registration->user_id);
                    if ($oldGroup->leader_id === $registration->user_id) {
                        $nextLeader = $oldGroup->members()->first();
                        $oldGroup->update(['leader_id' => $nextLeader?->id]);
                    }
                }
            }

            if ($registration->squad_id) {
                $oldSquad = Squad::find($registration->squad_id);
                if ($oldSquad) {
                    $oldSquad->members()->detach($registration->user_id);
                    if ($oldSquad->leader_id === $registration->user_id) {
                        $nextLeader = $oldSquad->members()->first();
                        if ($nextLeader) {
                            $oldSquad->update(['leader_id' => $nextLeader->id]);
                            $oldSquad->members()->updateExistingPivot($nextLeader->id, ['role' => 'leader']);
                        }
                    }
                }
            }

            if ($registration->guild_id) {
                $oldGuild = Guild::find($registration->guild_id);
                if ($oldGuild) {
                    $oldGuild->members()->detach($registration->user_id);
                }
            }

            $this->attachParticipantToGroup($targetGroup, $registration);

            AuditService::log('hackathon.participant_transferred', $hackathon, null, [
                'registration_id' => $registration->id,
                'user_id' => $registration->user_id,
                'target_group_id' => $targetGroup->id,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Participante transferido para a nova equipe com sucesso!');
    }

    /**
     * Remove um participante da equipe, tornando-o avulso
     */
    public function removeParticipantFromTeam(string $id, string $registrationId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $registration = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->findOrFail($registrationId);

        DB::transaction(function () use ($registration, $hackathon) {
            if ($registration->hackathon_group_id) {
                $group = HackathonGroup::find($registration->hackathon_group_id);
                if ($group) {
                    $group->members()->detach($registration->user_id);
                    if ($group->leader_id === $registration->user_id) {
                        $nextLeader = $group->members()->first();
                        $group->update(['leader_id' => $nextLeader?->id]);
                    }
                }
            }

            if ($registration->squad_id) {
                $squad = Squad::find($registration->squad_id);
                if ($squad) {
                    $squad->members()->detach($registration->user_id);
                    if ($squad->leader_id === $registration->user_id) {
                        $nextLeader = $squad->members()->first();
                        if ($nextLeader) {
                            $squad->update(['leader_id' => $nextLeader->id]);
                            $squad->members()->updateExistingPivot($nextLeader->id, ['role' => 'leader']);
                        }
                    }
                }
            }

            if ($registration->guild_id) {
                $guild = Guild::find($registration->guild_id);
                if ($guild) {
                    $guild->members()->detach($registration->user_id);
                }
            }

            $isEligible = !$hackathon->requiresTeam();
            $notes = $hackathon->requiresTeam()
                ? 'Removido da equipe. Aguardando formação ou alocação em nova equipe.'
                : null;

            $registration->update([
                'hackathon_group_id' => null,
                'squad_id' => null,
                'guild_id' => null,
                'team_id' => null,
                'participation_type' => 'individual',
                'is_eligible' => $isEligible,
                'notes' => $notes,
            ]);

            AuditService::log('hackathon.participant_removed_from_team', $hackathon, null, [
                'registration_id' => $registration->id,
                'user_id' => $registration->user_id,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Participante removido da equipe com sucesso!');
    }

    /**
     * Cria uma equipe administrativamente pela organização e aloca os participantes
     */
    public function createTeam(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'leader_id' => 'required|uuid|exists:users,id',
            'description' => 'nullable|string|max:1000',
            'member_registration_ids' => 'required|array|min:1',
            'member_registration_ids.*' => 'uuid|exists:hackathon_registrations,id',
        ]);

        if ($hackathon->max_team_members && count($validated['member_registration_ids']) > $hackathon->max_team_members) {
            return redirect()->back()->withErrors([
                'member_registration_ids' => "A equipe não pode ter mais do que {$hackathon->max_team_members} integrantes."
            ]);
        }

        DB::transaction(function () use ($hackathon, $validated) {
            $leader = User::findOrFail($validated['leader_id']);

            $squad = Squad::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . Str::random(6),
                'description' => $validated['description'] ?? null,
                'creator_id' => Auth::id() ?: $leader->id,
                'leader_id' => $leader->id,
                'created_by_organization' => true,
            ]);

            $group = HackathonGroup::create([
                'hackathon_id' => $hackathon->id,
                'origin_squad_id' => $squad->id,
                'origin_team_id' => $squad->id,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . substr($hackathon->id, 0, 8) . '-' . Str::random(4),
                'description' => $validated['description'] ?? null,
                'leader_id' => $leader->id,
                'status' => 'active',
            ]);

            $registrations = HackathonRegistration::where('hackathon_id', $hackathon->id)
                ->whereIn('id', $validated['member_registration_ids'])
                ->get();

            foreach ($registrations as $reg) {
                $role = ($reg->user_id === $leader->id) ? 'leader' : 'member';

                $group->members()->syncWithoutDetaching([
                    $reg->user_id => [
                        'id' => (string) Str::uuid(),
                        'role' => $role,
                        'joined_at' => now(),
                    ],
                ]);

                $squad->members()->syncWithoutDetaching([
                    $reg->user_id => [
                        'id' => (string) Str::uuid(),
                        'role' => $role,
                        'joined_at' => now(),
                    ],
                ]);

                $reg->update([
                    'hackathon_group_id' => $group->id,
                    'squad_id' => $squad->id,
                    'team_id' => $squad->id,
                    'participation_type' => 'team',
                    'is_eligible' => true,
                    'notes' => null,
                ]);
            }

            AuditService::log('hackathon.team_created_by_org', $hackathon, null, [
                'group_id' => $group->id,
                'squad_id' => $squad->id,
                'name' => $group->name,
                'leader_id' => $leader->id,
                'members_count' => $registrations->count(),
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Equipe criada e integrantes alocados com sucesso!');
    }

    /**
     * Define ou altera o líder de uma equipe no evento
     */
    public function setTeamLeader(Request $request, string $id, string $teamId): RedirectResponse
    {
        $hackathon = Hackathon::findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $validated = $request->validate([
            'leader_id' => 'required|uuid|exists:users,id',
        ]);

        $group = HackathonGroup::where('hackathon_id', $hackathon->id)
            ->where(function ($q) use ($teamId) {
                $q->where('id', $teamId)
                  ->orWhere('origin_squad_id', $teamId)
                  ->orWhere('origin_guild_id', $teamId);
            })
            ->firstOrFail();

        if (!$group->members()->where('users.id', $validated['leader_id'])->exists()) {
            return redirect()->back()->withErrors(['leader_id' => 'O usuário selecionado não é integrante desta equipe.']);
        }

        DB::transaction(function () use ($group, $validated, $hackathon) {
            $oldLeaderId = $group->leader_id;
            $group->update(['leader_id' => $validated['leader_id']]);

            if ($oldLeaderId && $group->members()->where('users.id', $oldLeaderId)->exists()) {
                $group->members()->updateExistingPivot($oldLeaderId, ['role' => 'member']);
            }
            $group->members()->updateExistingPivot($validated['leader_id'], ['role' => 'leader']);

            if ($group->origin_squad_id) {
                $squad = Squad::find($group->origin_squad_id);
                if ($squad) {
                    if ($oldLeaderId && $squad->members()->where('users.id', $oldLeaderId)->exists()) {
                        $squad->members()->updateExistingPivot($oldLeaderId, ['role' => 'member']);
                    }
                    $squad->update(['leader_id' => $validated['leader_id']]);
                    if ($squad->members()->where('users.id', $validated['leader_id'])->exists()) {
                        $squad->members()->updateExistingPivot($validated['leader_id'], ['role' => 'leader']);
                    }
                }
            }

            if ($group->origin_guild_id) {
                $guild = Guild::find($group->origin_guild_id);
                if ($guild) {
                    $guild->update(['leader_id' => $validated['leader_id']]);
                    if ($guild->members()->where('users.id', $validated['leader_id'])->exists()) {
                        $guild->members()->updateExistingPivot($validated['leader_id'], ['role' => 'leader']);
                    }
                }
            }

            AuditService::log('hackathon.team_leader_updated', $hackathon, null, [
                'group_id' => $group->id,
                'new_leader_id' => $validated['leader_id'],
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with('success', 'Líder da equipe atualizado com sucesso!');
    }

    /**
     * Rotina de Agrupamento Automático de Participantes Avulsos e Fechamento de Equipes
     */
    public function autoAssign(Request $request, string $id): RedirectResponse
    {
        $hackathon = Hackathon::with(['groups.members'])->findOrFail($id);
        $this->authorizeAdmin($hackathon);

        $minMembers = max(1, $hackathon->min_team_members ?: 1);
        $maxMembers = max($minMembers, $hackathon->max_team_members ?: 5);

        // Obter todas as inscrições ativas e individuais (sem grupo)
        $unassignedRegistrations = HackathonRegistration::where('hackathon_id', $hackathon->id)
            ->whereNull('hackathon_group_id')
            ->where('status', '!=', 'cancelled')
            ->with('user')
            ->get();

        if ($unassignedRegistrations->isEmpty()) {
            return redirect()->back()->with('info', 'Não há participantes avulsos para agrupar.');
        }

        $allocatedCount = 0;
        $teamsCompletedCount = 0;
        $teamsCreatedCount = 0;

        DB::transaction(function () use (
            $hackathon,
            $unassignedRegistrations,
            $minMembers,
            $maxMembers,
            &$allocatedCount,
            &$teamsCompletedCount,
            &$teamsCreatedCount
        ) {
            $pool = $unassignedRegistrations->all();

            // 1. Preencher equipes incompletas existentes que estejam abaixo do min_team_members
            $existingGroups = $hackathon->groups()->with('members')->get();
            $incompleteGroups = $existingGroups->filter(function ($g) use ($minMembers) {
                return $g->members->count() < $minMembers;
            });

            foreach ($incompleteGroups as $group) {
                $needed = $minMembers - $group->members->count();
                while ($needed > 0 && count($pool) > 0) {
                    $reg = array_shift($pool);
                    $this->attachParticipantToGroup($group, $reg);
                    $allocatedCount++;
                    $needed--;
                }
                if ($group->members()->count() >= $minMembers) {
                    $teamsCompletedCount++;
                }
            }

            // 2. Se os avulsos restantes forem insuficientes para formar uma nova equipe (< minMembers),
            // tenta alocá-los em grupos com vagas existentes
            if (count($pool) > 0 && count($pool) < $minMembers) {
                $groupsWithVacancy = $hackathon->groups()->with('members')->get()->filter(function ($g) use ($maxMembers) {
                    return $g->members->count() < $maxMembers;
                });

                foreach ($groupsWithVacancy as $group) {
                    while ($group->members()->count() < $maxMembers && count($pool) > 0) {
                        $reg = array_shift($pool);
                        $this->attachParticipantToGroup($group, $reg);
                        $allocatedCount++;
                    }
                    if (count($pool) === 0) {
                        break;
                    }
                }
            }

            // 3. Criar novas equipes para os avulsos restantes
            $targetSize = min($maxMembers, max($minMembers, 3));
            while (count($pool) >= $minMembers) {
                $take = min(count($pool), $targetSize);

                // Se sobrar um resíduo menor que o mínimo após essa retirada, absorve no grupo atual se couber
                if (count($pool) - $take > 0 && count($pool) - $take < $minMembers) {
                    $overflow = count($pool) - $take;
                    if ($take + $overflow <= $maxMembers) {
                        $take += $overflow;
                    }
                }

                $slice = array_splice($pool, 0, $take);
                $firstReg = $slice[0];
                $leaderUser = $firstReg->user;
                $teamNumber = $hackathon->groups()->count() + $teamsCreatedCount + 1;
                $teamName = "Squad " . $teamNumber;

                $squad = Squad::create([
                    'name' => $teamName,
                    'slug' => Str::slug($teamName) . '-' . Str::random(6),
                    'creator_id' => Auth::id() ?: $leaderUser->id,
                    'leader_id' => $leaderUser->id,
                    'created_by_organization' => true,
                ]);

                $group = HackathonGroup::create([
                    'hackathon_id' => $hackathon->id,
                    'origin_squad_id' => $squad->id,
                    'origin_team_id' => $squad->id,
                    'name' => $teamName,
                    'slug' => Str::slug($teamName) . '-' . substr($hackathon->id, 0, 8) . '-' . Str::random(4),
                    'leader_id' => $leaderUser->id,
                    'status' => 'active',
                ]);

                foreach ($slice as $reg) {
                    $isLeader = ($reg->user_id === $leaderUser->id);
                    $role = $isLeader ? 'leader' : 'member';

                    $group->members()->syncWithoutDetaching([
                        $reg->user_id => [
                            'id' => (string) Str::uuid(),
                            'role' => $role,
                            'joined_at' => now(),
                        ],
                    ]);

                    $squad->members()->syncWithoutDetaching([
                        $reg->user_id => [
                            'id' => (string) Str::uuid(),
                            'role' => $role,
                            'joined_at' => now(),
                        ],
                    ]);

                    $reg->update([
                        'hackathon_group_id' => $group->id,
                        'squad_id' => $squad->id,
                        'team_id' => $squad->id,
                        'participation_type' => 'team',
                        'is_eligible' => true,
                        'notes' => null,
                    ]);

                    $allocatedCount++;
                }

                $teamsCreatedCount++;
            }

            // 4. Se ainda restarem avulsos que não puderam formar equipe, distribui nas vagas existentes
            if (count($pool) > 0) {
                $anyGroupWithVacancy = $hackathon->groups()->with('members')->get()->filter(function ($g) use ($maxMembers) {
                    return $g->members->count() < $maxMembers;
                });

                foreach ($anyGroupWithVacancy as $group) {
                    while ($group->members()->count() < $maxMembers && count($pool) > 0) {
                        $reg = array_shift($pool);
                        $this->attachParticipantToGroup($group, $reg);
                        $allocatedCount++;
                    }
                    if (count($pool) === 0) {
                        break;
                    }
                }
            }

            AuditService::log('hackathon.auto_assign_completed', $hackathon, null, [
                'allocated_count' => $allocatedCount,
                'teams_completed' => $teamsCompletedCount,
                'teams_created' => $teamsCreatedCount,
            ], $hackathon->organization_id, $hackathon->id);
        });

        return redirect()->back()->with(
            'success',
            "Agrupamento concluído! {$allocatedCount} participantes foram alocados, {$teamsCompletedCount} equipes foram completadas e {$teamsCreatedCount} novas equipes foram formadas."
        );
    }

    /**
     * Auxiliar para vincular participante a um HackathonGroup e Guild correspondente
     */
    private function attachParticipantToGroup(HackathonGroup $group, HackathonRegistration $registration): void
    {
        $group->members()->syncWithoutDetaching([
            $registration->user_id => [
                'id' => (string) Str::uuid(),
                'role' => 'member',
                'joined_at' => now(),
            ]
        ]);

        if (empty($group->leader_id)) {
            $group->update(['leader_id' => $registration->user_id]);
        }

        if ($group->origin_squad_id) {
            $squad = Squad::find($group->origin_squad_id);
            if ($squad) {
                $squad->members()->syncWithoutDetaching([
                    $registration->user_id => [
                        'id' => (string) Str::uuid(),
                        'role' => 'member',
                        'joined_at' => now(),
                    ],
                ]);
            }
        }

        if ($group->origin_guild_id) {
            $guild = Guild::find($group->origin_guild_id);
            if ($guild) {
                $guild->members()->syncWithoutDetaching([
                    $registration->user_id => [
                        'id' => (string) Str::uuid(),
                        'role' => 'member',
                        'joined_at' => now(),
                    ]
                ]);
                if (empty($guild->leader_id)) {
                    $guild->update(['leader_id' => $registration->user_id]);
                }
            }
        }

        $registration->update([
            'hackathon_group_id' => $group->id,
            'squad_id' => $group->origin_squad_id,
            'guild_id' => $group->origin_guild_id,
            'team_id' => $group->origin_squad_id ?? $group->origin_guild_id,
            'participation_type' => 'team',
            'is_eligible' => true,
            'notes' => null,
        ]);
    }

    private function authorizeAdmin(Hackathon $hackathon): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if (!\Illuminate\Support\Facades\Gate::allows('manage', $hackathon)) {
            abort(403, 'Acesso não autorizado para gerenciar este Hackathon.');
        }
    }

    private function createDefaultStages(Hackathon $hackathon): void
    {
        $stages = [
            ['name' => 'Divulgação e Inscrições', 'order' => 1, 'start_date' => now(), 'end_date' => now()->addDays(14)],
            ['name' => 'Desenvolvimento', 'order' => 2, 'start_date' => now()->addDays(15), 'end_date' => now()->addDays(17)],
            ['name' => 'Submissão de Projetos', 'order' => 3, 'start_date' => now()->addDays(17), 'end_date' => now()->addDays(18)],
            ['name' => 'Avaliação dos Juízes', 'order' => 4, 'start_date' => now()->addDays(18), 'end_date' => now()->addDays(20)],
            ['name' => 'Resultado e Premiação', 'order' => 5, 'start_date' => now()->addDays(21), 'end_date' => now()->addDays(21)],
        ];

        foreach ($stages as $stage) {
            HackathonStage::create(array_merge($stage, ['hackathon_id' => $hackathon->id]));
        }
    }

    private function createDefaultCriteria(Hackathon $hackathon): void
    {
        $criteria = [
            ['name' => 'Inovação e Criatividade', 'weight' => 0.30, 'order' => 1],
            ['name' => 'Impacto e Viabilidade', 'weight' => 0.25, 'order' => 2],
            ['name' => 'Qualidade Técnica e Execução', 'weight' => 0.25, 'order' => 3],
            ['name' => 'Design e UX/UI', 'weight' => 0.10, 'order' => 4],
            ['name' => 'Apresentação (Pitch)', 'weight' => 0.10, 'order' => 5],
        ];

        foreach ($criteria as $criterion) {
            EvaluationCriterion::create(array_merge($criterion, ['hackathon_id' => $hackathon->id]));
        }
    }
}
