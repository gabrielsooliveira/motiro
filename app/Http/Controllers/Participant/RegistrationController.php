<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Guild;
use App\Models\Hackathon;
use App\Models\HackathonRegistration;
use App\Models\Squad;
use App\Services\ContextService;
use App\Services\RegistrationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    protected RegistrationService $registrationService;

    public function __construct(RegistrationService $registrationService)
    {
        $this->registrationService = $registrationService;
    }

    /**
     * Submeter inscrição (individual ou por equipe) em um hackathon
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('select.login')->with('error', 'Faça login para se inscrever no Hackathon.');
        }

        $validated = $request->validate([
            'hackathon_id' => 'required|uuid|exists:hackathons,id',
            'participation_type' => 'nullable|in:individual,team',
            'type' => 'nullable|in:individual,team',
            'squad_id' => 'nullable|uuid',
            'team_id' => 'nullable|uuid',
            'guild_id' => 'nullable|uuid',
            'custom_answers' => 'nullable|array',
            'submitted_documents' => 'nullable|array',
        ]);

        $hackathon = Hackathon::findOrFail($validated['hackathon_id']);
        $teamId = $validated['squad_id'] ?? $validated['team_id'] ?? $validated['guild_id'] ?? null;
        $participationType = $validated['participation_type'] ?? $validated['type'] ?? null;

        if (!$participationType) {
            $participationType = (!empty($teamId) && $hackathon->allowsTeamRegistration()) ? 'team' : 'individual';
        }

        try {
            if ($participationType === 'team') {
                if (!$hackathon->allowsTeamRegistration()) {
                    return redirect()->back()->withErrors([
                        'registration' => 'Este Hackathon aceita apenas inscrições individuais.',
                        'team_id' => 'Este Hackathon aceita apenas inscrições individuais.',
                    ])->with('error', 'Este Hackathon aceita apenas inscrições individuais.');
                }

                if (empty($teamId)) {
                    return redirect()->back()->withErrors([
                        'registration' => 'Selecione um squad para realizar a inscrição por equipe.',
                        'team_id' => 'Selecione um squad para realizar a inscrição por equipe.',
                    ])->with('error', 'Selecione um squad para realizar a inscrição por equipe.');
                }

                $team = Squad::with('members')->find($teamId)
                    ?? Guild::with('members')->findOrFail($teamId);

                $this->registrationService->registerTeam(
                    $hackathon,
                    $team,
                    $user,
                    $validated['custom_answers'] ?? [],
                    $validated['submitted_documents'] ?? []
                );

                return redirect()->back()->with('success', "Inscrição do squad '{$team->name}' realizada com sucesso!");
            }

            // Inscrição individual
            $this->registrationService->registerIndividual(
                $hackathon,
                $user,
                $validated['custom_answers'] ?? [],
                $validated['submitted_documents'] ?? []
            );

            return redirect()->back()->with('success', 'Inscrição individual realizada com sucesso!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors([
                'registration' => $e->getMessage(),
                'error' => $e->getMessage(),
            ])->with('error', $e->getMessage());
        }
    }

    /**
     * Cancelar inscrição ativa ou pendente
     */
    public function cancel(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $registration = HackathonRegistration::with(['hackathon', 'guild'])->findOrFail($id);

        if (!Gate::allows('cancel', $registration)) {
            abort(403, 'Acesso não autorizado para cancelar esta inscrição.');
        }

        try {
            $this->registrationService->cancelRegistration($registration, $user);
            return redirect()->back()->with('success', 'Inscrição cancelada com sucesso.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors([
                'registration' => $e->getMessage(),
                'error' => $e->getMessage(),
            ])->with('error', $e->getMessage());
        }
    }

    /**
     * Atualização administrativa de status da inscrição (aprovação, recusa, análise)
     */
    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $registration = HackathonRegistration::with('hackathon.organization')->findOrFail($id);

        if (!Gate::allows('updateStatus', $registration)) {
            abort(403, 'Acesso não autorizado para alterar o status das inscrições deste Hackathon.');
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,under_review,disqualified',
            'reason' => 'nullable|string',
        ]);

        $this->registrationService->updateStatus(
            $registration,
            $validated['status'],
            $user,
            $validated['reason'] ?? null
        );

        return redirect()->back()->with('success', 'Status da inscrição atualizado com sucesso!');
    }

    /**
     * Painel "Meus Hackathons" do participante
     */
    public function myHackathons(Request $request): Response
    {
        $user = Auth::user();

        if ($request->session()->get('current_context') !== ContextService::CONTEXT_COMPETITOR) {
            ContextService::setCompetitorContext($request);
        }

        $registrations = HackathonRegistration::with([
            'hackathon.organization',
            'squad.members',
            'guild.members',
            'group.members',
            'approver',
        ])
        ->where('user_id', $user->id)
        ->latest()
        ->get();

        return Inertia::render('Participant/Dashboard/MyHackathons', [
            'registrations' => $registrations,
            'user' => $user,
        ]);
    }
}
