<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Squad;
use App\Models\SquadInvitation;
use App\Models\User;
use App\Services\SquadService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SquadController extends Controller
{
    public function __construct(
        protected SquadService $squadService
    ) {}

    /**
     * Lista os squads que o participante integra + convites pendentes.
     */
    public function index(): Response
    {
        $user = Auth::user();

        $squads = $user->squads()
            ->with(['members', 'leader', 'creator'])
            ->withCount(['projects', 'hackathonGroups', 'results'])
            ->latest('squads.created_at')
            ->get();

        $invitations = SquadInvitation::where(function ($query) use ($user) {
                $query->where('invitee_id', $user->id)
                    ->orWhere('email', $user->email);
            })
            ->where('type', 'invite')
            ->where('status', 'pending')
            ->with(['squad.leader', 'inviter'])
            ->latest()
            ->get();

        return Inertia::render('Participant/Dashboard/Squad/Index', [
            'squads' => $squads,
            'invitations' => $invitations,
        ]);
    }

    /**
     * Painel detalhado do Squad (membros, liderança, convites, projetos e histórico de hackathons).
     */
    public function show(string $id): Response
    {
        $squad = Squad::with([
            'members',
            'leader',
            'creator',
            'invitations' => fn ($q) => $q->where('status', 'pending')->with(['invitee', 'inviter'])->latest(),
        ])->findOrFail($id);

        $user = Auth::user();
        if (!$squad->isMember($user) && !$squad->isLeader($user)) {
            abort(403, 'Acesso não autorizado para este squad.');
        }

        return Inertia::render('Participant/Dashboard/Squad/Show', [
            'squad' => $squad,
            'isLeader' => $squad->isLeader($user),
            'isCreator' => $squad->isCreator($user),
            'currentUserId' => $user->id,
            'projects' => $this->squadService->getProjects($squad),
            'hackathonHistory' => $this->squadService->getHackathonHistory($squad),
        ]);
    }

    /**
     * Cria um novo Squad (usuário autenticado assume como líder obrigatório).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'area_of_focus' => 'nullable|string|max:120',
            'technologies' => 'nullable',
            'logo' => 'nullable|image|max:4096',
            'invite_emails' => 'nullable',
        ]);

        try {
            $squad = $this->squadService->createSquad(Auth::user(), $validated);

            return redirect()
                ->route('participant.squads.show', $squad->id)
                ->with('success', 'Squad criado com sucesso! Você é o líder deste squad.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['name' => $e->getMessage()]);
        }
    }

    /**
     * Atualiza informações do Squad (somente líder).
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $squad = Squad::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'area_of_focus' => 'nullable|string|max:120',
            'technologies' => 'nullable',
            'logo' => 'nullable|image|max:4096',
        ]);

        try {
            $this->squadService->updateSquad($squad, $validated, Auth::user());

            return redirect()->back()->with('success', 'Squad atualizado com sucesso!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['update' => $e->getMessage()]);
        }
    }

    /**
     * Exclui o Squad (somente líder).
     */
    public function destroy(string $id): RedirectResponse
    {
        $squad = Squad::findOrFail($id);

        try {
            $this->squadService->deleteSquad($squad, Auth::user());

            return redirect()
                ->route('participant.squads.index')
                ->with('success', 'Squad excluído com sucesso.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['destroy' => $e->getMessage()]);
        }
    }

    /**
     * Substitui a liderança do Squad (ação exclusiva do líder atual).
     */
    public function transferLeadership(Request $request, string $id): RedirectResponse
    {
        $squad = Squad::findOrFail($id);

        $validated = $request->validate([
            'leader_id' => 'required|uuid|exists:users,id',
        ]);

        $newLeader = User::findOrFail($validated['leader_id']);

        try {
            $this->squadService->transferLeadership($squad, $newLeader, Auth::user());

            return redirect()->back()->with('success', "Liderança transferida para {$newLeader->name}!");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['leader_id' => $e->getMessage()]);
        }
    }

    /**
     * Envia convite para o Squad (exclusivo do líder).
     */
    public function invite(Request $request, string $id): RedirectResponse
    {
        $squad = Squad::findOrFail($id);

        $validated = $request->validate([
            'email' => 'required|string|max:255',
        ]);

        try {
            $this->squadService->inviteMember($squad, Auth::user(), $validated['email']);

            return redirect()->back()->with('success', 'Convite enviado com sucesso!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['email' => $e->getMessage()]);
        }
    }

    public function resendInvite(string $invitationId): RedirectResponse
    {
        $invitation = SquadInvitation::with('squad')->findOrFail($invitationId);

        try {
            $this->squadService->resendInvitation($invitation, Auth::user());

            return redirect()->back()->with('success', 'Convite reenviado com sucesso!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function cancelInvite(string $invitationId): RedirectResponse
    {
        $invitation = SquadInvitation::with('squad')->findOrFail($invitationId);

        try {
            $this->squadService->cancelInvitation($invitation, Auth::user());

            return redirect()->back()->with('success', 'Convite cancelado.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function acceptInvite(string $invitationId): RedirectResponse
    {
        $invitation = SquadInvitation::with('squad')->findOrFail($invitationId);

        try {
            $squad = $this->squadService->acceptInvitation($invitation, Auth::user());

            return redirect()
                ->route('participant.squads.show', $squad->id)
                ->with('success', "Você agora faz parte do squad '{$squad->name}'!");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function declineInvite(string $invitationId): RedirectResponse
    {
        $invitation = SquadInvitation::findOrFail($invitationId);

        try {
            $this->squadService->declineInvitation($invitation, Auth::user());

            return redirect()->back()->with('success', 'Convite recusado.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function removeMember(string $id, string $userId): RedirectResponse
    {
        $squad = Squad::findOrFail($id);
        $member = User::findOrFail($userId);

        try {
            $this->squadService->removeMember($squad, $member, Auth::user());

            return redirect()->back()->with('success', "{$member->name} foi removido do squad.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['member' => $e->getMessage()]);
        }
    }

    public function leave(string $id): RedirectResponse
    {
        $squad = Squad::findOrFail($id);

        try {
            $this->squadService->leaveSquad($squad, Auth::user());

            return redirect()
                ->route('participant.squads.index')
                ->with('success', 'Você saiu do squad.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['leave' => $e->getMessage()]);
        }
    }

    /**
     * Página pública de visualização de convite por token.
     */
    public function showInvitation(string $token): Response
    {
        $hashed = hash('sha256', $token);
        $invitation = SquadInvitation::with(['squad.members', 'squad.leader', 'inviter'])
            ->where(function ($q) use ($token, $hashed) {
                $q->where('token', $hashed)->orWhere('token', $token);
            })
            ->first();

        return Inertia::render('Site/Squad/Invitation', [
            'token' => $token,
            'invitation' => $invitation,
            'isValid' => $invitation ? $invitation->isPending() : false,
            'isAuthenticated' => Auth::check(),
        ]);
    }

    public function acceptInvitationByToken(string $token): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('participant.login', ['redirect' => route('squad.invitations.show', $token)]);
        }

        try {
            $squad = $this->squadService->acceptInvitationByToken($token, Auth::user());

            return redirect()
                ->route('participant.squads.show', $squad->id)
                ->with('success', "Bem-vindo ao squad '{$squad->name}'!");
        } catch (Exception $e) {
            return redirect()
                ->route('squad.invitations.show', $token)
                ->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function declineInvitationByToken(string $token): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('participant.login', ['redirect' => route('squad.invitations.show', $token)]);
        }

        try {
            $this->squadService->declineInvitationByToken($token, Auth::user());

            return redirect()
                ->route('participant.squads.index')
                ->with('success', 'Convite recusado.');
        } catch (Exception $e) {
            return redirect()
                ->route('squad.invitations.show', $token)
                ->withErrors(['invitation' => $e->getMessage()]);
        }
    }
}
