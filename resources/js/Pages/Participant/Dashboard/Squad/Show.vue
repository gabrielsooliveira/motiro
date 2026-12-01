<script setup>
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";

const props = defineProps({
    squad: {
        type: Object,
        required: true,
    },
    isLeader: {
        type: Boolean,
        default: false,
    },
    isCreator: {
        type: Boolean,
        default: false,
    },
    currentUserId: {
        type: String,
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
});

const activeTab = ref("members");
const showTransferModal = ref(false);
const selectedNewLeaderId = ref("");
const techInput = ref("");

const inviteForm = useForm({
    email: "",
});

const editForm = useForm({
    name: props.squad.name || "",
    description: props.squad.description || "",
    area_of_focus: props.squad.area_of_focus || "",
    technologies: props.squad.technologies || [],
});

const otherMembers = computed(() =>
    (props.squad.members || []).filter((m) => m.id !== props.squad.leader_id)
);

const podiumCount = computed(() =>
    props.hackathonHistory.filter((h) => h.is_podium).length
);

const firstPlaceCount = computed(() =>
    props.hackathonHistory.filter((h) => h.placement === 1).length
);

const getInitials = (name) => {
    if (!name) return "SQ";
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};

const sendInvite = () => {
    inviteForm.post(route("participant.squads.invite", props.squad.id), {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset(),
    });
};

const resendInvite = (id) => {
    router.post(route("participant.squads.invite.resend", id), {}, { preserveScroll: true });
};

const cancelInvite = (id) => {
    if (!confirm("Deseja cancelar este convite?")) return;
    router.delete(route("participant.squads.invite.cancel", id), { preserveScroll: true });
};

const removeMember = (member) => {
    if (!confirm(`Remover ${member.name} do squad?`)) return;
    router.delete(route("participant.squads.members.remove", [props.squad.id, member.id]), { preserveScroll: true });
};

const transferLeadership = () => {
    if (!selectedNewLeaderId.value) return;
    router.post(
        route("participant.squads.transferLeadership", props.squad.id),
        { leader_id: selectedNewLeaderId.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                showTransferModal.value = false;
                selectedNewLeaderId.value = "";
            },
        }
    );
};

const leaveSquad = () => {
    if (!confirm("Tem certeza que deseja sair deste squad?")) return;
    router.delete(route("participant.squads.leave", props.squad.id));
};

const deleteSquad = () => {
    if (!confirm("Excluir permanentemente este squad? Esta ação não pode ser desfeita.")) return;
    router.delete(route("participant.squads.destroy", props.squad.id));
};

const addTech = () => {
    const val = techInput.value.trim();
    if (val && !editForm.technologies.includes(val)) {
        editForm.technologies.push(val);
    }
    techInput.value = "";
};

const removeTech = (tech) => {
    editForm.technologies = editForm.technologies.filter((t) => t !== tech);
};

const updateSquad = () => {
    editForm.put(route("participant.squads.update", props.squad.id), {
        preserveScroll: true,
    });
};

const placementBadgeClass = (placement) => {
    if (placement === 1) return "bg-warning text-dark";
    if (placement === 2) return "bg-secondary text-white";
    if (placement === 3) return "bg-danger-subtle text-danger-emphasis border border-danger-subtle";
    return "bg-light text-dark border";
};

const formatDate = (dateStr) => {
    if (!dateStr) return "—";
    return new Date(dateStr).toLocaleDateString("pt-BR", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
};
</script>

<template>
    <Head :title="`Squad: ${squad.name}`" />

    <!-- HERO BANNER DO SQUAD -->
    <div class="sg-hero p-4 p-lg-5 mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-4">
            <div class="d-flex align-items-start gap-3 gap-md-4 flex-grow-1">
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
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="sg-hero-eyebrow">
                            <font-awesome-icon :icon="['fas', 'people-group']" />
                            <span>Squad de Competição</span>
                        </span>
                        <span v-if="isLeader" class="badge rounded-pill bg-warning text-dark fw-semibold px-3 py-1">
                            <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Você é o Líder
                        </span>
                        <span v-if="squad.area_of_focus" class="badge rounded-pill bg-white bg-opacity-10 text-white border border-white border-opacity-25">
                            {{ squad.area_of_focus }}
                        </span>
                    </div>

                    <h1 class="h2 fw-bold text-white mb-2">{{ squad.name }}</h1>
                    <p class="text-white-50 mb-3" style="max-width: 620px;">
                        {{ squad.description || "Squad pronto para disputar hackathons em conjunto no Motirõ." }}
                    </p>

                    <div v-if="squad.technologies?.length" class="d-flex flex-wrap gap-2">
                        <span
                            v-for="tech in squad.technologies"
                            :key="tech"
                            class="badge rounded-pill bg-white bg-opacity-10 text-white fw-normal px-3 py-1 border border-white border-opacity-10 font-tech"
                        >
                            {{ tech }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <Link
                    :href="route('participant.squads.index')"
                    class="btn btn-outline-light btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                    <span>Squads</span>
                </Link>
                <Link
                    :href="route('squad.show', squad.slug)"
                    class="btn btn-light text-dark btn-sm fw-semibold rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="text-primary" />
                    <span>Perfil Público</span>
                </Link>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-2">
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value">{{ squad.members?.length || 0 }}</div>
                <div class="sg-kpi-label">Integrantes</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value" style="color: #818cf8;">{{ projects.length }}</div>
                <div class="sg-kpi-label">Projetos</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value" style="color: #34d399;">{{ hackathonHistory.length }}</div>
                <div class="sg-kpi-label">Hackathons</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-warning">{{ podiumCount }}</div>
                <div class="sg-kpi-label">Pódios ({{ firstPlaceCount }} Ouro)</div>
            </div>
        </div>
    </div>

    <!-- ABAS SEGMENTADAS -->
    <div class="mb-4">
        <div class="sg-tabs">
            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'members' }"
                @click="activeTab = 'members'"
            >
                <font-awesome-icon :icon="['fas', 'users']" />
                <span>Integrantes & Liderança</span>
                <span class="sg-tab-count">{{ squad.members?.length || 0 }}</span>
            </button>
            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'projects' }"
                @click="activeTab = 'projects'"
            >
                <font-awesome-icon :icon="['fas', 'code']" />
                <span>Projetos</span>
                <span class="sg-tab-count">{{ projects.length }}</span>
            </button>
            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'history' }"
                @click="activeTab = 'history'"
            >
                <font-awesome-icon :icon="['fas', 'trophy']" />
                <span>Histórico & Colocações</span>
                <span class="sg-tab-count">{{ hackathonHistory.length }}</span>
            </button>
            <button
                v-if="isLeader"
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'settings' }"
                @click="activeTab = 'settings'"
            >
                <font-awesome-icon :icon="['fas', 'gear']" />
                <span>Configurações</span>
            </button>
        </div>
    </div>

    <!-- ABA 1: INTEGRANTES & LIDERANÇA -->
    <div v-if="activeTab === 'members'" class="row g-4 pb-5">
        <div class="col-12 col-lg-7">
            <div class="sg-card p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                    <div>
                        <h5 class="fw-bold mb-0">Escalação do Squad</h5>
                        <small class="text-muted">Todo squad mantém um líder responsável pelos convites e gestão.</small>
                    </div>
                    <button
                        v-if="isLeader && otherMembers.length > 0"
                        type="button"
                        class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-semibold shadow-sm"
                        @click="showTransferModal = true"
                    >
                        <font-awesome-icon :icon="['fas', 'crown']" class="me-1" />
                        Substituir Liderança
                    </button>
                </div>

                <div class="d-flex flex-column gap-2">
                    <div
                        v-for="member in squad.members"
                        :key="member.id"
                        class="p-3 rounded-4 border d-flex justify-content-between align-items-center gap-3 flex-wrap"
                        :class="member.id === squad.leader_id ? 'bg-warning-subtle bg-opacity-25 border-warning-subtle' : 'bg-light bg-opacity-50 border-light-subtle'"
                    >
                        <div class="d-flex align-items-center gap-3">
                            <div
                                class="sg-avatar"
                                :class="{ 'sg-avatar--leader': member.id === squad.leader_id }"
                            >
                                {{ getInitials(member.name) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                                    <span>{{ member.name }}</span>
                                    <span v-if="member.id === squad.leader_id" class="badge rounded-pill bg-warning text-dark">
                                        <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Líder
                                    </span>
                                    <span v-if="member.id === currentUserId" class="badge rounded-pill bg-white text-secondary border">
                                        Você
                                    </span>
                                </div>
                                <div class="small text-muted">{{ member.email }}</div>
                            </div>
                        </div>

                        <button
                            v-if="isLeader && member.id !== squad.leader_id"
                            type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-3"
                            @click="removeMember(member)"
                        >
                            Remover
                        </button>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small v-if="isLeader && otherMembers.length > 0" class="text-muted">
                        <font-awesome-icon :icon="['fas', 'circle-info']" class="me-1 text-primary" />
                        Para sair do squad, transfira a liderança para outro integrante primeiro.
                    </small>
                    <small v-else class="text-muted">Você pode sair deste squad a qualquer momento.</small>

                    <button
                        type="button"
                        class="btn btn-outline-danger btn-sm rounded-pill px-3"
                        :disabled="isLeader && otherMembers.length > 0"
                        @click="leaveSquad"
                    >
                        Sair do Squad
                    </button>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="sg-card sg-card--accent-top p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="icon-bubble bg-primary-subtle text-primary" style="width: 38px; height: 38px;">
                        <font-awesome-icon :icon="['fas', 'user-plus']" />
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 h6">Convidar Integrante</h5>
                        <small class="text-muted">Exclusivo do líder do squad</small>
                    </div>
                </div>

                <form v-if="isLeader" @submit.prevent="sendInvite" class="mt-3">
                    <div class="input-group mb-2">
                        <input
                            v-model="inviteForm.email"
                            type="text"
                            class="form-control"
                            placeholder="E-mail ou username do participante"
                            required
                        />
                        <button type="submit" class="btn btn-primary fw-semibold px-3" :disabled="inviteForm.processing">
                            Convidar
                        </button>
                    </div>
                    <div v-if="inviteForm.errors.email" class="text-danger small">{{ inviteForm.errors.email }}</div>
                </form>

                <div v-else class="alert alert-light border rounded-3 small mb-0 mt-3 text-secondary">
                    <font-awesome-icon :icon="['fas', 'lock']" class="me-1 text-muted" />
                    Somente o líder <strong>{{ squad.leader?.name }}</strong> pode enviar novos convites para este squad.
                </div>
            </div>

            <div v-if="isLeader && squad.invitations?.length > 0" class="sg-card p-4">
                <h6 class="fw-bold mb-3 d-flex align-items-center justify-content-between">
                    <span>Convites Pendentes</span>
                    <span class="badge rounded-pill bg-primary-subtle text-primary">{{ squad.invitations.length }}</span>
                </h6>
                <div class="d-flex flex-column gap-2">
                    <div
                        v-for="inv in squad.invitations"
                        :key="inv.id"
                        class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center gap-2"
                    >
                        <div class="small text-truncate">
                            <div class="fw-semibold text-dark text-truncate">{{ inv.invitee?.name || inv.email }}</div>
                            <div class="text-muted text-truncate">{{ inv.email }}</div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" @click="resendInvite(inv.id)">
                                Reenviar
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" @click="cancelInvite(inv.id)">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 2: PROJETOS JÁ FEITOS -->
    <div v-if="activeTab === 'projects'" class="pb-5">
        <div v-if="projects.length === 0" class="sg-card p-5 text-center">
            <div class="icon-bubble icon-bubble--xl bg-primary-subtle text-primary mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'code']" class="fs-3" />
            </div>
            <h5 class="fw-bold text-dark">Nenhum projeto submetido ainda</h5>
            <p class="small text-muted mb-0">
                Os projetos desenvolvidos pelo squad em hackathons aparecerão automaticamente neste portfólio.
            </p>
        </div>

        <div v-else class="row g-4">
            <div v-for="project in projects" :key="project.id" class="col-12 col-md-6">
                <div class="sg-card sg-card--interactive sg-card--accent-top p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h5 class="fw-bold text-dark mb-0">{{ project.title }}</h5>
                            <span
                                v-if="project.result"
                                class="badge rounded-pill px-3 py-1"
                                :class="placementBadgeClass(project.result.placement)"
                            >
                                <font-awesome-icon :icon="['fas', 'medal']" class="me-1" />
                                {{ project.result.award_title || `${project.result.placement}º Lugar` }}
                            </span>
                        </div>

                        <div v-if="project.hackathon" class="small text-primary fw-semibold mb-2">
                            <font-awesome-icon :icon="['fas', 'trophy']" class="me-1" />
                            {{ project.hackathon.title }}
                        </div>

                        <p class="small text-secondary mb-3">
                            {{ project.short_description || project.description || "Projeto submetido pelo squad." }}
                        </p>

                        <div v-if="project.technologies?.length" class="d-flex flex-wrap gap-1 mb-3">
                            <span v-for="tech in project.technologies" :key="tech" class="sg-tech-chip">
                                {{ tech }}
                            </span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <span class="small text-muted">{{ formatDate(project.submitted_at || project.created_at) }}</span>
                        <div class="d-flex gap-2">
                            <a v-if="project.github_repository_url" :href="project.github_repository_url" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                <font-awesome-icon :icon="['fab', 'github']" class="me-1" /> GitHub
                            </a>
                            <a v-if="project.demo_url" :href="project.demo_url" target="_blank" class="btn btn-primary btn-sm rounded-pill px-3">
                                <font-awesome-icon :icon="['fas', 'globe']" class="me-1" /> Demo
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 3: HISTÓRICO DE HACKATHONS E COLOCAÇÕES (TIMELINE) -->
    <div v-if="activeTab === 'history'" class="pb-5">
        <div v-if="hackathonHistory.length === 0" class="sg-card p-5 text-center">
            <div class="icon-bubble icon-bubble--xl bg-warning-subtle text-warning mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'trophy']" class="fs-3" />
            </div>
            <h5 class="fw-bold text-dark">Nenhum hackathon no histórico</h5>
            <p class="small text-muted mb-0">
                Assim que o squad participar de hackathons, a linha do tempo com colocações, notas e projetos será construída aqui.
            </p>
        </div>

        <div v-else class="sg-timeline">
            <div
                v-for="item in hackathonHistory"
                :key="item.hackathon_group_id"
                class="sg-timeline-item"
                :class="{ 'is-podium': item.is_podium }"
            >
                <div class="sg-card p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <h5 class="fw-bold text-dark mb-0">{{ item.hackathon?.title || "Hackathon" }}</h5>
                                <span v-if="item.placement" class="badge rounded-pill px-3 py-1" :class="placementBadgeClass(item.placement)">
                                    <font-awesome-icon :icon="['fas', 'medal']" class="me-1" />
                                    {{ item.award_title || `${item.placement}º Lugar` }}
                                </span>
                                <span v-else class="badge rounded-pill bg-light text-secondary border">
                                    Aguardando resultado
                                </span>
                            </div>

                            <div class="small text-muted mb-3">
                                <span v-if="item.hackathon?.organization">{{ item.hackathon.organization.name }} • </span>
                                {{ formatDate(item.participated_at) }}
                                <span v-if="item.final_score !== null && item.final_score !== undefined" class="ms-2 badge bg-primary-subtle text-primary font-tech">
                                    Nota {{ item.final_score }}
                                </span>
                            </div>

                            <div v-if="item.project" class="p-3 rounded-3 bg-light border border-light-subtle mb-3">
                                <div class="small text-uppercase text-muted font-tech fw-bold mb-1">Projeto Submetido</div>
                                <div class="fw-semibold text-dark">{{ item.project.title }}</div>
                                <div v-if="item.project.short_description" class="small text-secondary mt-1">
                                    {{ item.project.short_description }}
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="small text-muted">Escalação:</span>
                                <span v-for="m in item.members" :key="m.id" class="sg-tech-chip">
                                    {{ m.name }}<span v-if="m.role === 'leader'" class="text-warning ms-1">★</span>
                                </span>
                            </div>
                        </div>

                        <Link
                            v-if="item.hackathon?.slug"
                            :href="route('hackathon.show', item.hackathon.slug)"
                            class="btn btn-outline-primary btn-sm rounded-pill px-3 flex-shrink-0"
                        >
                            Ver Hackathon &rarr;
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 4: CONFIGURAÇÕES -->
    <div v-if="activeTab === 'settings' && isLeader" class="pb-5">
        <div class="sg-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Editar Informações do Squad</h5>
            <form @submit.prevent="updateSquad">
                <div class="row g-3">
                    <div class="col-12 col-md-7">
                        <label class="form-label fw-semibold small">Nome do Squad</label>
                        <input v-model="editForm.name" type="text" class="form-control" required />
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label fw-semibold small">Área de Foco</label>
                        <input v-model="editForm.area_of_focus" type="text" class="form-control" />
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Descrição</label>
                        <textarea v-model="editForm.description" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Tecnologias</label>
                        <div class="input-group mb-2">
                            <input v-model="techInput" type="text" class="form-control" @keydown.enter.prevent="addTech" />
                            <button type="button" class="btn btn-outline-primary" @click="addTech">Adicionar</button>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span v-for="tech in editForm.technologies" :key="tech" class="sg-tech-chip d-inline-flex align-items-center gap-2">
                                {{ tech }}
                                <button type="button" class="btn-close" style="font-size: 0.55rem;" @click="removeTech(tech)"></button>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" :disabled="editForm.processing">
                        Salvar Alterações
                    </button>
                </div>
            </form>
        </div>

        <div class="sg-card border-danger border-opacity-25 p-4">
            <h6 class="fw-bold text-danger">Zona de Perigo</h6>
            <p class="small text-muted mb-3">Excluir este squad cancela convites pendentes e o remove do seu painel.</p>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" @click="deleteSquad">
                Excluir Squad
            </button>
        </div>
    </div>

    <!-- MODAL DE SUBSTITUIÇÃO DE LIDERANÇA -->
    <div v-if="showTransferModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3 bg-light">
                    <h5 class="modal-title fw-bold">Substituir Liderança do Squad</h5>
                    <button type="button" class="btn-close" @click="showTransferModal = false"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted">
                        Escolha o integrante que assumirá como líder de <strong>{{ squad.name }}</strong>. Você passará a integrar o squad como membro.
                    </p>
                    <select v-model="selectedNewLeaderId" class="form-select">
                        <option value="" disabled>Selecione o novo líder...</option>
                        <option v-for="m in otherMembers" :key="m.id" :value="m.id">
                            {{ m.name }} ({{ m.email }})
                        </option>
                    </select>
                </div>
                <div class="modal-footer border-top px-4 py-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill" @click="showTransferModal = false">Cancelar</button>
                    <button type="button" class="btn btn-warning text-dark fw-semibold rounded-pill px-4" :disabled="!selectedNewLeaderId" @click="transferLeadership">
                        Confirmar Substituição
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
