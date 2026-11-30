<script setup>
import { Link } from "@inertiajs/vue3";
</script>

<template>
    <div class="hero-ecosystem-matrix">
        <!-- Malha de Fundo com Conexões em Rede -->
        <div class="matrix-backdrop-grid" aria-hidden="true"></div>

        <!-- Nó Flutuante Superior: Guilda Formada -->
        <div class="matrix-floating-node matrix-floating-node--top-left">
            <span class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle p-2">
                <font-awesome-icon :icon="['fas', 'people-group']" class="small" />
            </span>
            <div>
                <div class="fw-bold fs-8 text-dark mb-0">Equipe Nexus BioTech</div>
                <div class="text-muted fs-8 font-tech">4/4 Integrantes · Pronta</div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill font-tech">
                100% Match
            </span>
        </div>

        <!-- Card Central de Desafio em Destaque -->
        <div class="matrix-main-card">
            <!-- Cabeçalho do Card: Organização & Status -->
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-light-subtle">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-2 px-2 py-1 fs-7 font-tech fw-bold">
                        HUB
                    </span>
                    <div>
                        <div class="fw-bold fs-8 text-dark lh-sm">Inovação & Cidades do Futuro</div>
                        <div class="text-muted fs-8">Organizado por EcoTech Alliance</div>
                    </div>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fs-8 font-tech">
                    Inscrições Abertas
                </span>
            </div>

            <!-- Título do Desafio & Descrição Curta -->
            <h4 class="h5 fw-bold text-dark mb-2">
                Inteligência Artificial para Mobilidade Urbana e Sustentabilidade
            </h4>
            <p class="text-secondary small mb-3">
                Desenvolva soluções algorítmicas e plataformas interativas para reduzir emissões de carbono no tráfego metropolitano.
            </p>

            <!-- Tags de Habilidades Multidisciplinares -->
            <div class="d-flex flex-wrap gap-1 mb-3">
                <span class="badge bg-light text-secondary border border-light-subtle rounded-pill font-tech fs-8">
                    #Python
                </span>
                <span class="badge bg-light text-secondary border border-light-subtle rounded-pill font-tech fs-8">
                    #MachineLearning
                </span>
                <span class="badge bg-light text-secondary border border-light-subtle rounded-pill font-tech fs-8">
                    #UI/UX Design
                </span>
                <span class="badge bg-light text-secondary border border-light-subtle rounded-pill font-tech fs-8">
                    #SmartCities
                </span>
            </div>

            <!-- Equipe Multidisciplinar & Prazo -->
            <div class="bg-light p-3 rounded-3 mb-3 border border-light-subtle">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted fs-8 fw-semibold">Prazo de Submissão</span>
                    <span class="text-primary font-tech fw-bold fs-8">14 dias restantes</span>
                </div>
                <div class="progress hero-progress">
                    <div class="progress-bar bg-primary hero-progress-bar" role="progressbar" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <!-- Rodapé do Card: Premiação e Ação -->
            <div class="d-flex align-items-center justify-content-between pt-1">
                <div>
                    <div class="text-muted fs-8 text-uppercase tracking-wider fw-semibold">Premiação Total</div>
                    <div class="fw-bold text-dark font-tech fs-6">R$ 50.000,00</div>
                </div>

                <Link
                    :href="route('hackathon.index')"
                    class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3 py-1 font-tech"
                >
                    Ver Detalhes
                    <font-awesome-icon :icon="['fas', 'arrow-right']" class="ms-1 small" />
                </Link>
            </div>
        </div>

        <!-- Nó Flutuante Inferior Direito: Avaliação Imparcial -->
        <div class="matrix-floating-node matrix-floating-node--bottom-right">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle p-2">
                <font-awesome-icon :icon="['fas', 'gavel']" class="small" />
            </span>
            <div>
                <div class="fw-bold fs-8 text-dark mb-0">Banca Especialista</div>
                <div class="text-muted fs-8">Critérios Ponderados & Feedback</div>
            </div>
        </div>

        <!-- Nó Flutuante Inferior Esquerdo: Conexões Vivas -->
        <div class="matrix-floating-node matrix-floating-node--bottom-left">
            <span class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis rounded-circle p-2">
                <font-awesome-icon :icon="['fas', 'trophy']" class="small" />
            </span>
            <div>
                <div class="fw-bold fs-8 text-dark mb-0">Reconhecimento Oficial</div>
                <div class="text-muted fs-8 font-tech">Certificados com Hash Auditável</div>
            </div>
        </div>
    </div>
</template>
