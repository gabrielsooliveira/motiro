<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Squad;
use App\Services\SquadService;
use Inertia\Inertia;
use Inertia\Response;

class SquadController extends Controller
{
    public function __construct(
        protected SquadService $squadService
    ) {}

    /**
     * Vitrine pública de um Squad: membros, projetos já feitos e histórico de hackathons com colocações.
     */
    public function show(string $slug): Response
    {
        $squad = Squad::with(['members', 'leader'])
            ->where('slug', $slug)
            ->orWhere('id', $slug)
            ->firstOrFail();

        $projects = $this->squadService->getProjects($squad);
        $history = $this->squadService->getHackathonHistory($squad);

        $stats = [
            'hackathons_count' => $history->count(),
            'projects_count' => $projects->count(),
            'podiums_count' => $history->where('is_podium', true)->count(),
            'first_places_count' => $history->where('placement', 1)->count(),
        ];

        return Inertia::render('Site/Squad/Show', [
            'squad' => $squad,
            'projects' => $projects,
            'hackathonHistory' => $history,
            'stats' => $stats,
        ]);
    }
}
