<?php

namespace Tests\Feature\Hackathon;

use App\Models\Guild;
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

class HackathonParticipantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $participant;
    protected User $participant2;
    protected User $adminUser;
    protected Organization $organization;
    protected Hackathon $hackathonFlexible;
    protected Hackathon $hackathonTeamOnly;
    protected Hackathon $hackathonIndividualOnly;
    protected Guild $guild;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Participante 1
        $this->participant = User::factory()->create([
            'name' => 'Ana Silva',
            'email' => 'ana@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        DB::table('user_participant')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $this->participant->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Participante 2 (colega de equipe)
        $this->participant2 = User::factory()->create([
            'name' => 'Bruno Costa',
            'email' => 'bruno@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        DB::table('user_participant')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $this->participant2->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Admin da Organização
        $this->adminUser = User::factory()->create([
            'name' => 'Organizador Chefe',
            'email' => 'organizador@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->adminUser->id,
            'name' => 'Instituto Inova',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->adminUser->id],
            ['role' => 'admin', 'is_active' => true]
        );

        // 4. Hackathon Flexível (individual ou equipe)
        $this->hackathonFlexible = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Inovação Aberta',
            'slug' => 'hackathon-inovacao-aberta',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual_or_team',
            'team_formation_mode' => 'by_participants',
            'team_leader_required' => true,
            'allow_team_creation' => true,
            'min_team_members' => 2,
            'max_team_members' => 4,
            'auto_approve_registrations' => false,
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDays(10),
        ]);

        // 5. Hackathon Exclusivo por Equipe
        $this->hackathonTeamOnly = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Competição em Squads',
            'slug' => 'hackathon-competicao-em-squads',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'team_only',
            'team_formation_mode' => 'by_participants',
            'team_leader_required' => true,
            'allow_team_creation' => true,
            'min_team_members' => 2,
            'max_team_members' => 4,
            'auto_approve_registrations' => true,
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDays(10),
        ]);

        // 6. Hackathon Exclusivo Individual
        $this->hackathonIndividualOnly = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Solo Devs',
            'slug' => 'hackathon-solo-devs',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual',
            'auto_approve_registrations' => true,
            'registration_start_date' => now()->subDay(),
            'registration_end_date' => now()->addDays(10),
        ]);

        // 7. Guild com 2 membros (Ana é líder, Bruno é membro)
        $this->guild = Guild::create([
            'name' => 'Equipe Alpha Inova',
            'slug' => 'equipe-alpha-inova',
            'creator_id' => $this->participant->id,
            'leader_id' => $this->participant->id,
            'technologies' => ['Vue.js', 'Laravel', 'Docker'],
        ]);

        $this->guild->members()->attach([
            $this->participant->id => ['id' => (string) Str::uuid(), 'role' => 'leader', 'joined_at' => now()],
            $this->participant2->id => ['id' => (string) Str::uuid(), 'role' => 'member', 'joined_at' => now()],
        ]);
    }

    public function test_participant_can_register_individually_when_allowed(): void
    {
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonFlexible->id,
                'participation_type' => 'individual',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('hackathon_registrations', [
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'participation_type' => 'individual',
            'status' => 'pending',
            'is_eligible' => true,
        ]);
    }

    public function test_participant_cannot_register_twice_in_same_hackathon(): void
    {
        // 1ª inscrição
        $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonFlexible->id,
                'participation_type' => 'individual',
            ]);

        // 2ª tentativa de inscrição
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonFlexible->id,
                'participation_type' => 'individual',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['registration']);
    }

    public function test_participant_can_register_team_when_hackathon_allows(): void
    {
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonFlexible->id,
                'participation_type' => 'team',
                'team_id' => $this->guild->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Criação do grupo de participação no evento
        $this->assertDatabaseHas('hackathon_groups', [
            'hackathon_id' => $this->hackathonFlexible->id,
            'origin_guild_id' => $this->guild->id,
            'name' => 'Equipe Alpha Inova',
            'leader_id' => $this->participant->id,
        ]);

        $group = HackathonGroup::where('hackathon_id', $this->hackathonFlexible->id)
            ->where('origin_guild_id', $this->guild->id)
            ->first();

        // Inscrição do líder
        $this->assertDatabaseHas('hackathon_registrations', [
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'guild_id' => $this->guild->id,
            'hackathon_group_id' => $group->id,
            'participation_type' => 'team',
            'status' => 'pending',
            'is_eligible' => true,
        ]);

        // Inscrição automática do membro da equipe
        $this->assertDatabaseHas('hackathon_registrations', [
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant2->id,
            'guild_id' => $this->guild->id,
            'hackathon_group_id' => $group->id,
            'participation_type' => 'team',
            'status' => 'pending',
            'is_eligible' => true,
        ]);
    }

    public function test_team_registration_is_rejected_if_hackathon_is_individual_only(): void
    {
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonIndividualOnly->id,
                'participation_type' => 'team',
                'team_id' => $this->guild->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['registration']);

        $this->assertDatabaseMissing('hackathon_registrations', [
            'hackathon_id' => $this->hackathonIndividualOnly->id,
            'guild_id' => $this->guild->id,
        ]);
    }

    public function test_team_registration_fails_if_team_has_fewer_than_min_members(): void
    {
        // Guild com apenas 1 integrante (Ana)
        $singleMemberGuild = Guild::create([
            'name' => 'Guild Solitária',
            'slug' => 'guild-solitaria',
            'creator_id' => $this->participant->id,
            'leader_id' => $this->participant->id,
        ]);
        $singleMemberGuild->members()->attach([
            $this->participant->id => ['id' => (string) Str::uuid(), 'role' => 'leader', 'joined_at' => now()],
        ]);

        // Hackathon exige no mínimo 2 membros
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->post(route('registration.store'), [
                'hackathon_id' => $this->hackathonTeamOnly->id,
                'participation_type' => 'team',
                'team_id' => $singleMemberGuild->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['registration']);
    }

    public function test_participant_can_cancel_individual_registration(): void
    {
        $reg = HackathonRegistration::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'participation_type' => 'individual',
            'status' => 'pending',
            'is_eligible' => true,
        ]);

        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->delete(route('registration.cancel', $reg->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reg->refresh();
        $this->assertEquals('cancelled', $reg->status);
    }

    public function test_leader_cancelling_team_registration_cancels_all_members_in_hackathon(): void
    {
        $group = HackathonGroup::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'origin_guild_id' => $this->guild->id,
            'name' => $this->guild->name,
            'slug' => $this->guild->slug,
            'leader_id' => $this->participant->id,
        ]);

        $regLeader = HackathonRegistration::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'guild_id' => $this->guild->id,
            'hackathon_group_id' => $group->id,
            'participation_type' => 'team',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        $regMember = HackathonRegistration::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant2->id,
            'guild_id' => $this->guild->id,
            'hackathon_group_id' => $group->id,
            'participation_type' => 'team',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        // Líder (Ana) cancela a inscrição da equipe
        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->delete(route('registration.cancel', $regLeader->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $regLeader->refresh();
        $regMember->refresh();

        $this->assertEquals('cancelled', $regLeader->status);
        $this->assertEquals('cancelled', $regMember->status);
    }

    public function test_organization_admin_can_update_registration_status(): void
    {
        $reg = HackathonRegistration::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'participation_type' => 'individual',
            'status' => 'pending',
            'is_eligible' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->patch(route('registration.status.update', $reg->id), [
                'status' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reg->refresh();
        $this->assertEquals('approved', $reg->status);
        $this->assertEquals($this->adminUser->id, $reg->approved_by);
    }

    public function test_participant_can_view_my_hackathons_page(): void
    {
        HackathonRegistration::create([
            'hackathon_id' => $this->hackathonFlexible->id,
            'user_id' => $this->participant->id,
            'participation_type' => 'individual',
            'status' => 'approved',
            'is_eligible' => true,
        ]);

        $response = $this->actingAs($this->participant)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.my_hackathons'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Participant/Dashboard/MyHackathons')
            ->has('registrations', 1)
            ->where('registrations.0.hackathon_id', $this->hackathonFlexible->id)
            ->where('registrations.0.status', 'approved')
        );
    }
}
