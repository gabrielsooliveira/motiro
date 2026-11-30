<script setup>
import { Head, Link } from "@inertiajs/vue3";
</script>

<template>
    <Head>
        <title>Notícias & Conteúdos · Motirõ</title>
        <meta name="description" content="Acompanhe novidades, editais abertos, insights de inovação e histórias do ecossistema Motirõ." />
    </Head>

    <div class="container py-4 py-lg-5">
        <div class="row align-items-center mb-5 pb-3 border-bottom border-light-subtle">
            <div class="col-12 col-lg-8">
                <div class="eyebrow-tag mb-2">
                    <span class="eyebrow-dot"></span>
                    <span>Central de Conteúdo</span>
                </div>
                <h1 class="fw-bold mb-2 h2 text-dark">Notícias & Desafios</h1>
                <p class="text-secondary mb-0 fs-6">
                    Acompanhe lançamentos de editais, tendências de tecnologia e histórias de soluções desenvolvidas pela rede Motirõ.
                </p>
            </div>
            <div class="col-12 col-lg-4 text-lg-end mt-3 mt-lg-0">
                <Link :href="route('hackathon.index')" class="btn btn-outline-primary rounded-pill fw-semibold px-4 font-tech">
                    Ver Hackathons Abertos
                </Link>
            </div>
        </div>

        <!-- Destaques Editoriais -->
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <article class="card border border-light-subtle rounded-4 p-4 p-lg-5 h-100 bg-white shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-tech">
                            Inovação Aberta
                        </span>
                        <span class="text-muted small font-tech">Novembro, 2026</span>
                    </div>

                    <h2 class="h3 fw-bold text-dark mb-3">
                        Como o modelo Motirõ redefine a relação entre grandes empresas e novos talentos
                    </h2>

                    <p class="text-secondary mb-4 lh-base">
                        A transição de hackathons meramente promocionais para programas estruturados de inovação aberta com acompanhamento de mentores e bancas avaliadoras imparciais tem gerado um índice recorde de absorção de projetos pelo mercado.
                    </p>

                    <div class="mt-auto">
                        <Link :href="route('hackathon.index')" class="btn btn-primary rounded-pill font-tech fw-semibold px-4 shadow-sm">
                            Explorar Oportunidades
                        </Link>
                    </div>
                </article>
            </div>

            <div class="col-12 col-lg-4">
                <div class="d-flex flex-column gap-4 h-100">
                    <article class="card border border-light-subtle rounded-4 p-4 bg-white shadow-sm flex-grow-1">
                        <span class="badge bg-success-subtle text-success border border-success-subtle font-tech mb-2 align-self-start">
                            Guia do Participante
                        </span>
                        <h3 class="h6 fw-bold text-dark mb-2">
                            5 estratégias para montar uma guilda multidisciplinar de sucesso
                        </h3>
                        <p class="text-secondary small mb-0">
                            Dicas práticas de alinhamento de papéis entre desenvolvedores, designers e especialistas de negócio.
                        </p>
                    </article>

                    <article class="card border border-light-subtle rounded-4 p-4 bg-white shadow-sm flex-grow-1">
                        <span class="badge bg-info-subtle text-info border border-info-subtle font-tech mb-2 align-self-start">
                            Para Organizações
                        </span>
                        <h3 class="h6 fw-bold text-dark mb-2">
                            Como redigir desafios reais com critérios objetivos de avaliação
                        </h3>
                        <p class="text-secondary small mb-0">
                            Estruturando briefings claros que atraem soluções de alto nível técnico e relevância de negócio.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </div>
</template>
