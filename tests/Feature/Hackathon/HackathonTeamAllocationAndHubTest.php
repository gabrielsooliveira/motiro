<?php

namespace Tests\Feature\Hackathon;

use App\Models\Guild;
use App\Models\GuildInvitation;
use App\Models\Hackathon;
use App\Models\HackathonGroup;
use App\Models\HackathonRegistration;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use App\Services\ContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HackathonTeamAllocationAndHubTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Organization $organization;
    protected Hackathon $hackathon;
    protected User $participant1;
    protected User $participant2;
    protected User $participant3;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Admin da Organização
        $this->adminUser = User::factory()->create([
            'name' => 'Organizador Chefe',
            'email' => 'organizador@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->adminUser->id,
            'name' => 'Instituição Teste',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->adminUser->id],
            ['role' => 'admin', 'is_active' => true]
        );

        // 2. Hackathon configurado
        $this->hackathon = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Nacional 2026',
            'slug' => 'hackathon-nacional-2026',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual_or_team',
            'team_formation_mode' => 'by_participants',
            'team_leader_required' => true,
            'allow_team_creation' => true,
            'allow_org_team_management' => true,
            'min_team_members' => 2,
            'max_team_members' => 4,
            'auto_approve_registrations' => true,
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDays(10),
        ]);

        // 3. Participantes
        $this->participant1 = $this->createParticipant('Carlos Silva', 'carlos@motiro.test');
        $this->participant2 = $this->createParticipant('Daniela Lima', 'daniela@motiro.test');
        $this->participant3 = $this->createParticipant('Eduardo Rocha', 'eduardo@motiro.test');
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

    protected function actingAsOrgAdmin()
    {
        return $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ]);
    }

    protected function actingAsParticipant(User $user)
    {
        return $this->actingAs($user)
            ->withSession([
                'current_context' => ContextService::CONTEXT_COMPETITOR,
            ]);
    }

    public function test_org_admin_can_assign_unassigned_participant_to_team(): void
    {
        // Cria grupo no hackathon
        $guild = Guild::create([
            'name' => 'Alpha Team',
            'slug' => 'alpha-team',
            'creator_id' => $this->participant1->id,
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);

        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'origin_guild_id' => $guild->id,
            'origin_team_id' => $guild->id,
            'name' => 'Alpha Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);

        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);

        // Participante 2 avulso
        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.assign', $this->hackathon->id), [
                'registration_id' => $reg2->id,
                'team_id' => $group->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reg2->refresh();
        $this->assertEquals($group->id, $reg2->hackathon_group_id);
        $this->assertEquals('team', $reg2->participation_type);
        $this->assertTrue($reg2->is_eligible);
        $this->assertTrue($group->members()->where('users.id', $this->participant2->id)->exists());
    }

    public function test_org_admin_cannot_assign_participant_to_full_team(): void
    {
        // Hackathon com max 2 membros
        $this->hackathon->update(['max_team_members' => 2]);

        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Full Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);
        $group->members()->attach($this->participant2->id, ['id' => (string) Str::uuid(), 'role' => 'member']);

        // Participante 3 tenta ser alocado
        $reg3 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant3->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.assign', $this->hackathon->id), [
                'registration_id' => $reg3->id,
                'team_id' => $group->id,
            ]);

        $response->assertSessionHasErrors(['team_id']);
        $reg3->refresh();
        $this->assertNull($reg3->hackathon_group_id);
    }

    public function test_org_admin_can_transfer_participant_between_teams(): void
    {
        $groupA = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Team A',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $groupA->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);
        $groupA->members()->attach($this->participant2->id, ['id' => (string) Str::uuid(), 'role' => 'member']);

        $groupB = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Team B',
            'leader_id' => $this->participant3->id,
            'status' => 'active',
        ]);
        $groupB->members()->attach($this->participant3->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);

        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'hackathon_group_id' => $groupA->id,
            'participation_type' => 'team',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.transfer', $this->hackathon->id), [
                'registration_id' => $reg2->id,
                'target_team_id' => $groupB->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reg2->refresh();
        $this->assertEquals($groupB->id, $reg2->hackathon_group_id);
        $this->assertFalse($groupA->members()->where('users.id', $this->participant2->id)->exists());
        $this->assertTrue($groupB->members()->where('users.id', $this->participant2->id)->exists());
    }

    public function test_org_admin_can_remove_participant_from_team(): void
    {
        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Delta Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);
        $group->members()->attach($this->participant2->id, ['id' => (string) Str::uuid(), 'role' => 'member']);

        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'hackathon_group_id' => $group->id,
            'participation_type' => 'team',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->delete(route('organization.hackathon.participants.remove_team', [$this->hackathon->id, $reg2->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reg2->refresh();
        $this->assertNull($reg2->hackathon_group_id);
        $this->assertEquals('individual', $reg2->participation_type);
        $this->assertFalse($group->members()->where('users.id', $this->participant2->id)->exists());
    }

    public function test_org_admin_can_create_team_with_participants(): void
    {
        $reg1 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant1->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.create_team', $this->hackathon->id), [
                'name' => 'Squad Inovação',
                'leader_id' => $this->participant1->id,
                'description' => 'Equipe montada pela organização.',
                'member_registration_ids' => [$reg1->id, $reg2->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $group = HackathonGroup::where('hackathon_id', $this->hackathon->id)->where('name', 'Squad Inovação')->first();
        $this->assertNotNull($group);
        $this->assertEquals($this->participant1->id, $group->leader_id);
        $this->assertEquals(2, $group->members()->count());

        $reg1->refresh();
        $reg2->refresh();
        $this->assertEquals($group->id, $reg1->hackathon_group_id);
        $this->assertEquals($group->id, $reg2->hackathon_group_id);
        $this->assertTrue($reg1->is_eligible);
        $this->assertTrue($reg2->is_eligible);
    }

    public function test_org_admin_can_set_team_leader(): void
    {
        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Beta Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);
        $group->members()->attach($this->participant2->id, ['id' => (string) Str::uuid(), 'role' => 'member']);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.set_leader', [$this->hackathon->id, $group->id]), [
                'leader_id' => $this->participant2->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $group->refresh();
        $this->assertEquals($this->participant2->id, $group->leader_id);
    }

    public function test_org_admin_can_auto_assign_participants_to_incomplete_teams_and_create_new_teams(): void
    {
        // Equipe 1 incompleta (tem 1 membro, mínimo é 2)
        $group1 = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'name' => 'Solo Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group1->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);
        HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant1->id,
            'hackathon_group_id' => $group1->id,
            'participation_type' => 'team',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        // Participante 2 e 3 avulsos
        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $reg3 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant3->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsOrgAdmin()
            ->post(route('organization.hackathon.participants.auto_assign', $this->hackathon->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Participante 2 deve ter sido alocado no Solo Team para completar o mínimo
        $reg2->refresh();
        $reg3->refresh();

        $this->assertNotNull($reg2->hackathon_group_id);
        $this->assertNotNull($reg3->hackathon_group_id);
        $this->assertTrue($reg2->is_eligible);
        $this->assertTrue($reg3->is_eligible);
    }

    public function test_participant_can_view_hub(): void
    {
        HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant1->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        $response = $this->actingAsParticipant($this->participant1)
            ->get(route('participant.hackathon.view', $this->hackathon->id));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Participant/Dashboard/Hackathon/Hub')
            ->has('hackathon')
            ->has('registration')
            ->has('availableGroups')
            ->where('isLeader', false)
        );
    }

    public function test_participant_can_request_to_join_team_with_vacancies(): void
    {
        $guild = Guild::create([
            'name' => 'Cyber Squad',
            'slug' => 'cyber-squad',
            'creator_id' => $this->participant1->id,
            'leader_id' => $this->participant1->id,
            'status' => 'active',
            'is_looking_for_members' => true,
        ]);

        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'origin_guild_id' => $guild->id,
            'origin_team_id' => $guild->id,
            'name' => 'Cyber Squad',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);

        // Participante 2 está avulso
        HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsParticipant($this->participant2)
            ->post(route('participant.hackathon.group.request_join', [$this->hackathon->id, $group->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('guild_invitations', [
            'guild_id' => $guild->id,
            'inviter_id' => $this->participant2->id,
            'invitee_id' => $this->participant1->id,
            'type' => 'request',
            'status' => 'pending',
        ]);
    }

    public function test_team_leader_can_accept_join_request(): void
    {
        $guild = Guild::create([
            'name' => 'Robo Team',
            'slug' => 'robo-team',
            'creator_id' => $this->participant1->id,
            'leader_id' => $this->participant1->id,
            'status' => 'active',
            'is_looking_for_members' => true,
        ]);

        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'origin_guild_id' => $guild->id,
            'origin_team_id' => $guild->id,
            'name' => 'Robo Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);
        $group->members()->attach($this->participant1->id, ['id' => (string) Str::uuid(), 'role' => 'leader']);

        $reg2 = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant2->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $invitation = GuildInvitation::create([
            'guild_id' => $guild->id,
            'team_id' => $guild->id,
            'inviter_id' => $this->participant2->id,
            'invitee_id' => $this->participant1->id,
            'email' => $this->participant2->email,
            'type' => 'request',
            'status' => 'pending',
            'token' => Str::random(40),
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->actingAsParticipant($this->participant1)
            ->post(route('participant.hackathon.group.request_accept', [$this->hackathon->id, $invitation->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitation->refresh();
        $this->assertEquals('accepted', $invitation->status);

        $reg2->refresh();
        $this->assertEquals($group->id, $reg2->hackathon_group_id);
        $this->assertTrue($reg2->is_eligible);
        $this->assertTrue($group->members()->where('users.id', $this->participant2->id)->exists());
    }

    public function test_team_leader_can_decline_join_request(): void
    {
        $guild = Guild::create([
            'name' => 'Titan Team',
            'slug' => 'titan-team',
            'creator_id' => $this->participant1->id,
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);

        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathon->id,
            'origin_guild_id' => $guild->id,
            'origin_team_id' => $guild->id,
            'name' => 'Titan Team',
            'leader_id' => $this->participant1->id,
            'status' => 'active',
        ]);

        $invitation = GuildInvitation::create([
            'guild_id' => $guild->id,
            'team_id' => $guild->id,
            'inviter_id' => $this->participant2->id,
            'invitee_id' => $this->participant1->id,
            'email' => $this->participant2->email,
            'type' => 'request',
            'status' => 'pending',
            'token' => Str::random(40),
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->actingAsParticipant($this->participant1)
            ->post(route('participant.hackathon.group.request_decline', [$this->hackathon->id, $invitation->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitation->refresh();
        $this->assertEquals('declined', $invitation->status);
    }

    public function test_participant_can_create_team_within_hackathon(): void
    {
        $reg = HackathonRegistration::create([
            'hackathon_id' => $this->hackathon->id,
            'user_id' => $this->participant1->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => false,
        ]);

        $response = $this->actingAsParticipant($this->participant1)
            ->post(route('participant.hackathon.group.create', $this->hackathon->id), [
                'name' => 'Meus Hackers',
                'description' => 'Focados em soluções de IA.',
                'technologies' => ['Vue', 'Laravel', 'Python'],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $group = HackathonGroup::where('hackathon_id', $this->hackathon->id)->where('name', 'Meus Hackers')->first();
        $this->assertNotNull($group);
        $this->assertEquals($this->participant1->id, $group->leader_id);

        $reg->refresh();
        $this->assertEquals($group->id, $reg->hackathon_group_id);
        $this->assertEquals('team', $reg->participation_type);
    }
}
