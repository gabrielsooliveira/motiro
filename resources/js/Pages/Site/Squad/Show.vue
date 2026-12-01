<script setup>
import { Head, Link } from "@inertiajs/vue3";

defineProps({
    squad: {
        type: Object,
        required: true,
    },
    projects: {
        type: Array,
        default: () => [],
    },
    hackathonHistory: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
});

const getInitials = (name) => {
    if (!name) return "SQ";
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};

const placementBadgeClass = (placement) => {
    if (placement === 1) return "bg-warning text-dark";
    if (placement === 2) return "bg-secondary text-white";
    if (placement === 3) return "bg-danger-subtle text-danger-emphasis border border-danger-subtle";
    return "bg-light text-dark border";
};
</script>

<template>
    <Head :title="`Squad ${squad.name} · Motirõ`" />

    <div class="container py-5">
        <div class="sg-hero p-4 p-lg-5 mb-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-4">
                <div class="d-flex align-items-start gap-3 gap-md-4">
                    <div class="sg-emblem flex-shrink-0">
                        <img
                            v-if="squad.logo"
                            :src="`/storage/${squad.logo}`"
                            :alt="squad.name"
                            class="w-100 h-100 object-fit-cover"
                        />
                        <span v-else>{{ getInitials(squad.name) }}</span>
                    </div>
                    <div>
                        <span class="sg-hero-eyebrow mb-2">
                            <font-awesome-icon :icon="['fas', 'people-group']" />
                            <span>Squad de Competição</span>
                        </span>
                        <h1 class="h2 fw-bold text-white mb-2">{{ squad.name }}</h1>
                        <p v-if="squad.description" class="text-white-50 mb-3" style="max-width: 600px;">
                            {{ squad.description }}
                        </p>
                        <div v-if="squad.technologies?.length" class="d-flex flex-wrap gap-2">
                            <span
                                v-for="tech in squad.technologies"
                                :key="tech"
                                class="badge rounded-pill bg-white bg-opacity-10 text-white fw-normal px-3 py-1 font-tech"
                            >
                                {{ tech }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <div class="sg-kpi-glass">
                        <div class="sg-kpi-value">{{ stats.hackathons_count || 0 }}</div>
                        <div class="sg-kpi-label">Hackathons</div>
                    </div>
                    <div class="sg-kpi-glass">
                        <div class="sg-kpi-value text-warning">{{ stats.podiums_count || 0 }}</div>
                        <div class="sg-kpi-label">Pódios</div>
                    </div>
                    <div class="sg-kpi-glass">
                        <div class="sg-kpi-value" style="color: #818cf8;">{{ stats.projects_count || 0 }}</div>
                        <div class="sg-kpi-label">Projetos</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="sg-card p-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center justify-content-between">
                        <span>Integrantes</span>
                        <span class="badge rounded-pill bg-light text-dark border">{{ squad.members?.length || 0 }}</span>
                    </h5>
                    <div class="d-flex flex-column gap-2">
                        <div
                            v-for="member in squad.members"
                            :key="member.id"
                            class="p-2 px-3 rounded-3 bg-light d-flex justify-content-between align-items-center gap-2"
                        >
                            <div class="d-flex align-items-center gap-2">
                                <div class="sg-avatar" :class="{ 'sg-avatar--leader': member.id === squad.leader_id }">
                                    {{ getInitials(member.name) }}
                                </div>
                                <span class="fw-semibold text-dark small">{{ member.name }}</span>
                            </div>
                            <span v-if="member.id === squad.leader_id" class="badge rounded-pill bg-warning text-dark small">
                                <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Líder
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="sg-card p-4 mb-4">
                    <h5 class="fw-bold mb-4">Histórico de Hackathons & Colocações</h5>
                    <div v-if="hackathonHistory.length === 0" class="text-muted small">
                        Nenhuma participação registrada ainda.
                    </div>
                    <div v-else class="sg-timeline">
                        <div
                            v-for="item in hackathonHistory"
                            :key="item.hackathon_group_id"
                            class="sg-timeline-item"
                            :class="{ 'is-podium': item.is_podium }"
                        >
                            <div class="p-3 rounded-4 bg-light border border-light-subtle">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <Link v-if="item.hackathon?.slug" :href="route('hackathon.show', item.hackathon.slug)" class="fw-bold text-dark text-decoration-none">
                                        {{ item.hackathon.title }}
                                    </Link>
                                    <span v-else class="fw-bold text-dark">{{ item.hackathon?.title }}</span>

                                    <span v-if="item.placement" class="badge rounded-pill px-3 py-1" :class="placementBadgeClass(item.placement)">
                                        <font-awesome-icon :icon="['fas', 'medal']" class="me-1" />
                                        {{ item.award_title || `${item.placement}º Lugar` }}
                                    </span>
                                </div>
                                <div v-if="item.project" class="small text-secondary mt-2">
                                    Projeto: <strong class="text-dark">{{ item.project.title }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sg-card p-4">
                    <h5 class="fw-bold mb-3">Projetos Realizados</h5>
                    <div v-if="projects.length === 0" class="text-muted small">
                        Nenhum projeto publicado ainda.
                    </div>
                    <div v-else class="row g-3">
                        <div v-for="project in projects" :key="project.id" class="col-12 col-md-6">
                            <div class="sg-card sg-card--interactive p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">{{ project.title }}</h6>
                                    <p class="small text-secondary mb-2">{{ project.short_description || project.description }}</p>
                                </div>
                                <div class="d-flex gap-2 pt-2 border-top">
                                    <a v-if="project.github_repository_url" :href="project.github_repository_url" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill">
                                        GitHub
                                    </a>
                                    <a v-if="project.demo_url" :href="project.demo_url" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill">
                                        Demo
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
