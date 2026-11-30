<script setup>
import { Head, Link } from "@inertiajs/vue3";
</script>

<template>
    <Head>
        <title>Guildas & Comunidade · Motirõ</title>
        <meta name="description" content="Forme squads multidisciplinares e conecte-se com desenvolvedores, designers e mentores no ecossistema Motirõ." />
    </Head>

    <div class="container py-4 py-lg-5">
        <div class="row align-items-center mb-5 pb-3 border-bottom border-light-subtle">
            <div class="col-12 col-lg-8">
                <div class="eyebrow-tag mb-2">
                    <span class="eyebrow-dot"></span>
                    <span>Comunidade & Squads</span>
                </div>
                <h1 class="fw-bold mb-2 h2 text-dark">Guildas Multidisciplinares</h1>
                <p class="text-secondary mb-0 fs-6">
                    Conecte-se com talentos complementares para formar equipes de alta performance antes mesmo dos hackathons iniciarem.
                </p>
            </div>
            <div class="col-12 col-lg-4 text-lg-end mt-3 mt-lg-0">
                <Link :href="route('participant.register')" class="btn btn-primary rounded-pill fw-semibold px-4 font-tech shadow-sm">
                    Criar Minha Guilda
                </Link>
            </div>
        </div>

        <!-- Card de Apresentação da Funcionalidade de Guildas -->
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="card border border-light-subtle rounded-4 p-4 p-lg-5 shadow-sm bg-white text-center">
                    <div class="icon-bubble icon-bubble--xl bg-primary-subtle text-primary mx-auto mb-4 rounded-circle">
                        <font-awesome-icon :icon="['fas', 'people-group']" class="fs-2" />
                    </div>

                    <h2 class="h4 fw-bold text-dark mb-3">O que são as Guildas Motirõ?</h2>
                    <p class="text-secondary max-w-700 mx-auto mb-4 lh-base">
                        Inspiradas no conceito de colaboração contínua, as Guildas são coletivos de participantes com interesses e competências afins (IA, Frontend, UX/UI, Biohacking, ESG). Ao participar de uma guilda, você tem prioridade em convites para novos desafios e constrói networking duradouro com a comunidade.
                    </p>

                    <div class="row g-4 text-start mb-5 justify-content-center">
                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded-3 border border-light-subtle h-100">
                                <div class="fw-bold text-dark mb-1 font-tech">01. Match Inteligente</div>
                                <p class="text-secondary small mb-0">Encontre squads com base em habilidades técnicas e afinidade com os desafios.</p>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded-3 border border-light-subtle h-100">
                                <div class="fw-bold text-dark mb-1 font-tech">02. Histórico & Reputação</div>
                                <p class="text-secondary small mb-0">Acumule conquistas, certificados e validações técnicas como equipe.</p>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded-3 border border-light-subtle h-100">
                                <div class="fw-bold text-dark mb-1 font-tech">03. Inscrição em 1 Clique</div>
                                <p class="text-secondary small mb-0">Inscreva sua guilda completa em novos hackathons sem burocracia.</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <Link :href="route('hackathon.index')" class="btn btn-outline-dark rounded-pill px-4 font-tech fw-semibold">
                            Explorar Hackathons
                        </Link>
                        <Link :href="route('participant.register')" class="btn btn-primary rounded-pill px-4 font-tech fw-semibold shadow-sm">
                            Participar da Comunidade
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
