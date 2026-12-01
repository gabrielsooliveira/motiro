<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guild;
use App\Models\GuildPost;
use App\Services\GuildService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuildController extends Controller
{
    public function __construct(
        protected GuildService $guildService
    ) {}

    /**
     * Diretório público de Guildas / Comunidades.
     */
    public function index(Request $request): Response
    {
        $query = Guild::query()
            ->where('is_public', true)
            ->with(['leader'])
            ->withCount(['members', 'publishedPosts']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $guilds = $query->latest()->get()->map(function (Guild $guild) {
            $showcase = $this->guildService->getChampionsShowcase($guild);
            $guild->setAttribute('trophies_count', $showcase['stats']['total_trophies'] ?? 0);
            return $guild;
        });

        return Inertia::render('Site/Guild/Index', [
            'guilds' => $guilds,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Página pública da Guilda: sobre, redes sociais, membros, vitrine dos campeões e mini-blog.
     */
    public function show(string $slug): Response
    {
        $guild = Guild::with([
            'leader',
            'members',
            'publishedPosts' => fn ($q) => $q->with('author')->latest('published_at'),
        ])
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)->orWhere('id', $slug);
            })
            ->where('is_public', true)
            ->firstOrFail();

        $championsShowcase = $this->guildService->getChampionsShowcase($guild);

        return Inertia::render('Site/Guild/Show', [
            'guild' => $guild,
            'championsShowcase' => $championsShowcase,
            'posts' => $guild->publishedPosts,
        ]);
    }

    /**
     * Página pública de leitura de um post/evento do mini-blog da Guilda.
     */
    public function showPost(string $guildSlug, string $postSlug): Response
    {
        $guild = Guild::where(function ($q) use ($guildSlug) {
                $q->where('slug', $guildSlug)->orWhere('id', $guildSlug);
            })
            ->where('is_public', true)
            ->firstOrFail();

        $post = GuildPost::with('author')
            ->where('guild_id', $guild->id)
            ->where('slug', $postSlug)
            ->published()
            ->firstOrFail();

        $recentPosts = GuildPost::where('guild_id', $guild->id)
            ->where('id', '!=', $post->id)
            ->published()
            ->latest('published_at')
            ->take(4)
            ->get();

        return Inertia::render('Site/Guild/PostShow', [
            'guild' => $guild,
            'post' => $post,
            'recentPosts' => $recentPosts,
        ]);
    }
}
