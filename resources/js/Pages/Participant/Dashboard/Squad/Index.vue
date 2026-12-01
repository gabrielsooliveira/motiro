<script setup>
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { ref, computed } from "vue";

const props = defineProps({
    squads: {
        type: Array,
        default: () => [],
    },
    invitations: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user || page.props.user || {});

const activeTab = ref("squads");
const searchQuery = ref("");
const roleFilter = ref("all");
const showCreateModal = ref(false);
const techInput = ref("");

const createForm = useForm({
    name: "",
    description: "",
    area_of_focus: "",
    technologies: [],
    invite_emails: "",
});

const leaderSquadsCount = computed(() =>
    props.squads.filter((s) => s.leader_id === currentUser.value?.id).length
);

const totalProjectsCount = computed(() =>
    props.squads.reduce((acc, s) => acc + (s.projects_count || 0), 0)
);

const totalHackathonsCount = computed(() =>
    props.squads.reduce((acc, s) => acc + (s.hackathon_groups_count || 0), 0)
);

const filteredSquads = computed(() => {
    let list = [...props.squads];

    if (roleFilter.value === "leader") {
        list = list.filter((s) => s.leader_id === currentUser.value?.id);
    } else if (roleFilter.value === "member") {
        list = list.filter((s) => s.leader_id !== currentUser.value?.id);
    }

    const q = searchQuery.value.toLowerCase().trim();
    if (q) {
        list = list.filter(
            (s) =>
                s.name?.toLowerCase().includes(q) ||
                s.description?.toLowerCase().includes(q) ||
                s.area_of_focus?.toLowerCase().includes(q)
        );
    }

    return list;
});

const addTech = () => {
    const val = techInput.value.trim();
    if (val && !createForm.technologies.includes(val)) {
        createForm.technologies.push(val);
    }
    techInput.value = "";
};

const removeTech = (tech) => {
    createForm.technologies = createForm.technologies.filter((t) => t !== tech);
};

const submitCreateSquad = () => {
    createForm.post(route("participant.squads.store"), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const acceptInvite = (id) => {
    router.post(route("participant.squads.invite.accept", id));
};

const declineInvite = (id) => {
    router.post(route("participant.squads.invite.decline", id));
};

const getInitials = (name) => {
    if (!name) return "SQ";
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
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
    <Head title="Meus Squads" />

    <!-- HERO SPOTLIGHT -->
    <div class="sg-hero p-4 p-lg-5 mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-4">
            <div class="flex-grow-1">
                <div class="sg-hero-eyebrow mb-3">
                    <font-awesome-icon :icon="['fas', 'bolt']" />
                    <span>Equipes de Competição</span>
                </div>
                <h1 class="h2 fw-bold text-white mb-2">Meus Squads</h1>
                <p class="mb-0 text-white-50" style="max-width: 640px;">
                    Forme equipes com líder dedicado, inscreva todos os integrantes juntos em hackathons e construa seu portfólio de projetos e colocações.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <Link
                    :href="route('participant.dashboard')"
                    class="btn btn-outline-light rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                    <span>Painel</span>
                </Link>
                <button
                    type="button"
                    class="btn btn-light text-dark fw-semibold rounded-pill px-4 d-inline-flex align-items-center gap-2 shadow-sm"
                    @click="showCreateModal = true"
                >
                    <font-awesome-icon :icon="['fas', 'plus']" class="text-primary" />
                    <span>Novo Squad</span>
                </button>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-2">
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value">{{ squads.length }}</div>
                <div class="sg-kpi-label">Squads Ativos</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-warning">{{ leaderSquadsCount }}</div>
                <div class="sg-kpi-label">Como Líder</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-info">{{ totalHackathonsCount }}</div>
                <div class="sg-kpi-label">Hackathons</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value" style="color: #34d399;">{{ totalProjectsCount }}</div>
                <div class="sg-kpi-label">Projetos</div>
            </div>
        </div>
    </div>

    <!-- BARRA DE ABAS & FILTROS -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div class="sg-tabs">
            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'squads' }"
                @click="activeTab = 'squads'"
            >
                <font-awesome-icon :icon="['fas', 'people-group']" />
                <span>Meus Squads</span>
                <span class="sg-tab-count">{{ squads.length }}</span>
            </button>

            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'invites' }"
                @click="activeTab = 'invites'"
            >
                <font-awesome-icon :icon="['fas', 'envelope-open-text']" />
                <span>Convites Recebidos</span>
                <span
                    class="sg-tab-count"
                    :class="invitations.length > 0 ? 'bg-danger text-white' : ''"
                >
                    {{ invitations.length }}
                </span>
            </button>
        </div>
    </div>

    <!-- ABA 1: GRID DE SQUADS -->
    <div v-if="activeTab === 'squads'" class="pb-5">
        <div v-if="filteredSquads.length === 0" class="sg-card p-5 text-center">
            <div class="sg-emblem mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'people-group']" />
            </div>
            <h4 class="fw-bold text-dark mb-2">
                {{ searchQuery || roleFilter !== 'all' ? 'Nenhum squad corresponde ao filtro' : 'Você ainda não integra nenhum squad' }}
            </h4>
            <p class="text-muted small mx-auto mb-4" style="max-width: 480px;">
                Crie seu squad para reunir parceiros, competir em hackathons com inscrição coletiva e registrar suas conquistas e projetos.
            </p>
            <button
                type="button"
                class="btn btn-primary rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm"
                @click="showCreateModal = true"
            >
                <font-awesome-icon :icon="['fas', 'plus']" />
                <span>Criar Meu Primeiro Squad</span>
            </button>
        </div>

        <div v-else class="row g-4">
            <div v-if="activeTab === 'squads'" class="d-flex flex-wrap align-items-center gap-2 w-100 w-md-auto justify-content-md-end my-1">
                <div class="sg-search-bar flex-grow-1" style="max-width: 300px;">
                    <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="text-muted small" />
                    <input v-model="searchQuery" type="text" placeholder="Buscar squad..." />
                </div>

                <div class="btn-group btn-group-sm" role="group">
                    <button
                        type="button"
                        class="btn rounded-start-pill px-3"
                        :class="roleFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="roleFilter = 'all'"
                    >
                        Todos
                    </button>
                    <button
                        type="button"
                        class="btn px-3"
                        :class="roleFilter === 'leader' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="roleFilter = 'leader'"
                    >
                        Líder
                    </button>
                    <button
                        type="button"
                        class="btn rounded-end-pill px-3"
                        :class="roleFilter === 'member' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="roleFilter = 'member'"
                    >
                        Integrante
                    </button>
                </div>
            </div>
            <div v-for="squad in filteredSquads" :key="squad.id" class="col-12 col-md-6 col-xl-4">
                <div class="sg-card sg-card--interactive sg-card--accent-top h-100 d-flex flex-column justify-content-between">
                    <div class="p-4">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="sg-emblem sg-emblem--sm flex-shrink-0">
                                <img
                                    v-if="squad.logo"
                                    :src="`/storage/${squad.logo}`"
                                    :alt="squad.name"
                                    class="w-100 h-100 object-fit-cover"
                                />
                                <span v-else>{{ getInitials(squad.name) }}</span>
                            </div>

                            <div class="overflow-hidden flex-grow-1">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <h3 class="h6 fw-bold text-dark mb-1 text-truncate">{{ squad.name }}</h3>
                                </div>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <span v-if="squad.leader_id === currentUser.id" class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Líder
                                    </span>
                                    <span v-else class="badge rounded-pill bg-light text-secondary border">
                                        Integrante
                                    </span>
                                    <span v-if="squad.area_of_focus" class="badge rounded-pill bg-primary-subtle text-primary">
                                        {{ squad.area_of_focus }}
                                    </span>
                                    <span v-if="squad.created_by_organization" class="badge rounded-pill bg-info-subtle text-info-emphasis">
                                        Org
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p
                            v-if="squad.description"
                            class="text-secondary small mb-3"
                            style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                        >
                            {{ squad.description }}
                        </p>

                        <!-- Stack de tecnologias -->
                        <div v-if="squad.technologies?.length" class="d-flex flex-wrap gap-1 mb-3">
                            <span v-for="tech in squad.technologies.slice(0, 4)" :key="tech" class="sg-tech-chip">
                                {{ tech }}
                            </span>
                            <span v-if="squad.technologies.length > 4" class="sg-tech-chip text-muted">
                                +{{ squad.technologies.length - 4 }}
                            </span>
                        </div>

                        <!-- Avatar stack + contadores -->
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-light-subtle">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sg-avatar-stack">
                                    <div
                                        v-for="m in (squad.members || []).slice(0, 4)"
                                        :key="m.id"
                                        class="sg-avatar"
                                        :class="{ 'sg-avatar--leader': m.id === squad.leader_id }"
                                        :title="m.name"
                                    >
                                        {{ getInitials(m.name) }}
                                    </div>
                                </div>
                                <span class="small text-muted fw-medium">
                                    {{ squad.members?.length || 1 }} integrante(s)
                                </span>
                            </div>

                            <div class="d-flex gap-2 small text-muted font-tech">
                                <span title="Projetos">
                                    <font-awesome-icon :icon="['fas', 'code']" class="text-primary me-1" />{{ squad.projects_count || 0 }}
                                </span>
                                <span title="Hackathons">
                                    <font-awesome-icon :icon="['fas', 'trophy']" class="text-warning me-1" />{{ squad.hackathon_groups_count || 0 }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-light bg-opacity-75 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">{{ formatDate(squad.created_at) }}</span>
                        <Link
                            :href="route('participant.squads.show', squad.id)"
                            class="btn btn-primary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2 fw-semibold"
                        >
                            <span>Abrir Squad</span>
                            <font-awesome-icon :icon="['fas', 'arrow-right']" class="small" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 2: CONVITES RECEBIDOS -->
    <div v-else class="pb-5">
        <div v-if="invitations.length === 0" class="sg-card p-5 text-center">
            <div class="icon-bubble icon-bubble--xl bg-light text-muted mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'envelope-open']" class="fs-3" />
            </div>
            <h5 class="fw-bold text-dark mb-1">Nenhum convite de squad pendente</h5>
            <p class="text-muted small mb-0">
                Quando o líder de um squad convidar você pelo e-mail ou username, o convite aparecerá aqui para aceite imediato.
            </p>
        </div>

        <div v-else class="row g-4">
            <div v-for="invite in invitations" :key="invite.id" class="col-12 col-lg-6">
                <div class="sg-card sg-card--accent-top p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="sg-emblem sg-emblem--sm">
                                    {{ getInitials(invite.squad?.name) }}
                                </div>
                                <div>
                                    <h4 class="h6 fw-bold text-dark mb-0">{{ invite.squad?.name || 'Squad' }}</h4>
                                    <div class="small text-muted">
                                        Convidado pelo líder <strong>{{ invite.inviter?.name }}</strong>
                                    </div>
                                </div>
                            </div>
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                Pendente
                            </span>
                        </div>

                        <p v-if="invite.squad?.description" class="small text-secondary mb-3">
                            {{ invite.squad.description }}
                        </p>
                    </div>

                    <div class="d-flex gap-2 justify-content-end pt-3 border-top">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="declineInvite(invite.id)">
                            Recusar
                        </button>
                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold" @click="acceptInvite(invite.id)">
                            Aceitar Convite
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DE CRIAÇÃO DE SQUAD -->
    <div v-if="showCreateModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3 bg-light">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Criar Novo Squad</h5>
                        <small class="text-muted">Você iniciará automaticamente como líder obrigatório do squad.</small>
                    </div>
                    <button type="button" class="btn-close" @click="showCreateModal = false"></button>
                </div>
                <form @submit.prevent="submitCreateSquad">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label class="form-label fw-semibold small">Nome do Squad *</label>
                                <input v-model="createForm.name" type="text" class="form-control" required placeholder="Ex.: ByteBusters, Squad Fênix" />
                                <div v-if="createForm.errors.name" class="text-danger small mt-1">{{ createForm.errors.name }}</div>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-semibold small">Área de Foco</label>
                                <input v-model="createForm.area_of_focus" type="text" class="form-control" placeholder="Ex.: IA, FinTech, Saúde" />
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Descrição</label>
                                <textarea v-model="createForm.description" rows="3" class="form-control" placeholder="Apresente o objetivo e especialidades do squad..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Stack / Tecnologias</label>
                                <div class="input-group mb-2">
                                    <input
                                        v-model="techInput"
                                        type="text"
                                        class="form-control"
                                        placeholder="Ex.: Laravel, Vue, Python (Enter para adicionar)"
                                        @keydown.enter.prevent="addTech"
                                    />
                                    <button type="button" class="btn btn-outline-primary" @click="addTech">Adicionar</button>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <span
                                        v-for="tech in createForm.technologies"
                                        :key="tech"
                                        class="sg-tech-chip d-inline-flex align-items-center gap-2"
                                    >
                                        {{ tech }}
                                        <button type="button" class="btn-close" style="font-size: 0.55rem;" @click="removeTech(tech)"></button>
                                    </span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Convidar Integrantes por E-mail (opcional)</label>
                                <input
                                    v-model="createForm.invite_emails"
                                    type="text"
                                    class="form-control"
                                    placeholder="colega1@email.com, colega2@email.com"
                                />
                                <div class="form-text">Convites serão disparados em seu nome como líder do squad.</div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top px-4 py-3 bg-light">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3" @click="showCreateModal = false">Cancelar</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" :disabled="createForm.processing">
                            {{ createForm.processing ? "Criando..." : "Criar Squad" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
