<?php

namespace Tests\Feature\Hackathon;

use App\Models\Hackathon;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use App\Services\ContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HackathonVisibilityAndListingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $adminUser;
    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Participante Silva',
            'email' => 'participante@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        \Illuminate\Support\Facades\DB::table('user_participant')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->adminUser = User::factory()->create([
            'name' => 'Org Admin',
            'email' => 'admin@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->adminUser->id,
            'name' => 'Hub de Inovação',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->adminUser->id],
            ['role' => 'admin', 'is_active' => true]
        );
    }

    public function test_target_hackathon_record_attributes_are_found_and_displayed(): void
    {
        $hackathon = Hackathon::create([
            'id' => '01a213a4-c95d-7306-b001-1f1893aabd8c',
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Nacional',
            'slug' => 'hackathon-nacional',
            'description' => 'Desafio nacional de desenvolvimento de soluções.',
            'category' => 'Inovação e Tecnologia',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual_or_team',
            'team_formation_mode' => 'by_participants',
            'min_team_members' => 2,
            'max_team_members' => 5,
            'total_prize_pool' => 'R$ 50.000',
            'prizes' => [
                ['place' => '1º Lugar', 'amount' => 'R$ 30.000', 'description' => 'Troféu + Aceleração'],
                ['place' => '2º Lugar', 'amount' => 'R$ 15.000', 'description' => 'Certificado + Mentorias'],
                ['place' => '3º Lugar', 'amount' => 'R$ 5.000', 'description' => 'Certificado'],
            ],
            'prize_details' => 'Pagamento efetuado em até 30 dias após a divulgação dos resultados.',
            'start_date' => now()->addDays(2),
            'end_date' => now()->addDays(10),
            'registration_start_date' => now()->subDays(2),
            'registration_end_date' => now()->addDays(2),
        ]);

        // 1. Deve ser retornado no endpoint público de listagem
        $response = $this->get(route('hackathon.index'));
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Site/Hackathon/Index')
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.id', $hackathon->id)
            ->where('hackathons.data.0.title', 'Hackathon Nacional')
            ->where('hackathons.data.0.total_prize_pool', 'R$ 50.000')
        );

        // 2. Deve ser exibido na página pública de detalhes com os dados de premiação e desafios
        $responseShow = $this->get(route('hackathon.show', $hackathon->slug));
        $responseShow->assertStatus(200);
        $responseShow->assertInertia(fn (Assert $page) => $page
            ->component('Site/Hackathon/Show')
            ->where('hackathon.id', $hackathon->id)
            ->where('hackathon.title', 'Hackathon Nacional')
            ->where('hackathon.total_prize_pool', 'R$ 50.000')
            ->where('hackathon.prize_details', 'Pagamento efetuado em até 30 dias após a divulgação dos resultados.')
            ->has('hackathon.prizes', 3)
        );

        // 3. Deve ser listado no catálogo de exploração do participante
        $responseParticipant = $this->actingAs($this->user)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.hackathon.index'));
        $responseParticipant->assertStatus(200);
        $responseParticipant->assertInertia(fn (Assert $page) => $page
            ->component('Participant/Dashboard/Hackathons')
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.id', $hackathon->id)
        );
    }

    public function test_draft_hackathons_do_not_appear_in_public_or_participant_listings(): void
    {
        Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Rascunho Confidencial',
            'slug' => 'hackathon-rascunho-confidencial',
            'modality' => 'online',
            'status' => 'draft',
            'min_team_members' => 1,
            'max_team_members' => 4,
        ]);

        Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Público Ativo',
            'slug' => 'hackathon-publico-ativo',
            'modality' => 'online',
            'status' => 'registration',
            'min_team_members' => 1,
            'max_team_members' => 4,
        ]);

        // Na listagem pública, apenas o publicado deve aparecer
        $publicRes = $this->get(route('hackathon.index'));
        $publicRes->assertInertia(fn (Assert $page) => $page
            ->component('Site/Hackathon/Index')
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.title', 'Hackathon Público Ativo')
        );

        // Na exploração do participante, apenas o publicado deve aparecer
        $partRes = $this->actingAs($this->user)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.hackathon.index'));
        $partRes->assertInertia(fn (Assert $page) => $page
            ->component('Participant/Dashboard/Hackathons')
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.title', 'Hackathon Público Ativo')
        );
    }

    public function test_status_filters_correctly_categorize_hackathons(): void
    {
        // 1. registration -> open
        Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Inscrições',
            'slug' => 'hack-inscricoes',
            'modality' => 'online',
            'status' => 'registration',
            'min_team_members' => 1,
            'max_team_members' => 4,
        ]);

        // 2. submission -> in_progress
        Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Em Andamento',
            'slug' => 'hack-em-andamento',
            'modality' => 'online',
            'status' => 'submission',
            'min_team_members' => 1,
            'max_team_members' => 4,
        ]);

        // 3. finished -> finished
        Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Encerrado',
            'slug' => 'hack-encerrado',
            'modality' => 'online',
            'status' => 'finished',
            'min_team_members' => 1,
            'max_team_members' => 4,
        ]);

        // Testar filtro 'open' no participante
        $openRes = $this->actingAs($this->user)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.hackathon.index', ['status' => 'open']));
        $openRes->assertInertia(fn (Assert $page) => $page
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.title', 'Hackathon Inscrições')
        );

        // Testar filtro 'in_progress' no participante
        $progRes = $this->actingAs($this->user)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.hackathon.index', ['status' => 'in_progress']));
        $progRes->assertInertia(fn (Assert $page) => $page
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.title', 'Hackathon Em Andamento')
        );

        // Testar filtro 'finished' no participante
        $finRes = $this->actingAs($this->user)
            ->withSession(['current_context' => ContextService::CONTEXT_COMPETITOR])
            ->get(route('participant.hackathon.index', ['status' => 'finished']));
        $finRes->assertInertia(fn (Assert $page) => $page
            ->has('hackathons.data', 1)
            ->where('hackathons.data.0.title', 'Hackathon Encerrado')
        );
    }
}
