<script setup>
import { Head, Link } from "@inertiajs/vue3";

defineProps({
    guild: {
        type: Object,
        required: true,
    },
    post: {
        type: Object,
        required: true,
    },
    recentPosts: {
        type: Array,
        default: () => [],
    },
});

const categoryMeta = (cat) => {
    const map = {
        news: { label: "Divulgação", cls: "bg-primary-subtle text-primary" },
        event: { label: "Evento", cls: "bg-info-subtle text-info-emphasis" },
        achievement: { label: "Conquista", cls: "bg-warning-subtle text-warning-emphasis" },
        article: { label: "Artigo", cls: "bg-success-subtle text-success-emphasis" },
    };
    return map[cat] || { label: cat, cls: "bg-light text-secondary" };
};

const formatDate = (dateStr) => {
    if (!dateStr) return "";
    return new Date(dateStr).toLocaleDateString("pt-BR", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
};
</script>

<template>
    <Head :title="`${post.title} · ${guild.name}`" />

    <div class="container py-5">
        <div class="mb-4">
            <Link :href="route('guild.show', guild.slug)" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2">
                <font-awesome-icon :icon="['fas', 'arrow-left']" />
                <span>Voltar para {{ guild.name }}</span>
            </Link>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <article class="sg-card sg-card--accent-top p-4 p-md-5">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill px-3 py-1" :class="categoryMeta(post.category).cls">
                            {{ categoryMeta(post.category).label }}
                        </span>
                        <span class="small text-muted">{{ formatDate(post.published_at) }}</span>
                    </div>

                    <h1 class="h2 fw-bold text-dark mb-3">{{ post.title }}</h1>

                    <p class="small text-muted mb-4 pb-3 border-bottom">
                        Publicado por <strong class="text-dark">{{ post.author?.name || guild.name }}</strong> na guilda
                        <Link :href="route('guild.show', guild.slug)" class="text-decoration-none fw-semibold text-primary">
                            {{ guild.name }}
                        </Link>
                    </p>

                    <div v-if="post.category === 'event' && (post.event_date || post.event_location || post.event_url)" class="sg-event-strip mb-4 p-3">
                        <div class="icon-bubble bg-primary text-white flex-shrink-0">
                            <font-awesome-icon :icon="['fas', 'calendar-days']" />
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark mb-1">Detalhes do Evento</div>
                            <div v-if="post.event_date" class="small text-secondary">
                                <strong>Data:</strong> {{ formatDate(post.event_date) }}
                            </div>
                            <div v-if="post.event_location" class="small text-secondary">
                                <strong>Local:</strong> {{ post.event_location }}
                            </div>
                            <div v-if="post.event_url" class="mt-2">
                                <a :href="post.event_url" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                    Acessar página do evento &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="text-dark lh-lg fs-6" style="white-space: pre-line;">
                        {{ post.content }}
                    </div>
                </article>
            </div>

            <div class="col-12 col-lg-4">
                <div class="sg-card p-4">
                    <h6 class="fw-bold mb-3 font-tech text-uppercase small text-muted">Mais de {{ guild.name }}</h6>
                    <div v-if="recentPosts.length === 0" class="small text-muted">
                        Sem outras publicações no momento.
                    </div>
                    <div v-else class="d-flex flex-column gap-2">
                        <Link
                            v-for="item in recentPosts"
                            :key="item.id"
                            :href="route('guild.blog.show', [guild.slug, item.slug])"
                            class="text-decoration-none p-3 rounded-3 bg-light border border-light-subtle d-block"
                        >
                            <div class="fw-semibold text-dark small mb-1">{{ item.title }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ formatDate(item.published_at) }}</div>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
