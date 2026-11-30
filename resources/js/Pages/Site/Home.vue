<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AnimateText from "@/js/Components/AnimateText.vue";
import HeroImages from "@/js/Components/Hero/HeroImages.vue";

const animatedWords = ["pessoas", "pensamentos", "projetos"];

const pillars = [
    {
        icon: ["fas", "user-astronaut"],
        tag: "COMPETIDORES",
        accentClass: "text-primary",
        cardAccent: "var(--color-primary)",
        iconBg: "rgba(79, 70, 229, 0.08)",
        title: "Competidores",
        description: "Estudantes e profissionais que buscam resolver problemas reais e aprender na prática.",
    },
    {
        icon: ["fas", "users"],
        tag: "EQUIPES MULTIDISCIPLINARES",
        accentClass: "text-success",
        cardAccent: "var(--color-accent-emerald, #10b981)",
        iconBg: "rgba(16, 185, 129, 0.08)",
        title: "Equipes Multidisciplinares",
        description: "Formação colaborativa de times com diferentes habilidades para potencializar a execução dos projetos.",
    },
    {
        icon: ["fas", "building"],
        tag: "ORGANIZAÇÕES",
        accentClass: "text-info",
        cardAccent: "var(--color-info, #0284c7)",
        iconBg: "rgba(2, 132, 199, 0.08)",
        title: "Organizações",
        description: "Empresas, universidades, órgãos públicos e startups que lançam desafios e descobrem grandes talentos.",
    },
    {
        icon: ["fas", "gavel"],
        tag: "AVALIAÇÃO",
        accentClass: "text-warning",
        cardAccent: "var(--color-accent-amber, #f59e0b)",
        iconBg: "rgba(245, 158, 11, 0.08)",
        title: "Juízes Especialistas",
        description: "Bancas avaliadoras com critérios ponderados, feedback construtivo e imparcialidade garantida.",
    },
    {
        icon: ["fas", "lightbulb"],
        tag: "IMPACTO",
        accentClass: "text-danger",
        cardAccent: "var(--color-danger, #ef4444)",
        iconBg: "rgba(239, 68, 68, 0.08)",
        title: "Projetos de Impacto",
        description: "Soluções tecnológicas concretas entregues com pitch, demonstração e repositórios auditáveis.",
    },
];

const steps = [
    {
        number: "01",
        title: "Encontre um Hackathon",
        description: "Navegue pela lista de eventos disponíveis, filtre por categoria ou modalidade (online, presencial ou híbrido) e consulte o regulamento.",
    },
    {
        number: "02",
        title: "Monte sua Equipe",
        description: "Crie seu time ou aceite convites de outros participantes, definindo papéis e alinhando tecnologias.",
    },
    {
        number: "03",
        title: "Inscreva-se no Evento",
        description: "Inscreva sua equipe com poucos cliques e acompanhe o status de aprovação em tempo real.",
    },
    {
        number: "04",
        title: "Desenvolva sua Solução",
        description: "Siga o cronograma de etapas personalizadas, colabore com seu time e acompanhe os prazos limite.",
    },
    {
        number: "05",
        title: "Apresente seu Projeto",
        description: "Envie sua solução com vídeo pitch, repositório de código, link de demonstração e documentação.",
    },
    {
        number: "06",
        title: "Avaliação Ponderada",
        description: "Juízes designados avaliam seu projeto conforme critérios como inovação, impacto, UX e execução técnica.",
    },
    {
        number: "07",
        title: "Resultados & Reconhecimento",
        description: "Confira o ranking oficial calculado automaticamente, receba premiações e certificados validados.",
    },
];
</script>

<template>
    <Head>
        <title>Home</title>
    </Head>

    <!-- ==================================================================== -->
    <!-- 1. HERO SECTION                                                      -->
    <!-- ==================================================================== -->
    <section class="landing-hero bg-white border-bottom border-light-subtle">
        <div class="container">
            <div class="row align-items-center gy-5 gy-lg-0 gx-lg-5">
                <div class="col-12 col-lg-6 hero-text-col">
                    <!-- Definição Ancestral de Motirõ -->
                    <div class="mb-3 mb-md-4">
                        <span class="seal-pulse" aria-hidden="true"></span>
                        <div class="seal-text">
                            “Motirõ é a reunião de pessoas colhendo ou construindo algo juntos, uns ajudando os outros.”
                            <cite class="d-block mt-1">— Dicionário Tupi-Guarani</cite>
                        </div>
                    </div>

                    <!-- Frase Principal de Impacto -->
                    <h1 class="hero-title fw-bold title-page mb-3 mb-md-4 text-dark text-balance">
                        A plataforma que conecta <br>
                        <AnimateText :words="animatedWords" :color="'thirdary'" />
                        para transformar ideias em soluções reais.
                    </h1>

                    <p class="hero-description text-secondary mb-4 mb-lg-5">
                        No Motirõ, você encontra tudo para vivenciar a melhor experiência em Hackathons:
                        desde a formação de equipes até a avaliação transparente e publicação oficial de resultados.
                    </p>

                    <!-- Ações Principais -->
                    <div class="hero-actions d-flex flex-column flex-sm-row gap-3 mb-4 mb-lg-5">
                        <Link
                            :href="route('participant.register')"
                            class="btn btn-primary btn-lg fw-bold rounded-pill shadow-sm d-inline-flex align-items-center justify-content-center gap-2 hero-btn"
                        >
                            <font-awesome-icon :icon="['fas', 'user-astronaut']" class="small" />
                            <span>Participar de Hackathons</span>
                        </Link>

                        <Link
                            :href="route('organization.register')"
                            class="btn btn-outline-dark btn-lg fw-bold rounded-pill d-inline-flex align-items-center justify-content-center gap-2 hero-btn"
                        >
                            <font-awesome-icon :icon="['fas', 'building']" class="small" />
                            <span>Gerenciar Hackathons</span>
                        </Link>
                    </div>

                    <!-- Trust Signals -->
                    <div class="hero-trust d-flex flex-wrap align-items-center gap-3 gap-md-4 text-secondary pt-3 border-top border-light-subtle">
                        <div class="d-flex align-items-center gap-2">
                            <font-awesome-icon :icon="['fas', 'check']" class="text-success" />
                            <span>100% Gratuito para participantes</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <font-awesome-icon :icon="['fas', 'check']" class="text-success" />
                            <span>Multi-Hackathon & Seguro</span>
                        </div>
                    </div>
                </div>

                <!-- Matriz do Ecossistema em Tempo Real -->
                <div class="col-12 col-lg-6 hero-visual-col">
                    <HeroImages />
                </div>
            </div>
        </div>
    </section>

    <!-- ==================================================================== -->
    <!-- 2. O QUE É O MOTIRÕ? (ECOSSISTEMA COLABORATIVO)                      -->
    <!-- ==================================================================== -->
    <section id="sobre" class="ecosystem-section">
        <div class="container">
            <div class="text-center max-w-700 mx-auto mb-5">
                <div class="eyebrow-tag justify-content-center">
                    <span class="eyebrow-dot"></span>
                    <span>Ecossistema Colaborativo</span>
                </div>
                <h2 class="h1 fw-bold text-dark mt-2 mb-3">O que é o Motirõ?</h2>
                <p class="text-secondary lead fs-6">
                    O Motirõ é uma plataforma completa projetada para centralizar todo o ciclo de vida de um Hackathon,
                    conectando cinco pilares essenciais em um ambiente intuitivo e confiável.
                </p>
            </div>

            <div class="row g-4 justify-content-center">
                <div v-for="(pillar, idx) in pillars" :key="idx" class="col-12 col-md-6 col-lg-4">
                    <div class="chroma-pillar-card" :class="pillar.tag">
                        <div class="chroma-pillar-icon" :class="pillar.accentClass">
                            <font-awesome-icon :icon="pillar.icon" />
                        </div>
                        <div class="chroma-pillar-tag">{{ pillar.tag }}</div>
                        <h3 class="h5 fw-bold text-dark mb-2">{{ pillar.title }}</h3>
                        <p class="text-secondary small mb-0 lh-base">
                            {{ pillar.description }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================================================================== -->
    <!-- 3. PERFIS DEDICADOS (FEITO SOB MEDIDA PARA VOCÊ)                     -->
    <!-- ==================================================================== -->
    <section id="organizacoes" class="profiles-section border-top border-bottom border-light-subtle">
        <div class="container">
            <div class="text-center max-w-700 mx-auto mb-5">
                <div class="eyebrow-tag justify-content-center eyebrow-tag--amber">
                    <span class="eyebrow-dot"></span>
                    <span>Perfis Dedicados</span>
                </div>
                <h2 class="h1 fw-bold text-dark mt-2 mb-3">Feito Sob Medida para Você</h2>
                <p class="text-secondary lead fs-6">
                    Ambientes distintos projetados com as ferramentas certas para quem compete e para quem organiza.
                </p>
            </div>

            <div class="row g-4">
                <!-- Para Participantes -->
                <div class="col-12 col-lg-6">
                    <div class="editorial-role-card editorial-role-card--participant shadow-sm">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="role-icon-box bg-success-subtle text-success">
                                <font-awesome-icon :icon="['fas', 'user-astronaut']" />
                            </div>
                            <div>
                                <h3 class="h4 fw-bold text-dark mb-0">Para Participantes</h3>
                                <span class="text-success font-tech small fw-bold text-uppercase">Estudantes, Devs, Designers, Criadores</span>
                            </div>
                        </div>

                        <ul class="list-unstyled d-flex flex-column gap-3 text-secondary mb-5 flex-grow-1">
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-success" />
                                <span>Crie e gerencie sua própria equipe ou aceite convites.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-success" />
                                <span>Inscreva-se em múltiplos hackathons simultaneamente.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-success" />
                                <span>Acompanhe etapas, prazos e avisos em um painel unificado.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-success" />
                                <span>Submeta projetos com controle de versão imutável.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-success" />
                                <span>Receba feedback detalhado dos juízes e certificados.</span>
                            </li>
                        </ul>

                        <Link
                            :href="route('participant.register')"
                            class="btn btn-success btn-lg fw-bold text-white rounded-pill shadow-sm text-center font-tech"
                        >
                            Quero Competir
                        </Link>
                    </div>
                </div>

                <!-- Para Organizações -->
                <div class="col-12 col-lg-6">
                    <div class="editorial-role-card editorial-role-card--organization shadow-sm">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="role-icon-box bg-primary-subtle text-primary">
                                <font-awesome-icon :icon="['fas', 'building']" />
                            </div>
                            <div>
                                <h3 class="h4 fw-bold text-dark mb-0">Para Organizações</h3>
                                <span class="text-primary font-tech small fw-bold text-uppercase">Empresas, Universidades, Comunidades, Startups</span>
                            </div>
                        </div>

                        <ul class="list-unstyled d-flex flex-column gap-3 text-secondary mb-5 flex-grow-1">
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-primary" />
                                <span>Crie páginas públicas com identidade da sua organização.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-primary" />
                                <span>Configure etapas, regulamentos e limites personalizados.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-primary" />
                                <span>Painel de moderação para aprovar ou rejeitar equipes.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-primary" />
                                <span>Distribuição automática de projetos para bancas avaliadoras.</span>
                            </li>
                            <li class="role-feature-item">
                                <font-awesome-icon :icon="['fas', 'circle-check']" class="text-primary" />
                                <span>Cálculo automatizado de rankings com critérios ponderados.</span>
                            </li>
                        </ul>

                        <Link
                            :href="route('organization.register')"
                            class="btn btn-primary btn-lg fw-bold text-white rounded-pill shadow-sm text-center font-tech"
                        >
                            Quero Criar um Hackathon
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================================================================== -->
    <!-- 4. COMO FUNCIONA NO MOTIRÕ? (PASSO A PASSO)                         -->
    <!-- ==================================================================== -->
    <section id="como-funciona" class="roadmap-section">
        <div class="container">
            <div class="text-center max-w-700 mx-auto mb-5">
                <div class="eyebrow-tag justify-content-center">
                    <span class="eyebrow-dot"></span>
                    <span>Passo a Passo</span>
                </div>
                <h2 class="h1 fw-bold text-dark mt-2 mb-3">Como Funciona no Motirõ?</h2>
                <p class="text-secondary lead fs-6">
                    Da descoberta do desafio até o pódio, cada etapa é acompanhada com clareza e transparência.
                </p>
            </div>

            <div class="row g-4 justify-content-center">
                <div v-for="step in steps" :key="step.number" class="col-12 col-md-6 col-lg-4">
                    <div class="roadmap-step-card">
                        <div class="step-number-badge font-tech">
                            {{ step.number }}
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">{{ step.title }}</h3>
                        <p class="text-secondary small mb-0 lh-base">
                            {{ step.description }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================================================================== -->
    <!-- 5. ENCERRAMENTO E CHAMADA PARA AÇÃO (CTA)                          -->
    <!-- ==================================================================== -->
    <section class="closing-cta-section text-center">
        <div class="container position-relative z-1 py-4">
            <div class="max-w-700 mx-auto">
                <h2 class="display-6 fw-bold text-white mb-3 text-balance">
                    Pronto para dar vida a novas ideias?
                </h2>

                <p class="text-light text-opacity-75 lead mb-4 fs-6">
                    Seja resolvendo grandes desafios ou impulsionando a inovação da sua organização,
                    o Motirõ é o seu ponto de encontro.
                </p>

                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <Link
                        :href="route('hackathon.index')"
                        class="btn btn-outline-light btn-lg fw-semibold rounded-pill px-4 font-tech"
                    >
                        Explorar Hackathons
                    </Link>

                    <Link
                        :href="route('participant.register')"
                        class="btn btn-primary btn-lg fw-bold rounded-pill px-4 font-tech shadow-sm"
                    >
                        Começar Gratuitamente
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
