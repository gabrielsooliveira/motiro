<?php

namespace App\Policies;

use App\Models\HackathonMember;
use App\Models\HackathonRegistration;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HackathonRegistrationPolicy
{
    use HandlesAuthorization;

    /**
     * Determina se o usuário pode visualizar a inscrição.
     */
    public function view(User $user, HackathonRegistration $registration): bool
    {
        if ($registration->user_id === $user->id) {
            return true;
        }

        if ($registration->squad_id && $registration->squad?->members()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($registration->guild_id && $registration->guild?->members()->where('users.id', $user->id)->exists()) {
            return true;
        }

        $hackathon = $registration->hackathon;
        if ($hackathon) {
            if ($hackathon->organization && $hackathon->organization->owner_id === $user->id) {
                return true;
            }
            if ($user->isOrganizationAdmin($hackathon->organization_id)) {
                return true;
            }
            if (HackathonMember::where('hackathon_id', $hackathon->id)->where('user_id', $user->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determina se o usuário pode alterar o status da inscrição (aprovar, reprovar, desqualificar).
     */
    public function updateStatus(User $user, HackathonRegistration $registration): bool
    {
        $hackathon = $registration->hackathon;
        if (!$hackathon) {
            return false;
        }

        // Proprietário da organização dona do hackathon
        if ($hackathon->organization && $hackathon->organization->owner_id === $user->id) {
            return true;
        }

        // Administrador ou Gestor da organização
        $orgRole = $user->getOrganizationRole($hackathon->organization_id);
        if (in_array($orgRole, ['owner', 'admin', 'manager'])) {
            return true;
        }

        // Membro da equipe organizadora do hackathon com papel admin ou manager
        $member = HackathonMember::where('hackathon_id', $hackathon->id)
            ->where('user_id', $user->id)
            ->first();

        if ($member && in_array($member->role, ['admin', 'manager'])) {
            return true;
        }

        return false;
    }

    /**
     * Determina se o participante ou líder pode cancelar a inscrição.
     */
    public function cancel(User $user, HackathonRegistration $registration): bool
    {
        if ($registration->user_id === $user->id) {
            return true;
        }

        if ($registration->squad_id && $registration->squad?->leader_id === $user->id) {
            return true;
        }

        if ($registration->guild_id && $registration->guild?->leader_id === $user->id) {
            return true;
        }

        return false;
    }
}
