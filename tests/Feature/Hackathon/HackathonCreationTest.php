<?php

namespace Tests\Feature\Hackathon;

use App\Models\EvaluationCriterion;
use App\Models\Hackathon;
use App\Models\HackathonMember;
use App\Models\HackathonStage;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use App\Services\ContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HackathonCreationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Organizador',
            'email' => 'organizador@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->organization = Organization::factory()->create([
            'owner_id' => $this->adminUser->id,
            'name' => 'Instituto Tecnológico Motirõ',
            'is_active' => true,
        ]);

        OrganizationUser::firstOrCreate(
            ['organization_id' => $this->organization->id, 'user_id' => $this->adminUser->id],
            ['role' => 'admin', 'is_active' => true]
        );
    }

    public function test_unauthenticated_user_cannot_access_create_hackathon_page(): void
    {
        $response = $this->get(route('hackathon.manage.create'));
        $response->assertRedirect();
    }

    public function test_authorized_organization_admin_can_access_create_page(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->get(route('hackathon.manage.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Organization/Dashboard/Hackathon/Create')
            ->has('organizations')
            ->has('activeOrganization')
        );
    }

    public function test_authorized_user_can_create_hackathon_with_stages_and_criteria(): void
    {
        $payload = [
            'organization_id' => $this->organization->id,
            'title' => 'Hackathon Nacional de Inovação 2026',
            'description' => 'Desafio voltado para o desenvolvimento de soluções com IA generativa e sustentabilidade.',
            'category' => 'Inteligência Artificial',
            'modality' => 'online',
            'status' => 'registration',
            'start_date' => now()->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(15)->format('Y-m-d\TH:i'),
            'registration_start_date' => now()->format('Y-m-d\TH:i'),
            'registration_end_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'registration_type' => 'individual_or_team',
            'team_formation_mode' => 'by_participants',
            'team_leader_required' => true,
            'allow_team_creation' => true,
            'allow_team_invites' => true,
            'allow_team_requests' => true,
            'allow_org_team_management' => true,
            'team_formation_deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'min_team_members' => 2,
            'max_team_members' => 5,
            'max_teams' => 40,
            'max_participants' => 200,
            'rules' => 'Regras de conduta e diretrizes gerais do evento.',
            'total_prize_pool' => 'R$ 60.000',
            'prizes' => [
                ['place' => '1º Lugar', 'amount' => 'R$ 40.000', 'description' => 'Aceleração'],
                ['place' => '2º Lugar', 'amount' => 'R$ 20.000', 'description' => 'Mentorias'],
            ],
            'prize_details' => 'Critérios de pagamento e elegibilidade conforme o edital.',
            'challenges' => [
                [
                    'title' => 'IA para Cidades Sustentáveis',
                    'problem' => 'Desperdício de energia em prédios públicos.',
                    'objective' => 'Criar sistema inteligente de monitoramento.',
                    'context' => 'Alto custo energético nas capitais.',
                    'expected_results' => 'Dashboard e modelo preditivo.',
                    'requirements' => 'Código aberto e documentado.',
                    'technologies' => ['Python', 'IoT', 'Vue.js'],
                    'order' => 1,
                ],
            ],
            'external_website' => 'https://hackathon.motiro.test',
            'contact_email' => 'contato@motiro.test',
            'contact_phone' => '(11) 98888-7777',
            'stages' => [
                [
                    'name' => 'Inscrições e Formação de Equipes',
                    'description' => 'Período aberto para inscrição e alocação.',
                    'start_date' => now()->format('Y-m-d\TH:i'),
                    'end_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
                    'order' => 1,
                    'allowed_actions' => ['team_register'],
                ],
                [
                    'name' => 'Desenvolvimento e Mentorias',
                    'description' => 'Desenvolvimento e checkpoints técnicos.',
                    'start_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
                    'end_date' => now()->addDays(12)->format('Y-m-d\TH:i'),
                    'order' => 2,
                    'allowed_actions' => [],
                ],
                [
                    'name' => 'Submissão de Projetos & Avaliação',
                    'description' => 'Envio do pitch e julgamento da banca.',
                    'start_date' => now()->addDays(12)->format('Y-m-d\TH:i'),
                    'end_date' => now()->addDays(15)->format('Y-m-d\TH:i'),
                    'order' => 3,
                    'allowed_actions' => ['project_submit', 'judging'],
                ],
            ],
            'criteria' => [
                [
                    'name' => 'Inovação e Originalidade',
                    'description' => 'Grau de inovação frente a soluções existentes.',
                    'weight' => 40,
                    'min_score' => 0,
                    'max_score' => 10,
                    'order' => 1,
                ],
                [
                    'name' => 'Qualidade Técnica e Arquitetura',
                    'description' => 'Funcionamento do código e robustez.',
                    'weight' => 35,
                    'min_score' => 0,
                    'max_score' => 10,
                    'order' => 2,
                ],
                [
                    'name' => 'Apresentação e Pitch',
                    'description' => 'Clareza na defesa da proposta de valor.',
                    'weight' => 25,
                    'min_score' => 0,
                    'max_score' => 10,
                    'order' => 3,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->post(route('hackathon.manage.store'), $payload);

        $response->assertSessionHasNoErrors();

        $hackathon = Hackathon::where('organization_id', $this->organization->id)->first();
        $this->assertNotNull($hackathon);
        $this->assertEquals('Hackathon Nacional de Inovação 2026', $hackathon->title);
        $this->assertEquals('hackathon-nacional-de-inovacao-2026', $hackathon->slug);
        $this->assertEquals('registration', $hackathon->status);
        $this->assertEquals(2, $hackathon->min_team_members);
        $this->assertEquals(5, $hackathon->max_team_members);

        // Creator should be member admin
        $member = HackathonMember::where('hackathon_id', $hackathon->id)
            ->where('user_id', $this->adminUser->id)
            ->first();
        $this->assertNotNull($member);
        $this->assertEquals('admin', $member->role);

        // Prizes check
        $this->assertEquals('R$ 60.000', $hackathon->total_prize_pool);
        $this->assertCount(2, $hackathon->prizes);
        $this->assertEquals('Critérios de pagamento e elegibilidade conforme o edital.', $hackathon->prize_details);

        // Challenges check
        $this->assertEquals(1, $hackathon->challenges()->count());
        $challenge = $hackathon->challenges()->first();
        $this->assertEquals('IA para Cidades Sustentáveis', $challenge->title);
        $this->assertEquals('Desperdício de energia em prédios públicos.', $challenge->problem);
        $this->assertEquals('Criar sistema inteligente de monitoramento.', $challenge->objective);
        $this->assertEquals(['Python', 'IoT', 'Vue.js'], $challenge->technologies);

        // Stages check
        $this->assertEquals(3, $hackathon->stages()->count());
        $firstStage = $hackathon->stages()->where('order', 1)->first();
        $this->assertEquals('Inscrições e Formação de Equipes', $firstStage->name);

        // Criteria check
        $this->assertEquals(3, $hackathon->evaluationCriteria()->count());
        $firstCriterion = $hackathon->evaluationCriteria()->where('order', 1)->first();
        $this->assertEquals('Inovação e Originalidade', $firstCriterion->name);
        $this->assertEquals(0.40, (float)$firstCriterion->weight);

        // Redirected to manage page
        $response->assertRedirect(route('hackathon.manage.index', $hackathon->id));
    }

    public function test_validation_errors_when_required_fields_are_missing(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $this->organization->id,
            ])
            ->post(route('hackathon.manage.store'), [
                'organization_id' => $this->organization->id,
                'title' => '',
                'modality' => 'invalid_modality',
            ]);

        $response->assertSessionHasErrors(['title', 'modality', 'min_team_members', 'max_team_members']);
    }

    public function test_user_without_permission_cannot_create_hackathon_in_organization(): void
    {
        $collaborator = User::factory()->create([
            'email' => 'colaborador@motiro.test',
            'password' => Hash::make('secret123'),
        ]);

        $unauthorizedOrg = Organization::factory()->create([
            'name' => 'Outra Organização',
            'is_active' => true,
        ]);

        $response = $this->actingAs($collaborator)
            ->withSession([
                'current_context' => ContextService::CONTEXT_ORGANIZATION,
                'active_organization_id' => $unauthorizedOrg->id,
            ])
            ->post(route('hackathon.manage.store'), [
                'organization_id' => $unauthorizedOrg->id,
                'title' => 'Tentativa Não Autorizada',
                'modality' => 'online',
                'min_team_members' => 1,
                'max_team_members' => 5,
            ]);

        $response->assertStatus(403);
    }
}
