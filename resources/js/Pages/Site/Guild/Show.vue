<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const props = defineProps({
    guild: {
        type: Object,
        required: true,
    },
    championsShowcase: {
        type: Object,
        default: () => ({ stats: {}, achievements: [] }),
    },
    posts: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref("blog");

const socialEntries = computed(() => {
    const links = props.guild.social_links || {};
    const labels = {
        website: { label: "Site", icon: ["fas", "globe"] },
        instagram: { label: "Instagram", icon: ["fab", "instagram"] },
        linkedin: { label: "LinkedIn", icon: ["fab", "linkedin"] },
        github: { label: "GitHub", icon: ["fab", "github"] },
        discord: { label: "Discord", icon: ["fab", "discord"] },
        youtube: { label: "YouTube", icon: ["fab", "youtube"] },
        x: { label: "X", icon: ["fab", "x-twitter"] },
    };
    return Object.entries(links)
        .filter(([, url]) => Boolean(url && String(url).trim()))
        .map(([key, url]) => ({
            key,
            url,
            ...(labels[key] || { label: key, icon: ["fas", "link"] }),
        }));
});

const getInitials = (name) => {
    if (!name) return "G";
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};

const categoryMeta = (cat) => {
    const map = {
        news: { label: "Divulgação", cls: "bg-primary-subtle text-primary" },
        event: { label: "Evento", cls: "bg-info-subtle text-info-emphasis" },
        achievement: { label: "Conquista", cls: "bg-warning-subtle text-warning-emphasis" },
        article: { label: "Artigo", cls: "bg-success-subtle text-success-emphasis" },
    };
    return map[cat] || { label: cat, cls: "bg-light text-secondary" };
};

const trophyVariant = (placement) => {
    if (placement === 1) return "sg-trophy-card--gold";
    if (placement === 2) return "sg-trophy-card--silver";
    if (placement === 3) return "sg-trophy-card--bronze";
    return "";
};

const medalBadgeClass = (placement) => {
    if (placement === 1) return "bg-warning text-dark";
    if (placement === 2) return "bg-secondary text-white";
    if (placement === 3) return "bg-danger-subtle text-danger-emphasis border border-danger-subtle";
    return "bg-primary-subtle text-primary";
};

const formatDate = (dateStr) => {
    if (!dateStr) return "";
    return new Date(dateStr).toLocaleDateString("pt-BR", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
};
</script>

<template>
    <Head :title="`${guild.name} · Guilda Motirõ`" />

    <div class="container py-5">
        <!-- HERO PÚBLICO DA GUILDA -->
        <div class="sg-hero sg-hero--guild mb-5">
            <div v-if="guild.banner" style="height: 200px; overflow: hidden;">
                <img :src="`/storage/${guild.banner}`" :alt="guild.name" class="w-100 h-100 object-fit-cover" />
            </div>

            <div class="p-4 p-lg-5">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-4">
                    <div class="d-flex align-items-start gap-3 gap-md-4 flex-grow-1">
                        <div class="sg-emblem sg-emblem--emerald flex-shrink-0">
                            <img
                                v-if="guild.logo"
                                :src="`/storage/${guild.logo}`"
                                :alt="guild.name"
                                class="w-100 h-100 object-fit-cover"
                            />
                            <span v-else>{{ getInitials(guild.name) }}</span>
                        </div>

                        <div>
                            <span class="sg-hero-eyebrow mb-2">
                                <font-awesome-icon :icon="['fas', 'shield-halved']" />
                                <span>Guilda / Comunidade</span>
                            </span>
                            <h1 class="h2 fw-bold text-white mb-1">{{ guild.name }}</h1>
                            <p v-if="guild.tagline" class="fw-semibold mb-2" style="color: #a5b4fc;">
                                {{ guild.tagline }}
                            </p>

                            <div class="d-flex flex-wrap gap-3 small text-white-50 mb-3">
                                <span v-if="guild.institution">
                                    <font-awesome-icon :icon="['fas', 'building-columns']" class="me-1 text-info" />
                                    {{ guild.institution }}
                                </span>
                                <span v-if="guild.location">
                                    <font-awesome-icon :icon="['fas', 'location-dot']" class="me-1 text-warning" />
                                    {{ guild.location }}
                                </span>
                            </div>

                            <div v-if="socialEntries.length > 0" class="d-flex flex-wrap gap-2">
                                <a
                                    v-for="social in socialEntries"
                                    :key="social.key"
                                    :href="social.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="sg-social-pill"
                                >
                                    <font-awesome-icon :icon="social.icon" />
                                    <span>{{ social.label }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ABAS SEGMENTADAS -->
        <div class="mb-4">
            <div class="sg-tabs">
                <button
                    type="button"
                    class="sg-tab-btn"
                    :class="{ 'is-active': activeTab === 'blog' }"
                    @click="activeTab = 'blog'"
                >
                    <font-awesome-icon :icon="['fas', 'newspaper']" />
                    <span>Posts</span>
                    <span class="sg-tab-count">{{ posts.length }}</span>
                </button>
                <button
                    type="button"
                    class="sg-tab-btn"
                    :class="{ 'is-active': activeTab === 'showcase' }"
                    @click="activeTab = 'showcase'"
                >
                    <font-awesome-icon :icon="['fas', 'trophy']" />
                    <span>Premiações</span>
                    <span class="sg-tab-count">{{ championsShowcase.achievements?.length || 0 }}</span>
                </button>
                <button
                    type="button"
                    class="sg-tab-btn"
                    :class="{ 'is-active': activeTab === 'members' }"
                    @click="activeTab = 'members'"
                >
                    <font-awesome-icon :icon="['fas', 'users']" />
                    <span>Membros</span>
                    <span class="sg-tab-count">{{ guild.members?.length || 0 }}</span>
                </button>
            </div>
        </div>

        <!-- MINI-BLOG & EVENTOS -->
        <div v-if="activeTab === 'blog'">
            <div v-if="posts.length === 0" class="sg-card p-5 text-center">
                <div class="icon-bubble icon-bubble--xl bg-primary-subtle text-primary mx-auto mb-3">
                    <font-awesome-icon :icon="['fas', 'newspaper']" class="fs-2" />
                </div>
                <h5 class="fw-bold text-dark">Nenhuma publicação ainda</h5>
                <p class="text-muted small mb-0">Em breve a guilda divulgará novidades e eventos por aqui.</p>
            </div>

            <div v-else class="row g-4">
                <div v-for="post in posts" :key="post.id" class="col-12 col-md-6">
                    <div class="sg-post-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge rounded-pill px-3 py-1" :class="categoryMeta(post.category).cls">
                                {{ categoryMeta(post.category).label }}
                            </span>
                            <span class="small text-muted">{{ formatDate(post.published_at) }}</span>
                        </div>

                        <h5 class="fw-bold text-dark mb-2">{{ post.title }}</h5>
                        <p class="small text-secondary mb-3 flex-grow-1">
                            {{ post.excerpt || post.content.slice(0, 160) }}
                        </p>

                        <div v-if="post.category === 'event' && (post.event_date || post.event_location)" class="sg-event-strip mb-3">
                            <div class="icon-bubble bg-primary text-white" style="width: 36px; height: 36px; min-width: 36px;">
                                <font-awesome-icon :icon="['fas', 'calendar-days']" class="small" />
                            </div>
                            <div class="small">
                                <div v-if="post.event_date" class="fw-bold text-dark">{{ formatDate(post.event_date) }}</div>
                                <div v-if="post.event_location" class="text-muted">{{ post.event_location }}</div>
                            </div>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Por <strong>{{ post.author?.name || guild.name }}</strong></span>
                            <Link :href="route('guild.blog.show', [guild.slug, post.slug])" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                Ler publicação &rarr;
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- VITRINE DOS CAMPEÕES -->
        <div v-if="activeTab === 'showcase'">
            <div v-if="!championsShowcase.achievements?.length" class="sg-card p-5 text-center">
                <div class="icon-bubble icon-bubble--xl bg-warning-subtle text-warning mx-auto mb-3">
                    <font-awesome-icon :icon="['fas', 'trophy']" class="fs-2" />
                </div>
                <h5 class="fw-bold text-dark">Galeria dos Campeões em construção</h5>
                <p class="text-muted small mb-0">
                    Conquistas dos membros desta guilda em hackathons aparecerão automaticamente nesta vitrine.
                </p>
            </div>

            <div v-else class="row g-4">
                <div v-for="item in championsShowcase.achievements" :key="item.id" class="col-12 col-md-6">
                    <div class="sg-trophy-card" :class="trophyVariant(item.placement)">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="sg-medal-badge" :class="medalBadgeClass(item.placement)">
                                    <font-awesome-icon :icon="['fas', 'trophy']" />
                                </div>
                                <div>
                                    <div class="font-tech fw-bold small text-uppercase text-dark">{{ item.award_title }}</div>
                                    <div class="small text-primary fw-semibold">{{ item.hackathon?.title }}</div>
                                </div>
                            </div>
                            <span class="small text-muted">{{ formatDate(item.published_at) }}</span>
                        </div>

                        <h5 class="fw-bold text-dark mb-1">{{ item.project?.title || "Projeto Premiado" }}</h5>
                        <p v-if="item.project?.short_description" class="small text-secondary mb-3">
                            {{ item.project.short_description }}
                        </p>

                        <div class="mt-auto pt-3 border-top border-light-subtle">
                            <div class="small text-muted mb-2">Membros campeões:</div>
                            <div class="d-flex flex-wrap gap-1">
                                <span v-for="m in item.guild_members" :key="m.id" class="sg-tech-chip">
                                    {{ m.name }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MEMBROS -->
        <div v-if="activeTab === 'members'">
            <div class="row g-3">
                <div v-for="member in guild.members" :key="member.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="sg-card sg-card--interactive p-3 h-100 d-flex align-items-center gap-3">
                        <div
                            class="sg-avatar flex-shrink-0"
                            :class="{
                                'sg-avatar--leader': member.id === guild.leader_id,
                                'sg-avatar--mod': member.pivot?.role === 'moderator',
                            }"
                        >
                            {{ getInitials(member.name) }}
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark text-truncate small">{{ member.name }}</div>
                            <div v-if="member.username" class="text-muted text-truncate" style="font-size: 0.75rem;">
                                @{{ member.username }}
                            </div>
                            <div class="mt-1">
                                <span v-if="member.id === guild.leader_id" class="badge rounded-pill bg-warning text-dark" style="font-size: 0.68rem;">
                                    Líder
                                </span>
                                <span v-else-if="member.pivot?.role === 'moderator'" class="badge rounded-pill bg-info-subtle text-info-emphasis" style="font-size: 0.68rem;">
                                    Moderador
                                </span>
                                <span v-else class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.68rem;">
                                    Membro
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
