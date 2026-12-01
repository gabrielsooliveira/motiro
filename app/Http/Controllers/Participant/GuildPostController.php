<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Guild;
use App\Models\GuildPost;
use App\Services\GuildPostService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuildPostController extends Controller
{
    public function __construct(
        protected GuildPostService $postService
    ) {}

    public function store(Request $request, string $guildId): RedirectResponse
    {
        $guild = Guild::findOrFail($guildId);

        if (!$guild->canPublishPosts(Auth::user())) {
            abort(403, 'Apenas o líder ou moderadores podem publicar no mini-blog da guilda.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'excerpt' => 'nullable|string|max:300',
            'content' => 'required|string|max:20000',
            'category' => 'nullable|in:news,event,achievement,article',
            'event_date' => 'nullable|date',
            'event_location' => 'nullable|string|max:255',
            'event_url' => 'nullable|url|max:500',
            'status' => 'nullable|in:draft,published',
            'cover_image' => 'nullable|image|max:4096',
        ]);

        try {
            $this->postService->createPost($guild, Auth::user(), $validated);

            return redirect()->back()->with('success', 'Publicação criada no mini-blog da guilda!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['post' => $e->getMessage()]);
        }
    }

    public function update(Request $request, string $guildId, string $postId): RedirectResponse
    {
        $guild = Guild::findOrFail($guildId);
        $post = GuildPost::where('guild_id', $guild->id)->findOrFail($postId);

        if (!$guild->canPublishPosts(Auth::user())) {
            abort(403, 'Apenas o líder ou moderadores podem editar publicações.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'excerpt' => 'nullable|string|max:300',
            'content' => 'required|string|max:20000',
            'category' => 'nullable|in:news,event,achievement,article',
            'event_date' => 'nullable|date',
            'event_location' => 'nullable|string|max:255',
            'event_url' => 'nullable|url|max:500',
            'status' => 'nullable|in:draft,published',
            'cover_image' => 'nullable|image|max:4096',
        ]);

        try {
            $this->postService->updatePost($post, Auth::user(), $validated);

            return redirect()->back()->with('success', 'Publicação atualizada com sucesso!');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['post' => $e->getMessage()]);
        }
    }

    public function destroy(string $guildId, string $postId): RedirectResponse
    {
        $guild = Guild::findOrFail($guildId);
        $post = GuildPost::where('guild_id', $guild->id)->findOrFail($postId);

        if (!$guild->canPublishPosts(Auth::user())) {
            abort(403, 'Apenas o líder ou moderadores podem excluir publicações.');
        }

        try {
            $this->postService->deletePost($post, Auth::user());

            return redirect()->back()->with('success', 'Publicação removida do mini-blog.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['post' => $e->getMessage()]);
        }
    }
}
