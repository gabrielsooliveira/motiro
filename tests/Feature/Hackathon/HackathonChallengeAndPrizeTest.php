<?php

namespace Tests\Feature\Hackathon;

use App\Models\Hackathon;
use App\Models\HackathonChallenge;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use App\Services\ContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HackathonChallengeAndPrizeTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Organization $organization;
    protected Hackathon $hackathon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'name' => 'Org Admin',
            'email' => 'admin@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->adminUser->id,
            'name' => 'Instituto de Inovação',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->adminUser->id],
            ['role' => 'admin', 'is_active' => true]
        );

        $this->hackathon = Hackathon::create([
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon de Mobilidade Urbana',
            'slug' => 'hackathon-de-mobilidade-urbana',
            'modality' => 'online',
            'status' => 'registration',
            'registration_type' => 'individual_or_team',
            'min_team_members' => 2,
            'max_team_members' => 5,
            'total_prize_pool' => 'R$ 40.000',
            'prizes' => [
                ['place' => '1º Lugar', 'amount' => 'R$ 25.000', 'description' => 'Troféu Ouro'],
                ['place' => '2º Lugar', 'amount' => 'R$ 15.000', 'description' => 'Troféu Prata'],
            ],
            'prize_details' => 'Critérios de pagamento e elegibilidade conforme o edital.',
        ]);
    }

    public function test_can_create_challenge_with_problem_objective_and_technologies(): void
    {
        $payload = [
            'title' => 'Mobilidade Urbana Inteligente',
            'problem' => 'A dificuldade de acesso a informações integradas sobre transporte público prejudica o deslocamento de cidadãos.',
            'objective' => 'Desenvolver soluções tecnológicas que facilitem o acesso às informações de transporte.',
            'context' => 'Grandes capitais enfrentam congestionamentos diários e falta de previsibilidade.',
            'expected_results' => 'Aplicativo ou protótipo funcional com rotas multimodais em tempo real.',
            'requirements' => 'Utilizar APIs abertas de dados de trânsito e respeitar padrões de acessibilidade.',
            'technologies' => ['Flutter', 'OpenStreetMap', 'Node.js', 'PostGIS'],
            'order' => 1,
        ];

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->post(route('organization.hackathon.challenges.store', $this->hackathon->id), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('hackathon_challenges', [
            'hackathon_id' => $this->hackathon->id,
            'title' => 'Mobilidade Urbana Inteligente',
            'order' => 1,
        ]);

        $challenge = HackathonChallenge::where('hackathon_id', $this->hackathon->id)->first();
        $this->assertNotNull($challenge);
        $this->assertEquals($payload['problem'], $challenge->problem);
        $this->assertEquals($payload['objective'], $challenge->objective);
        $this->assertEquals($payload['context'], $challenge->context);
        $this->assertEquals($payload['expected_results'], $challenge->expected_results);
        $this->assertEquals($payload['requirements'], $challenge->requirements);
        $this->assertEquals(['Flutter', 'OpenStreetMap', 'Node.js', 'PostGIS'], $challenge->technologies);
    }

    public function test_can_update_challenge_preserving_existing_data(): void
    {
        $challenge = HackathonChallenge::create([
            'hackathon_id' => $this->hackathon->id,
            'title' => 'Desafio Inicial',
            'problem' => 'Problema inicial a ser refinado.',
            'objective' => 'Objetivo inicial.',
            'context' => 'Contexto existente.',
            'expected_results' => 'Resultados esperados iniciais.',
            'requirements' => 'Requisitos iniciais.',
            'technologies' => ['PHP', 'Laravel'],
            'order' => 1,
        ]);

        $updatePayload = [
            'title' => 'Desafio Refinado de Mobilidade',
            'problem' => 'Problema atualizado e detalhado com dados recentes.',
            'objective' => 'Novo objetivo estratégico para a competição.',
            'context' => 'Contexto existente.',
            'expected_results' => 'Resultados esperados atualizados.',
            'requirements' => 'Requisitos iniciais.',
            'technologies' => ['Vue.js', 'Python', 'FastAPI'],
            'order' => 2,
        ];

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->put(route('organization.hackathon.challenges.update', [$this->hackathon->id, $challenge->id]), $updatePayload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $challenge->refresh();
        $this->assertEquals('Desafio Refinado de Mobilidade', $challenge->title);
        $this->assertEquals('Problema atualizado e detalhado com dados recentes.', $challenge->problem);
        $this->assertEquals('Novo objetivo estratégico para a competição.', $challenge->objective);
        $this->assertEquals('Contexto existente.', $challenge->context);
        $this->assertEquals(['Vue.js', 'Python', 'FastAPI'], $challenge->technologies);
        $this->assertEquals(2, $challenge->order);
    }

    public function test_can_delete_challenge(): void
    {
        $challenge = HackathonChallenge::create([
            'hackathon_id' => $this->hackathon->id,
            'title' => 'Desafio para Remoção',
            'problem' => 'Problema temporário.',
            'objective' => 'Objetivo temporário.',
            'order' => 1,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->delete(route('organization.hackathon.challenges.destroy', [$this->hackathon->id, $challenge->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('hackathon_challenges', [
            'id' => $challenge->id,
        ]);
    }

    public function test_prizes_are_managed_at_hackathon_level(): void
    {
        $updatePayload = [
            'total_prize_pool' => 'R$ 100.000 em Prêmios',
            'prizes' => [
                ['place' => '1º Lugar Geral', 'amount' => 'R$ 50.000', 'description' => 'Troféu de Ouro e Aceleração'],
                ['place' => '2º Lugar Geral', 'amount' => 'R$ 30.000', 'description' => 'Troféu de Prata'],
                ['place' => 'Melhor Solução Open-Source', 'amount' => 'R$ 20.000', 'description' => 'Prêmio Especial da Comunidade'],
            ],
            'prize_details' => 'Distribuição mediante apresentação de documentação dos integrantes da equipe.',
        ];

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->put(route('hackathon.manage.update', $this->hackathon->id), $updatePayload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->hackathon->refresh();
        $this->assertEquals('R$ 100.000 em Prêmios', $this->hackathon->total_prize_pool);
        $this->assertCount(3, $this->hackathon->prizes);
        $this->assertEquals('1º Lugar Geral', $this->hackathon->prizes[0]['place']);
        $this->assertEquals('R$ 50.000', $this->hackathon->prizes[0]['amount']);
        $this->assertEquals('Distribuição mediante apresentação de documentação dos integrantes da equipe.', $this->hackathon->prize_details);
    }

    public function test_manage_page_loads_challenges_and_prizes(): void
    {
        HackathonChallenge::create([
            'hackathon_id' => $this->hackathon->id,
            'title' => 'Desafio Conectividade Rural',
            'problem' => 'Falta de acesso à internet de banda larga em comunidades isoladas.',
            'objective' => 'Propor infraestrutura descentralizada de baixo custo.',
            'technologies' => ['LoRaWAN', 'Solar Power'],
            'order' => 1,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->get(route('hackathon.manage.index', $this->hackathon->id));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Organization/Dashboard/Hackathon/Manage')
            ->where('hackathon.id', $this->hackathon->id)
            ->where('hackathon.total_prize_pool', 'R$ 40.000')
            ->has('hackathon.challenges', 1)
            ->where('hackathon.challenges.0.title', 'Desafio Conectividade Rural')
            ->where('hackathon.challenges.0.problem', 'Falta de acesso à internet de banda larga em comunidades isoladas.')
            ->where('hackathon.challenges.0.technologies', ['LoRaWAN', 'Solar Power'])
        );
    }
}
