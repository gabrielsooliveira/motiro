<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head>
        <title>Acesso à Plataforma · Motirõ</title>
        <meta name="description" content="Acesse o portal da Motirõ como participante ou como organização responsável por desafios de inovação." />
    </Head>

    <div class="select-login-wrapper d-flex flex-column justify-content-center align-items-center">
        <div class="container select-login-container">
            <!-- Cabeçalho Editorial -->
            <div class="text-center mb-5">
                <Link :href="route('home')" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-2 px-2 py-1 fs-6 font-tech">M</span>
                    <span class="fs-3 fw-bold text-dark title-page">Motirõ</span>
                </Link>

                <div class="eyebrow-tag justify-content-center">
                    <span class="eyebrow-dot"></span>
                    <span>Portal de Acesso</span>
                </div>

                <h1 class="h2 fw-bold text-dark mt-1 mb-2 text-balance">Como você deseja acessar a plataforma?</h1>
                <p class="text-secondary small max-w-700 mx-auto">
                    Selecione o ambiente correspondente ao seu papel no ecossistema: competir em desafios ou gerenciar hackathons.
                </p>
            </div>

            <!-- Cards de Seleção de Papel -->
            <div class="row g-4 justify-content-center">
                <!-- Portal do Participante -->
                <div class="col-12 col-md-6">
                    <div class="select-portal-card select-portal-card--participant p-4 p-lg-5 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="icon-bubble bg-success-subtle text-success rounded-3">
                                    <font-awesome-icon :icon="['fas', 'user-astronaut']" class="fs-4 text-success" />
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle font-tech px-2 py-1">
                                    Participante
                                </span>
                            </div>

                            <h2 class="h5 fw-bold text-dark mb-2">Quero Competir</h2>
                            <p class="text-secondary small mb-4 lh-base">
                                Para estudantes, programadores, designers e pesquisadores que buscam descobrir desafios abertos, integrar equipes multidisciplinares e submeter projetos.
                            </p>

                            <ul class="list-unstyled d-flex flex-column gap-2 text-secondary small mb-4">
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-success small" />
                                    <span>Inscrição gratuita em hackathons</span>
                                </li>
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-success small" />
                                    <span>Formação e gerenciamento de times</span>
                                </li>
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-success small" />
                                    <span>Recebimento de certificados e prêmios</span>
                                </li>
                            </ul>
                        </div>

                        <div class="pt-3 border-top border-light-subtle">
                            <Link
                                :href="route('participant.login')"
                                class="btn btn-success w-100 fw-bold d-flex align-items-center justify-content-center gap-2 py-2 mb-3 rounded-pill text-white shadow-sm font-tech"
                            >
                                <span>Acessar como Participante</span>
                                <font-awesome-icon :icon="['fas', 'arrow-right']" class="small" />
                            </Link>

                            <div class="text-center">
                                <Link
                                    :href="route('participant.register')"
                                    class="text-decoration-none small text-secondary"
                                >
                                    Não tem conta? <span class="text-success fw-bold">Criar conta de participante</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Portal da Organização -->
                <div class="col-12 col-md-6">
                    <div class="select-portal-card select-portal-card--organization p-4 p-lg-5 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="icon-bubble bg-primary-subtle text-primary rounded-3">
                                    <font-awesome-icon :icon="['fas', 'building']" class="fs-4 text-primary" />
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-tech px-2 py-1">
                                    Organização
                                </span>
                            </div>

                            <h2 class="h5 fw-bold text-dark mb-2">Quero Gerenciar Eventos</h2>
                            <p class="text-secondary small mb-4 lh-base">
                                Para empresas, universidades, órgãos públicos e comunidades que desejam lançar desafios, gerenciar inscrições, moderar equipes e distribuir bancas avaliadoras.
                            </p>

                            <ul class="list-unstyled d-flex flex-column gap-2 text-secondary small mb-4">
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-primary small" />
                                    <span>Criação de páginas públicas personalizadas</span>
                                </li>
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-primary small" />
                                    <span>Moderação ágil e aprovação de times</span>
                                </li>
                                <li class="d-flex align-items-center gap-2">
                                    <font-awesome-icon :icon="['fas', 'check']" class="text-primary small" />
                                    <span>Ranking automatizado e critérios ponderados</span>
                                </li>
                            </ul>
                        </div>

                        <div class="pt-3 border-top border-light-subtle">
                            <Link
                                :href="route('organization.login')"
                                class="btn btn-primary w-100 fw-bold d-flex align-items-center justify-content-center gap-2 py-2 mb-3 rounded-pill text-white shadow-sm font-tech"
                            >
                                <span>Acessar como Organização</span>
                                <font-awesome-icon :icon="['fas', 'arrow-right']" class="small" />
                            </Link>

                            <div class="text-center">
                                <Link
                                    :href="route('organization.register')"
                                    class="text-decoration-none small text-secondary"
                                >
                                    Nova instituição? <span class="text-primary fw-bold">Cadastrar organização</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Link de Retorno -->
            <div class="text-center mt-5">
                <Link :href="route('home')" class="text-decoration-none text-secondary small d-inline-flex align-items-center gap-2">
                    <font-awesome-icon :icon="['fas', 'arrow-left']" class="small" />
                    <span>Voltar para a página inicial</span>
                </Link>
            </div>
        </div>
    </div>
</template>
