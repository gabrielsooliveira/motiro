<?php

namespace App\Services;

use App\Models\Guild;
use App\Models\GuildPost;
use App\Models\User;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuildPostService
{
    public function createPost(Guild $guild, User $author, array $data): GuildPost
    {
        if (!$guild->canPublishPosts($author)) {
            throw new Exception('Apenas o líder ou moderadores podem publicar no mini-blog da guilda.');
        }

        $title = trim($data['title'] ?? '');
        if ($title === '') {
            throw new Exception('O título da publicação é obrigatório.');
        }

        $slug = $this->generateUniqueSlug($guild, $title);
        $coverPath = null;

        if (!empty($data['cover_image']) && $data['cover_image'] instanceof UploadedFile) {
            $coverPath = $data['cover_image']->store('guilds/posts', 'public');
        } elseif (!empty($data['cover_image']) && is_string($data['cover_image'])) {
            $coverPath = $data['cover_image'];
        }

        $status = in_array($data['status'] ?? 'published', [GuildPost::STATUS_DRAFT, GuildPost::STATUS_PUBLISHED], true)
            ? $data['status']
            : GuildPost::STATUS_PUBLISHED;

        $category = in_array($data['category'] ?? 'news', [
            GuildPost::CATEGORY_NEWS,
            GuildPost::CATEGORY_EVENT,
            GuildPost::CATEGORY_ACHIEVEMENT,
            GuildPost::CATEGORY_ARTICLE,
        ], true) ? $data['category'] : GuildPost::CATEGORY_NEWS;

        $post = GuildPost::create([
            'guild_id' => $guild->id,
            'author_id' => $author->id,
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $data['excerpt'] ?? Str::limit(strip_tags((string) ($data['content'] ?? '')), 180),
            'content' => $data['content'],
            'cover_image' => $coverPath,
            'category' => $category,
            'event_date' => !empty($data['event_date']) ? $data['event_date'] : null,
            'event_location' => $data['event_location'] ?? null,
            'event_url' => $data['event_url'] ?? null,
            'status' => $status,
            'published_at' => $status === GuildPost::STATUS_PUBLISHED ? ($data['published_at'] ?? now()) : null,
        ]);

        AuditService::log('guild.post_created', $guild, null, [
            'post_id' => $post->id,
            'title' => $post->title,
            'category' => $post->category,
        ]);

        return $post->load('author');
    }

    public function updatePost(GuildPost $post, User $actor, array $data): GuildPost
    {
        $guild = $post->guild;
        if (!$guild->canPublishPosts($actor)) {
            throw new Exception('Apenas o líder ou moderadores podem editar publicações do mini-blog.');
        }

        $updateData = [];

        if (isset($data['title']) && trim($data['title']) !== '') {
            $newTitle = trim($data['title']);
            $updateData['title'] = $newTitle;
            if ($newTitle !== $post->title) {
                $updateData['slug'] = $this->generateUniqueSlug($guild, $newTitle, $post->id);
            }
        }

        foreach (['excerpt', 'content', 'category', 'event_date', 'event_location', 'event_url'] as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field] === '' ? null : $data[$field];
            }
        }

        if (isset($data['status']) && in_array($data['status'], [GuildPost::STATUS_DRAFT, GuildPost::STATUS_PUBLISHED], true)) {
            $updateData['status'] = $data['status'];
            if ($data['status'] === GuildPost::STATUS_PUBLISHED && !$post->published_at) {
                $updateData['published_at'] = now();
            }
        }

        if (!empty($data['cover_image']) && $data['cover_image'] instanceof UploadedFile) {
            if ($post->cover_image && Storage::disk('public')->exists($post->cover_image)) {
                Storage::disk('public')->delete($post->cover_image);
            }
            $updateData['cover_image'] = $data['cover_image']->store('guilds/posts', 'public');
        }

        $post->update($updateData);

        AuditService::log('guild.post_updated', $guild, null, [
            'post_id' => $post->id,
        ]);

        return $post->fresh('author');
    }

    public function deletePost(GuildPost $post, User $actor): void
    {
        $guild = $post->guild;
        if (!$guild->canPublishPosts($actor)) {
            throw new Exception('Apenas o líder ou moderadores podem excluir publicações do mini-blog.');
        }

        $post->delete();

        AuditService::log('guild.post_deleted', $guild, ['post_id' => $post->id, 'title' => $post->title], null);
    }

    private function generateUniqueSlug(Guild $guild, string $title, ?string $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $counter = 1;

        while (
            GuildPost::withTrashed()
                ->where('guild_id', $guild->id)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
