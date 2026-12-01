<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    guilds: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters?.search || "");

const applySearch = () => {
    router.get(route("guild.index"), { search: search.value || undefined }, {
        preserveState: true,
        replace: true,
    });
};

const getInitials = (name) => {
    if (!name) return "G";
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};
</script>

<template>
    <Head>
        <title>Guildas & Comunidades · Motirõ</title>
        <meta name="description" content="Conheça comunidades, ligas universitárias e coletivos de tecnologia no ecossistema Motirõ — com vitrine dos campeões e mini-blog de eventos." />
    </Head>

    <div class="container py-4 py-lg-5">
        <!-- HERO DIRETÓRIO -->
        <div class="sg-hero sg-hero--guild p-4 p-lg-5 mb-5">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-8">
                    <div class="sg-hero-eyebrow mb-3">
                        <font-awesome-icon :icon="['fas', 'shield-halved']" />
                        <span>Comunidades & Ligas Universitárias</span>
                    </div>
                    <h1 class="h2 fw-bold text-white mb-2">Guildas do Motirõ</h1>
                    <p class="text-white-50 mb-4" style="max-width: 620px;">
                        Explore ligas universitárias e coletivos de inovação, conheça a vitrine dos campeões de hackathons e acompanhe os eventos de cada comunidade.
                    </p>

                    <form @submit.prevent="applySearch" style="max-width: 540px;">
                        <div class="sg-search-bar">
                            <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="text-muted" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Buscar guilda por nome, universidade ou cidade..."
                            />
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                                Buscar
                            </button>
                        </div>
                    </form>
                </div>

                <div class="col-12 col-lg-4 text-lg-end">
                    <Link
                        :href="route('participant.register')"
                        class="btn btn-light text-dark rounded-pill fw-semibold px-4 py-2 font-tech shadow-sm d-inline-flex align-items-center gap-2"
                    >
                        <font-awesome-icon :icon="['fas', 'plus']" class="text-primary" />
                        <span>Criar Minha Guilda</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- LISTAGEM DE GUILDAS PÚBLICAS -->
        <div v-if="guilds.length > 0" class="row g-4 mb-5">
            <div v-for="guild in guilds" :key="guild.id" class="col-12 col-md-6 col-lg-4">
                <div class="sg-card sg-card--interactive sg-card--accent-top sg-card--accent-emerald h-100 d-flex flex-column justify-content-between">
                    <div class="p-4">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="sg-emblem sg-emblem--sm sg-emblem--emerald flex-shrink-0">
                                <img
                                    v-if="guild.logo"
                                    :src="`/storage/${guild.logo}`"
                                    :alt="guild.name"
                                    class="w-100 h-100 object-fit-cover"
                                />
                                <span v-else>{{ getInitials(guild.name) }}</span>
                            </div>

                            <div class="overflow-hidden flex-grow-1">
                                <h2 class="h6 fw-bold text-dark mb-1 text-truncate">{{ guild.name }}</h2>
                                <div v-if="guild.institution" class="small text-primary fw-semibold text-truncate">
                                    <font-awesome-icon :icon="['fas', 'building-columns']" class="me-1" />
                                    {{ guild.institution }}
                                </div>
                                <div v-if="guild.location" class="small text-muted text-truncate">
                                    <font-awesome-icon :icon="['fas', 'location-dot']" class="me-1" />
                                    {{ guild.location }}
                                </div>
                            </div>
                        </div>

                        <p
                            class="small text-secondary mb-3"
                            style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;"
                        >
                            {{ guild.tagline || guild.description || "Comunidade unida no ecossistema Motirõ." }}
                        </p>

                        <div class="d-flex flex-wrap gap-2 small font-tech">
                            <span class="sg-tech-chip">
                                <font-awesome-icon :icon="['fas', 'users']" class="me-1 text-primary" />
                                {{ guild.members_count || 0 }} membro(s)
                            </span>
                            <span class="sg-tech-chip">
                                <font-awesome-icon :icon="['fas', 'trophy']" class="me-1 text-warning" />
                                {{ guild.trophies_count || 0 }} troféu(s)
                            </span>
                            <span class="sg-tech-chip">
                                <font-awesome-icon :icon="['fas', 'newspaper']" class="me-1 text-info" />
                                {{ guild.published_posts_count || 0 }} post(s)
                            </span>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-light bg-opacity-75 border-top d-flex justify-content-end">
                        <Link :href="route('guild.show', guild.slug)" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                            Conhecer Guilda &rarr;
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- APRESENTAÇÃO QUANDO NÃO HOUVER GUILDAS CADASTRADAS -->
        <div v-else class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="sg-card p-4 p-lg-5 text-center">
                    <div class="sg-emblem sg-emblem--emerald mx-auto mb-4">
                        <font-awesome-icon :icon="['fas', 'shield-halved']" />
                    </div>

                    <h2 class="h4 fw-bold text-dark mb-3">O que são as Guildas Motirõ?</h2>
                    <p class="text-secondary mx-auto mb-4 lh-base" style="max-width: 680px;">
                        Guildas são comunidades com quantos participantes quiserem — como ligas universitárias, coletivos de inovação e grupos de tecnologia. Cada guilda exibe a vitrine dos campeões de hackathons, redes sociais e um mini-blog para divulgar seus eventos.
                    </p>

                    <div class="row g-4 text-start mb-5 justify-content-center">
                        <div class="col-12 col-md-4">
                            <div class="chroma-pillar-card">
                                <div class="chroma-pillar-tag">01 · Vitrine</div>
                                <div class="fw-bold text-dark mb-1">Galeria dos Campeões</div>
                                <p class="text-secondary small mb-0">Mostra automaticamente os troféus e colocações conquistados pelos membros em hackathons.</p>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="chroma-pillar-card" style="--card-accent: #10b981;">
                                <div class="chroma-pillar-tag">02 · Conteúdo</div>
                                <div class="fw-bold text-dark mb-1">Posts</div>
                                <p class="text-secondary small mb-0">Divulgue novidades, encontros e hackathons organizados pela comunidade.</p>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="chroma-pillar-card" style="--card-accent: #8b5cf6;">
                                <div class="chroma-pillar-tag">03 · Governança</div>
                                <div class="fw-bold text-dark mb-1">Líder & Moderadores</div>
                                <p class="text-secondary small mb-0">Líderes e moderadores gerenciam a entrada de membros e publicações da guilda.</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <Link :href="route('hackathon.index')" class="btn btn-outline-dark rounded-pill px-4 font-tech fw-semibold">
                            Explorar Hackathons
                        </Link>
                        <Link :href="route('participant.register')" class="btn btn-primary rounded-pill px-4 font-tech fw-semibold shadow-sm">
                            Criar Minha Guilda
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
