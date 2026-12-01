<?php

namespace Tests\Feature\Squad;

use App\Models\Evaluation;
use App\Models\Hackathon;
use App\Models\HackathonGroup;
use App\Models\HackathonRegistration;
use App\Models\HackathonResult;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\Project;
use App\Models\Squad;
use App\Models\User;
use App\Services\ContextService;
use App\Services\HackathonService;
use App\Services\RegistrationService;
use App\Services\SquadService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SquadDomainTest extends TestCase
{
    use RefreshDatabase;

    protected SquadService $squadService;
    protected User $leader;
    protected User $member;
    protected User $outsider;
    protected User $orgAdmin;
    protected Organization $organization;
    protected Hackathon $hackathon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->squadService = app(SquadService::class);
        $this->leader = $this->createParticipant('Alice Lider', 'alice@motiro.test');
        $this->member = $this->createParticipant('Bruno Dev', 'bruno@motiro.test');
        $this->outsider = $this->createParticipant('Carla Extra', 'carla@motiro.test');

        $this->orgAdmin = User::factory()->create([
            'name' => 'Org Admin',
            'email' => 'org@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->orgAdmin->id,
            'name' => 'Org Hack',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->orgAdmin->id],
            ['role' => 'admin', 'is_active' => true]
        );

        $this->hackathon = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Motirõ 2026',
            'slug' => 'hackathon-motiro-2026',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual_or_team',
            'team_formation_mode' => 'by_participants',
            'team_leader_required' => true,
            'allow_team_creation' => true,
            'allow_org_team_management' => true,
            'min_team_members' => 2,
            'max_team_members' => 3,
            'auto_approve_registrations' => true,
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDays(10),
        ]);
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

    public function test_squad_has_mandatory_leader_and_only_leader_can_invite(): void
    {
        $squad = $this->squadService->createSquad($this->leader, ['name' => 'Squad Alpha']);

        $this->assertEquals($this->leader->id, $squad->leader_id);
        $this->assertTrue($squad->isLeader($this->leader));

        // Líder convida e membro aceita
        $invitation = $this->squadService->inviteMember($squad, $this->leader, $this->member->email);
        $this->squadService->acceptInvitation($invitation, $this->member);
        $this->assertTrue($squad->fresh()->isMember($this->member));

        // Membro comum NÃO pode convidar
        $this->expectException(Exception::class);
        $this->squadService->inviteMember($squad->fresh(), $this->member, $this->outsider->email);
    }

    public function test_only_leader_can_transfer_leadership_and_cannot_leave_without_transfer(): void
    {
        $squad = $this->squadService->createSquad($this->leader, ['name' => 'Squad Beta']);
        $inv = $this->squadService->inviteMember($squad, $this->leader, $this->member->email);
        $this->squadService->acceptInvitation($inv, $this->member);

        // Líder não pode sair enquanto houver outros membros sem transferir liderança
        try {
            $this->squadService->leaveSquad($squad->fresh(), $this->leader);
            $this->fail('Deveria impedir saída do líder sem transferência.');
        } catch (Exception $e) {
            $this->assertStringContainsString('transfira a liderança', strtolower($e->getMessage()));
        }

        // Membro comum não pode transferir liderança
        try {
            $this->squadService->transferLeadership($squad->fresh(), $this->member, $this->member);
            $this->fail('Membro comum não deveria transferir liderança.');
        } catch (Exception $e) {
            $this->assertStringContainsString('líder', strtolower($e->getMessage()));
        }

        // Líder atual transfere liderança para o membro
        $updated = $this->squadService->transferLeadership($squad->fresh(), $this->member, $this->leader);
        $this->assertEquals($this->member->id, $updated->leader_id);
        $this->assertTrue($updated->isLeader($this->member));
        $this->assertFalse($updated->isLeader($this->leader));
    }

    public function test_squad_can_register_together_respecting_hackathon_member_limits(): void
    {
        $regService = app(RegistrationService::class);
        $squad = $this->squadService->createSquad($this->leader, ['name' => 'Squad Limites']);

        // Apenas 1 integrante -> falha pois mínimo é 2
        try {
            $regService->registerSquad($this->hackathon, $squad, $this->leader);
            $this->fail('Deveria rejeitar squad abaixo do mínimo.');
        } catch (Exception $e) {
            $this->assertStringContainsString('mínimo', strtolower($e->getMessage()));
        }

        // Adiciona segundo integrante -> sucesso (inscreve todos juntos)
        $inv = $this->squadService->inviteMember($squad, $this->leader, $this->member->email);
        $this->squadService->acceptInvitation($inv, $this->member);

        $reg = $regService->registerSquad($this->hackathon, $squad->fresh(), $this->leader);

        $this->assertEquals($squad->id, $reg->squad_id);
        $this->assertDatabaseHas('hackathon_registrations', [
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->leader->id,
            'squad_id' => $squad->id,
        ]);
        $this->assertDatabaseHas('hackathon_registrations', [
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->member->id,
            'squad_id' => $squad->id,
        ]);
    }

    public function test_organizer_can_assemble_squad_creating_reusable_permanent_squad(): void
    {
        $reg1 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->leader->id,
            'participation_type' => 'individual',
            'status' => 'approved',
        ]);
        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->member->id,
            'participation_type' => 'individual',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->orgAdmin)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->post(route('organization.hackathon.participants.create_team', $this->hackathon->id), [
                'name' => 'Squad Montado Org',
                'leader_id' => $this->leader->id,
                'member_registration_ids' => [$reg1->id, $reg2->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $squad = Squad::where('name', 'Squad Montado Org')->first();
        $this->assertNotNull($squad);
        $this->assertTrue($squad->created_by_organization);
        $this->assertEquals($this->leader->id, $squad->leader_id);
        $this->assertEquals(2, $squad->members()->count());

        $group = HackathonGroup::where('origin_squad_id', $squad->id)->first();
        $this->assertNotNull($group);
    }

    public function test_squad_shows_projects_and_hackathon_history_with_placements(): void
    {
        $squad = $this->squadService->createSquad($this->leader, ['name' => 'Squad Campeao']);
        $inv = $this->squadService->inviteMember($squad, $this->leader, $this->member->email);
        $this->squadService->acceptInvitation($inv, $this->member);

        app(RegistrationService::class)->registerSquad($this->hackathon, $squad->fresh(), $this->leader);
        $group = HackathonGroup::where('origin_squad_id', $squad->id)->firstOrFail();

        $project = Project::create([
            'hackathon_id' => $this->hackathon->id,
            'hackathon_group_id' => $group->id,
            'squad_id' => $squad->id,
            'title' => 'Motiro AI Assistant',
            'slug' => 'motiro-ai-assistant',
            'short_description' => 'Assistente de IA para hackathons.',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        Evaluation::create([
            'hackathon_id' => $this->hackathon->id,
            'project_id' => $project->id,
            'user_id' => $this->orgAdmin->id,
            'final_score' => 9.8,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        app(HackathonService::class)->publishResults($this->hackathon, $this->orgAdmin);

        $this->assertDatabaseHas('hackathon_results', [
            'hackathon_id' => $this->hackathon->id,
            'squad_id' => $squad->id,
            'project_id' => $project->id,
            'placement' => 1,
            'is_podium' => true,
        ]);

        // Dashboard do participante exibe projetos e histórico com 1º lugar
        $this->actingAs($this->leader)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.squads.show', $squad->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Participant/Dashboard/Squad/Show')
                ->has('projects', 1)
                ->has('hackathonHistory', 1)
                ->where('hackathonHistory.0.placement', 1)
                ->where('hackathonHistory.0.project.title', 'Motiro AI Assistant')
            );

        // Página pública do Squad também exibe projetos e histórico com colocações
        $this->get(route('squad.show', $squad->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Site/Squad/Show')
                ->where('stats.first_places_count', 1)
                ->where('hackathonHistory.0.placement', 1)
                ->has('projects', 1)
            );
    }
}
