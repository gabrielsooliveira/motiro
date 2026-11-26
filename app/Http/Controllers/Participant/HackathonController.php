<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Hackathon;
use App\Models\HackathonRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Carrega equipes/guilds do usuário para o modal de inscrição
        $userTeams = [];
        if ($user) {
            $userTeams = $user->guilds()->with('members')->get();
        }

        return Inertia::render('Participant/Dashboard/Hackathons', [
            'hackathons' => $hackathons,
            'filters' => $request->only(['search', 'modality', 'status', 'registration_type', 'my_status', 'sort']),
            'userTeams' => $userTeams,
        ]);
    }
}
