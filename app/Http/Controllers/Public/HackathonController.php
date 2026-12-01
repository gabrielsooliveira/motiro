<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Hackathon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class HackathonController extends Controller
{
    /**
     * Catálogo público de hackathons abertos, publicados e em andamento.
     */
    public function index(Request $request): Response
    {
        $query = Hackathon::with(['organization', 'stages', 'challenges'])
            ->whereIn('status', ['published', 'registration', 'in_progress', 'submission', 'voting', 'finished']);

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

        if ($request->filled('modality')) {
            $query->where('modality', $request->query('modality'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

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

        $sort = $request->query('sort', 'latest');
        if ($sort === 'deadline') {
            $query->orderBy('registration_end_date', 'asc');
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

        return Inertia::render('Site/Hackathon/Index', [
            'hackathons' => $hackathons,
            'filters' => $request->only(['search', 'modality', 'category', 'status', 'sort']),
        ]);
    }

    /**
     * Exibição detalhada de um hackathon público pelo slug ou ID.
     */
    public function show(string $slug): Response
    {
        $hackathon = Hackathon::with([
            'organization',
            'stages',
            'challenges',
            'evaluationCriteria',
            'registrations.guild.members',
            'projects.team',
        ])
        ->where(function ($q) use ($slug) {
            $q->where('slug', $slug)->orWhere('id', $slug);
        })
        ->firstOrFail();

        // Se estiver em rascunho, apenas organizadores da instituição podem ver
        if ($hackathon->status === 'draft') {
            $user = Auth::user();
            if (!$user || !$user->canManageHackathon($hackathon)) {
                abort(404);
            }
        }

        $user = Auth::user();
        $userTeams = [];
        $userRegisteredTeamId = null;
        $userRegistration = null;

        if ($user) {
            $userTeams = $user->squads()->with('members')->get();
            $userRegistration = $hackathon->registrations()
                ->where('user_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($userRegistration && ($userRegistration->squad_id || $userRegistration->guild_id)) {
                $userRegisteredTeamId = $userRegistration->squad_id ?? $userRegistration->guild_id;
            }
        }

        $participantsCount = $hackathon->registrations()->where('status', 'approved')->count();
        $teamsCount = $hackathon->registrations()
            ->whereNotNull('hackathon_group_id')
            ->where('status', 'approved')
            ->distinct('hackathon_group_id')
            ->count('hackathon_group_id');

        return Inertia::render('Site/Hackathon/Show', [
            'hackathon' => $hackathon,
            'teamsCount' => $teamsCount,
            'participantsCount' => $participantsCount,
            'userTeams' => $userTeams,
            'userRegisteredTeamId' => $userRegisteredTeamId,
            'userRegistration' => $userRegistration,
        ]);
    }
}
