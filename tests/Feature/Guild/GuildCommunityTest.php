<?php

namespace Tests\Feature\Guild;

use App\Models\Guild;
use App\Models\GuildPost;
use App\Models\Hackathon;
use App\Models\HackathonGroup;
use App\Models\HackathonResult;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Squad;
use App\Models\User;
use App\Services\ContextService;
use App\Services\GuildPostService;
use App\Services\GuildService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuildCommunityTest extends TestCase
{
    use RefreshDatabase;

    protected GuildService $guildService;
    protected GuildPostService $postService;
    protected User $leader;
    protected User $moderator;
    protected User $member;
    protected User $newcomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guildService = app(GuildService::class);
        $this->postService = app(GuildPostService::class);

        $this->leader = $this->createParticipant('Lider Liga', 'lider@liga.test');
        $this->moderator = $this->createParticipant('Mod Liga', 'mod@liga.test');
        $this->member = $this->createParticipant('Membro Liga', 'membro@liga.test');
        $this->newcomer = $this->createParticipant('Novo Aluno', 'novo@liga.test');
    }

    protected function createParticipant(string $name, string $email): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('secret123'),
        ]);

        DB::table('user_participant')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    public function test_leader_and_moderators_can_add_members_while_regular_members_cannot(): void
    {
        $guild = $this->guildService->createGuild($this->leader, [
            'name' => 'Liga Universitária de Inovação',
            'tagline' => 'Conectando estudantes apaixonados por hackathons',
            'institution' => 'USP',
            'location' => 'São Paulo, SP',
            'social_links' => [
                'instagram' => 'https://instagram.com/ligainovacao',
                'github' => 'https://github.com/ligainovacao',
            ],
        ]);

        // Líder adiciona usuário já como moderador
        $this->guildService->addMember($guild, $this->leader, $this->moderator->email, 'moderator');
        $this->assertTrue($guild->fresh()->isModerator($this->moderator));

        // Moderador consegue adicionar novo membro à guilda
        $this->guildService->addMember($guild->fresh(), $this->moderator, $this->member->email);
        $this->assertTrue($guild->fresh()->isMember($this->member));

        // Membro comum NÃO pode adicionar ninguém
        $this->expectException(Exception::class);
        $this->guildService->addMember($guild->fresh(), $this->member, $this->newcomer->email);
    }

    public function test_guild_champions_showcase_automatically_displays_member_hackathon_wins(): void
    {
        $guild = $this->guildService->createGuild($this->leader, [
            'name' => 'Liga Tech Campeã',
            'is_public' => true,
        ]);
        $this->guildService->addMember($guild, $this->leader, $this->member->email);

        // Cria hackathon, squad com o membro da guilda e resultado de 1º lugar
        $org = Organization::factory()->create(['owner_id' => $this->leader->id, 'is_active' => true]);
        $hackathon = Hackathon::create([
            'organization_id' => $org->id,
            'title' => 'Hackathon Universitário Nacional',
            'slug' => 'hackathon-universitario-nacional',
            'modality' => 'online',
            'status' => 'finished',
            'results_published' => true,
        ]);

        $squad = Squad::create([
            'name' => 'Squad Vencedor',
            'slug' => 'squad-vencedor',
            'creator_id' => $this->member->id,
            'leader_id' => $this->member->id,
        ]);

        $group = HackathonGroup::create([
            'hackathon_id' => $hackathon->id,
            'origin_squad_id' => $squad->id,
            'name' => 'Squad Vencedor',
            'leader_id' => $this->member->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->member->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);

        $project = Project::create([
            'hackathon_id' => $hackathon->id,
            'hackathon_group_id' => $group->id,
            'squad_id' => $squad->id,
            'title' => 'EcoCampus',
            'slug' => 'ecocampus',
            'status' => 'submitted',
        ]);

        HackathonResult::create([
            'hackathon_id' => $hackathon->id,
            'hackathon_group_id' => $group->id,
            'squad_id' => $squad->id,
            'project_id' => $project->id,
            'placement' => 1,
            'final_score' => 9.75,
            'award_title' => '1º Lugar Geral',
            'is_podium' => true,
            'published_at' => now(),
        ]);

        $showcase = $this->guildService->getChampionsShowcase($guild->fresh());

        $this->assertEquals(1, $showcase['stats']['total_trophies']);
        $this->assertEquals(1, $showcase['stats']['first_places']);
        $this->assertEquals('EcoCampus', $showcase['achievements'][0]['project']['title']);
        $this->assertEquals($this->member->id, $showcase['achievements'][0]['guild_members'][0]['id']);
    }

    public function test_leader_and_moderators_can_publish_mini_blog_posts_visible_publicly(): void
    {
        $guild = $this->guildService->createGuild($this->leader, [
            'name' => 'Guilda Dev Nordeste',
            'social_links' => [
                'discord' => 'https://discord.gg/devnordeste',
                'linkedin' => 'https://linkedin.com/company/devnordeste',
            ],
            'is_public' => true,
        ]);
        $this->guildService->addMember($guild, $this->leader, $this->moderator->email, 'moderator');
        $this->guildService->addMember($guild, $this->leader, $this->member->email);

        // Moderador publica evento no mini-blog via HTTP
        $response = $this->actingAs($this->moderator)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('participant.guilds.posts.store', $guild->id), [
                'title' => 'Meetup de Preparação para Hackathons',
                'category' => GuildPost::CATEGORY_EVENT,
                'excerpt' => 'Encontro aberto para montar squads e treinar pitch.',
                'content' => 'Venha participar do nosso meetup preparatório!',
                'event_location' => 'Auditório Central',
                'status' => GuildPost::STATUS_PUBLISHED,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $post = GuildPost::where('guild_id', $guild->id)->firstOrFail();

        // Membro comum não pode publicar
        $this->actingAs($this->member)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('participant.guilds.posts.store', $guild->id), [
                'title' => 'Post Não Autorizado',
                'content' => 'Conteúdo bloqueado',
            ])
            ->assertForbidden();

        // Página pública da guilda exibe redes sociais e post do mini-blog
        $this->get(route('guild.show', $guild->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Site/Guild/Show')
                ->where('guild.social_links.discord', 'https://discord.gg/devnordeste')
                ->has('posts', 1)
                ->where('posts.0.title', 'Meetup de Preparação para Hackathons')
            );

        // Página pública do post funciona
        $this->get(route('guild.blog.show', [$guild->slug, $post->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Site/Guild/PostShow')
                ->where('post.title', 'Meetup de Preparação para Hackathons')
            );
    }
}
