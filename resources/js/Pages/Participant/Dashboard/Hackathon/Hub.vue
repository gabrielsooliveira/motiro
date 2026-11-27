<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import DashboardHeader from "@/js/Components/Header/DashboardHeader.vue";
import ModalDialog from "@/js/Components/Modals/ModalDialog.vue";
import ModalConfirmation from "@/js/Components/Modals/ModalConfirmation.vue";

const props = defineProps({
    hackathon: {
        type: Object,
        required: true,
    },
    registration: {
        type: Object,
        required: true,
    },
    myGroup: {
        type: Object,
        default: null,
    },
    isLeader: {
        type: Boolean,
        default: false,
    },
    joinRequests: {
        type: Array,
        default: () => [],
    },
    availableGroups: {
        type: Array,
        default: () => [],
    },
    canCreateTeam: {
        type: Boolean,
        default: false,
    },
});

const activeTab = ref("team");

// Modal de Criação de Grupo
const showCreateTeamModal = ref(false);
const createGroupForm = useForm({
    name: "",
    description: "",
    technologies_text: "",
});

const submitCreateGroup = () => {
    const techArray = createGroupForm.technologies_text
        ? createGroupForm.technologies_text.split(",").map(t => t.trim()).filter(Boolean)
        : [];

    createGroupForm.transform(data => ({
        name: data.name,
        description: data.description,
        technologies: techArray,
    })).post(route("participant.hackathon.group.create", props.hackathon.id), {
        onSuccess: () => {
            showCreateTeamModal.value = false;
            createGroupForm.reset();
        },
    });
};

// Modal de Confirmação
const showConfirmation = ref(false);
const confirmTitle = ref("");
const confirmMessage = ref("");
const confirmButtonText = ref("Confirmar");
const confirmAction = ref(() => {});

const openConfirm = ({ title, message, buttonText, onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmButtonText.value = buttonText || "Confirmar";
    confirmAction.value = onConfirm;
    showConfirmation.value = true;
};

const handleConfirm = () => {
    if (confirmAction.value) {
        confirmAction.value();
    }
    showConfirmation.value = false;
};

// Solicitação de entrada em equipe
const requestingGroupId = ref(null);
const handleRequestJoin = (groupId, groupName) => {
    openConfirm({
        title: "Solicitar Entrada na Equipe",
        message: `Deseja enviar uma solicitação para entrar na equipe '${groupName}'? O líder da equipe receberá seu pedido para aprovação.`,
        buttonText: "Enviar Solicitação",
        onConfirm: () => {
            requestingGroupId.value = groupId;
            router.post(route("participant.hackathon.group.request_join", [props.hackathon.id, groupId]), {}, {
                preserveScroll: true,
                onFinish: () => {
                    requestingGroupId.value = null;
                },
            });
        },
    });
};

// Aceitar solicitação de entrada (líder)
const handleAcceptRequest = (requestId, applicantName) => {
    openConfirm({
        title: "Aprovar Participante",
        message: `Deseja aprovar a entrada de ${applicantName} na sua equipe?`,
        buttonText: "Aprovar",
        onConfirm: () => {
            router.post(route("participant.hackathon.group.request_accept", [props.hackathon.id, requestId]), {}, {
                preserveScroll: true,
            });
        },
    });
};

// Recusar solicitação de entrada (líder)
const handleDeclineRequest = (requestId, applicantName) => {
    openConfirm({
        title: "Recusar Solicitação",
        message: `Deseja recusar o pedido de entrada de ${applicantName}?`,
        buttonText: "Recusar",
        onConfirm: () => {
            router.post(route("participant.hackathon.group.request_decline", [props.hackathon.id, requestId]), {}, {
                preserveScroll: true,
            });
        },
    });
};

// Alternar recrutamento de membros (líder)
const handleToggleRecruitment = () => {
    if (!props.myGroup) return;
    router.post(route("participant.hackathon.group.toggle_recruitment", [props.hackathon.id, props.myGroup.id]), {}, {
        preserveScroll: true,
    });
};

// Formatação de datas
const formatDate = (dateStr) => {
    if (!dateStr) return "-";
    const d = new Date(dateStr);
    return d.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit" });
};

const formatDateOnly = (dateStr) => {
    if (!dateStr) return "-";
    const d = new Date(dateStr);
    return d.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit", year: "numeric" });
};

const modalityMap = {
    online: "Online",
    presential: "Presencial",
    hybrid: "Híbrido",
};

const statusMap = {
    draft: { label: "Rascunho", class: "bg-secondary" },
    published: { label: "Publicado", class: "bg-info text-dark" },
    registration: { label: "Inscrições Abertas", class: "bg-success" },
    in_progress: { label: "Em Andamento", class: "bg-primary" },
    submission: { label: "Submissão de Projetos", class: "bg-warning text-dark" },
    voting: { label: "Avaliação dos Juízes", class: "bg-warning text-dark" },
    finished: { label: "Encerrado", class: "bg-dark" },
};

const groupMembersCount = computed(() => {
    return props.myGroup?.members?.length || 0;
});

const isGroupComplete = computed(() => {
    const min = props.hackathon.min_team_members || 1;
    return groupMembersCount.value >= min;
});

const isRecruiting = computed(() => {
    if (!props.myGroup) return false;
    if (props.myGroup.origin_guild) {
        return props.myGroup.origin_guild.is_looking_for_members;
    }
    return true;
});
</script>

<template>
    <Head>
        <title>{{ hackathon.title }} | Meus Hackathons | Motirõ</title>
    </Head>

    <div class="py-2">
        <!-- Cabeçalho Principal Padrão do Dashboard -->
        <DashboardHeader
            :title="hackathon.title"
            :description="hackathon.description || 'Acompanhe a sua equipe, os desafios e o cronograma deste hackathon.'"
            :badge="modalityMap[hackathon.modality] || 'Hackathon'"
            back-route="participant.my_hackathons"
            back-label="Meus Hackathons"
        >
            <template #actions>
                <a
                    :href="route('hackathon.show', hackathon.slug)"
                    target="_blank"
                    class="btn btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center gap-2 shadow-sm"
                    title="Ver página externa do hackathon"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" />
                    <span>Página Pública</span>
                </a>
                <button
                    v-if="!myGroup && canCreateTeam"
                    type="button"
                    class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-2 shadow-sm"
                    @click="showCreateTeamModal = true"
                >
                    <font-awesome-icon :icon="['fas', 'plus']" />
                    <span>Criar Grupo</span>
                </button>
            </template>
        </DashboardHeader>

        <!-- Barra de Status da Inscrição e Informações Gerais -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div v-if="hackathon.organization?.logo" class="flex-shrink-0">
                            <img
                                :src="hackathon.organization.logo"
                                :alt="hackathon.organization.name"
                                class="rounded-circle border"
                                width="48"
                                height="48"
                            />
                        </div>
                        <div v-else class="flex-shrink-0 bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <font-awesome-icon :icon="['fas', 'trophy']" class="fs-5" />
                        </div>

                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge" :class="statusMap[hackathon.status]?.class || 'bg-secondary'">
                                    {{ statusMap[hackathon.status]?.label || hackathon.status }}
                                </span>
                                <span v-if="hackathon.category" class="badge bg-light text-dark border">
                                    {{ hackathon.category }}
                                </span>
                                <span class="badge" :class="registration.is_eligible ? 'bg-success' : 'bg-warning text-dark'">
                                    {{ registration.is_eligible ? 'Elegível para Competir' : 'Pendente de Grupo' }}
                                </span>
                            </div>
                            <div class="text-muted small">
                                Organização: <strong class="text-dark">{{ hackathon.organization?.name || 'Instituição' }}</strong>
                                <span class="mx-2">&bull;</span>
                                Inscrição: <strong class="text-capitalize text-dark">{{ registration.status === 'approved' ? 'Aprovada' : registration.status }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span v-if="myGroup" class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
                            <font-awesome-icon :icon="['fas', 'people-group']" class="me-1" />
                            Equipe: <strong>{{ myGroup.name }}</strong>
                        </span>
                        <span v-else class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill">
                            <font-awesome-icon :icon="['fas', 'user']" class="me-1" />
                            Participante Avulso
                        </span>
                    </div>
                </div>

                <!-- Alerta de Elegibilidade se aplicável -->
                <div v-if="!registration.is_eligible" class="alert alert-warning border-0 shadow-sm mt-3 mb-0 d-flex align-items-center gap-2 rounded-3 small">
                    <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="text-warning fs-5 flex-shrink-0" />
                    <div>
                        <strong>Atenção:</strong> {{ registration.notes || 'Para submeter projetos e concorrer às premiações, você precisa integrar uma equipe válida.' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Abas do Hub -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header border-bottom p-0">
                <ul class="nav nav-tabs mx-2 mt-2 border-bottom-0">
                    <li class="nav-item">
                        <button
                            type="button"
                            class="nav-link fw-semibold px-3 py-2 d-flex align-items-center gap-2"
                            :class="{ active: activeTab === 'team' }"
                            @click="activeTab = 'team'"
                        >
                            <font-awesome-icon :icon="['fas', 'people-group']" />
                            <span>Minha Equipe / Grupo</span>
                            <span v-if="isLeader && joinRequests.length > 0" class="badge bg-danger rounded-pill">
                                {{ joinRequests.length }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            class="nav-link fw-semibold px-3 py-2 d-flex align-items-center gap-2"
                            :class="{ active: activeTab === 'challenges' }"
                            @click="activeTab = 'challenges'"
                        >
                            <font-awesome-icon :icon="['fas', 'bullseye']" />
                            <span>Desafios</span>
                            <span v-if="hackathon.challenges?.length > 0" class="badge bg-secondary-subtle text-dark rounded-pill">
                                {{ hackathon.challenges.length }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            class="nav-link fw-semibold px-3 py-2 d-flex align-items-center gap-2"
                            :class="{ active: activeTab === 'schedule' }"
                            @click="activeTab = 'schedule'"
                        >
                            <font-awesome-icon :icon="['fas', 'calendar-days']" />
                            <span>Cronograma & Fases</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button
                            type="button"
                            class="nav-link fw-semibold px-3 py-2 d-flex align-items-center gap-2"
                            :class="{ active: activeTab === 'rules' }"
                            @click="activeTab = 'rules'"
                        >
                            <font-awesome-icon :icon="['fas', 'trophy']" />
                            <span>Regras & Premiação</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <!-- ================= ABA 1: MINHA EQUIPE ================= -->
                <div v-if="activeTab === 'team'">
                    <!-- CENÁRIO A: PARTICIPANTE JÁ ESTÁ EM UMA EQUIPE -->
                    <div v-if="myGroup">
                        <div class="row g-4">
                            <!-- Coluna Principal: Informações e Integrantes -->
                            <div :class="isLeader ? 'col-lg-8' : 'col-12'">
                                <div class="card border rounded-4 mb-4">
                                    <div class="card-header bg-light py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2 rounded-top-4">
                                        <div>
                                            <h3 class="h5 fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                                <font-awesome-icon :icon="['fas', 'shield-halved']" class="text-primary" />
                                                <span>{{ myGroup.name }}</span>
                                            </h3>
                                            <p v-if="myGroup.description" class="text-muted small mb-0 mt-1">
                                                {{ myGroup.description }}
                                            </p>
                                        </div>

                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge" :class="isGroupComplete ? 'bg-success' : 'bg-warning text-dark'">
                                                {{ groupMembersCount }} / {{ hackathon.max_team_members || 5 }} Integrantes
                                            </span>
                                            <span v-if="isGroupComplete" class="badge bg-success-subtle text-success border border-success-subtle">
                                                <font-awesome-icon :icon="['fas', 'check']" class="me-1" /> Elegível
                                            </span>
                                            <span v-else class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                Mínimo exigido: {{ hackathon.min_team_members }} membros
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0">
                                                <thead class="table-light text-muted small text-uppercase">
                                                    <tr>
                                                        <th class="ps-4">Integrante</th>
                                                        <th>Papel</th>
                                                        <th>E-mail</th>
                                                        <th class="text-end pe-4">Entrada</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="member in myGroup.members" :key="member.id">
                                                        <td class="ps-4">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <img
                                                                    v-if="member.avatar"
                                                                    :src="member.avatar"
                                                                    :alt="member.name"
                                                                    class="rounded-circle border"
                                                                    width="36"
                                                                    height="36"
                                                                />
                                                                <div v-else class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px;">
                                                                    {{ member.name?.charAt(0)?.toUpperCase() || 'U' }}
                                                                </div>
                                                                <div>
                                                                    <div class="fw-semibold text-dark">{{ member.name }}</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span v-if="member.id === myGroup.leader_id" class="badge bg-warning text-dark d-inline-flex align-items-center gap-1">
                                                                <font-awesome-icon :icon="['fas', 'crown']" />
                                                                Líder da Equipe
                                                            </span>
                                                            <span v-else class="badge bg-light text-secondary border">
                                                                <font-awesome-icon :icon="['fas', 'user']" class="me-1" />
                                                                Membro
                                                            </span>
                                                        </td>
                                                        <td class="text-muted small">
                                                            {{ member.email }}
                                                        </td>
                                                        <td class="text-end pe-4 text-muted small">
                                                            {{ formatDateOnly(member.pivot?.joined_at || member.created_at) }}
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Coluna Lateral: Ferramentas do Líder -->
                            <div v-if="isLeader" class="col-lg-4">
                                <!-- Card de Configurações da Equipe -->
                                <div class="card border rounded-4 mb-4 shadow-sm">
                                    <div class="card-header bg-white py-3 px-3 border-bottom rounded-top-4">
                                        <h4 class="h6 fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                            <font-awesome-icon :icon="['fas', 'sliders']" class="text-primary" />
                                            <span>Gestão de Recrutamento</span>
                                        </h4>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <div>
                                                <div class="fw-semibold text-dark small">Aceitar novos integrantes</div>
                                                <div class="text-muted small">
                                                    {{ isRecruiting ? 'A equipe está visível para solicitações.' : 'Novas solicitações pausadas.' }}
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                class="btn btn-sm rounded-pill px-3"
                                                :class="isRecruiting ? 'btn-outline-danger' : 'btn-outline-success'"
                                                @click="handleToggleRecruitment"
                                            >
                                                {{ isRecruiting ? 'Pausar' : 'Ativar' }}
                                            </button>
                                        </div>
                                        <div class="text-muted small mt-2 pt-2 border-top">
                                            Vagas restantes: <strong>{{ (hackathon.max_team_members || 5) - groupMembersCount }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card de Solicitações Pendentes -->
                                <div class="card border rounded-4 shadow-sm">
                                    <div class="card-header bg-white py-3 px-3 border-bottom d-flex align-items-center justify-content-between rounded-top-4">
                                        <h4 class="h6 fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                            <font-awesome-icon :icon="['fas', 'user-plus']" class="text-warning" />
                                            <span>Solicitações de Entrada</span>
                                        </h4>
                                        <span class="badge bg-warning text-dark rounded-pill">{{ joinRequests.length }}</span>
                                    </div>

                                    <div class="card-body p-3">
                                        <div v-if="joinRequests.length === 0" class="text-center py-4 text-muted small">
                                            <font-awesome-icon :icon="['fas', 'inbox']" class="fs-3 mb-2 opacity-50" />
                                            <p class="mb-0">Nenhuma solicitação de entrada pendente no momento.</p>
                                        </div>

                                        <div v-else class="d-flex flex-column gap-3">
                                            <div
                                                v-for="req in joinRequests"
                                                :key="req.id"
                                                class="p-3 border rounded-3 bg-light-subtle"
                                            >
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px;">
                                                        {{ req.inviter?.name?.charAt(0)?.toUpperCase() || 'U' }}
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold small text-dark">{{ req.inviter?.name }}</div>
                                                        <div class="text-muted small" style="font-size: 0.75rem;">{{ req.inviter?.email }}</div>
                                                    </div>
                                                </div>

                                                <div class="d-flex align-items-center justify-content-end gap-2 pt-1 border-top">
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 small"
                                                        @click="handleDeclineRequest(req.id, req.inviter?.name)"
                                                    >
                                                        Recusar
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success rounded-pill px-3 py-1 small d-flex align-items-center gap-1"
                                                        :disabled="groupMembersCount >= (hackathon.max_team_members || 5)"
                                                        @click="handleAcceptRequest(req.id, req.inviter?.name)"
                                                    >
                                                        <font-awesome-icon :icon="['fas', 'check']" />
                                                        Aprovar
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CENÁRIO B: PARTICIPANTE ESTÁ AVULSO (SEM GRUPO) -->
                    <div v-else>
                        <!-- Banner orientador e CTA de Criação de Grupo -->
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-primary-subtle bg-opacity-25 border border-primary-subtle">
                            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                        <font-awesome-icon :icon="['fas', 'people-group']" class="fs-5" />
                                    </div>
                                    <div>
                                        <h4 class="h5 fw-bold text-dark mb-1">Você está competindo individualmente</h4>
                                        <p class="text-secondary small mb-0">
                                            Para estar elegível e concorrer às premiações, forme ou entre em uma equipe (mínimo de
                                            <strong>{{ hackathon.min_team_members || 1 }}</strong> e máximo de
                                            <strong>{{ hackathon.max_team_members || 5 }}</strong> integrantes).
                                        </p>
                                    </div>
                                </div>

                                <div v-if="canCreateTeam" class="flex-shrink-0">
                                    <button
                                        type="button"
                                        class="btn btn-primary rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm"
                                        @click="showCreateTeamModal = true"
                                    >
                                        <font-awesome-icon :icon="['fas', 'plus']" />
                                        <span>Criar Minha Equipe</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Lista de Equipes Disponíveis para Ingresso -->
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div>
                                <h3 class="h5 fw-bold text-dark mb-0">Equipes com Vagas Abertas</h3>
                                <p class="text-muted small mb-0">Solicite entrada em uma equipe inscrita neste hackathon</p>
                            </div>

                            <button
                                v-if="canCreateTeam"
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1"
                                @click="showCreateTeamModal = true"
                            >
                                <font-awesome-icon :icon="['fas', 'plus']" />
                                <span>Criar Grupo</span>
                            </button>
                        </div>

                        <!-- Grid de Equipes Disponíveis -->
                        <div v-if="availableGroups.length === 0" class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white my-3">
                            <div class="mb-3">
                                <font-awesome-icon :icon="['fas', 'people-group']" class="fs-1 text-muted opacity-50" />
                            </div>
                            <h4 class="h6 fw-bold text-dark mb-1">Nenhuma equipe buscando membros no momento</h4>
                            <p class="text-muted small mb-3">
                                Não há equipes com vagas abertas registradas para este evento.
                                <span v-if="canCreateTeam">Dê o primeiro passo fundando a sua equipe!</span>
                            </p>
                            <div v-if="canCreateTeam">
                                <button
                                    type="button"
                                    class="btn btn-primary rounded-pill px-4 shadow-sm"
                                    @click="showCreateTeamModal = true"
                                >
                                    <font-awesome-icon :icon="['fas', 'plus']" class="me-1" />
                                    Criar Minha Equipe
                                </button>
                            </div>
                        </div>

                        <div v-else class="row g-3">
                            <div
                                v-for="group in availableGroups"
                                :key="group.id"
                                class="col-md-6 col-lg-4"
                            >
                                <div class="card h-100 border rounded-4 shadow-sm p-3 d-flex flex-column">
                                    <div class="d-flex align-items-start justify-content-between mb-2">
                                        <h4 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                            <font-awesome-icon :icon="['fas', 'shield-halved']" class="text-primary small" />
                                            <span>{{ group.name }}</span>
                                        </h4>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle small rounded-pill">
                                            {{ group.members?.length || 0 }}/{{ hackathon.max_team_members || 5 }} membros
                                        </span>
                                    </div>

                                    <p class="text-muted small mb-2 flex-grow-1" style="min-height: 40px;">
                                        {{ group.description || 'Equipe em formação para os desafios do Hackathon.' }}
                                    </p>

                                    <div class="d-flex align-items-center gap-2 mb-3 text-muted small">
                                        <font-awesome-icon :icon="['fas', 'crown']" class="text-warning small" />
                                        <span>Líder: <strong>{{ group.leader?.name || 'Não informado' }}</strong></span>
                                    </div>

                                    <div class="pt-2 border-top mt-auto">
                                        <button
                                            v-if="group.has_pending_request"
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary w-100 rounded-pill disabled"
                                        >
                                            <font-awesome-icon :icon="['fas', 'clock']" class="me-1 text-warning" />
                                            Solicitação Pendente
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="btn btn-sm btn-outline-primary w-100 rounded-pill d-flex align-items-center justify-content-center gap-1"
                                            :disabled="requestingGroupId === group.id"
                                            @click="handleRequestJoin(group.id, group.name)"
                                        >
                                            <span v-if="requestingGroupId === group.id" class="spinner-border spinner-border-sm"></span>
                                            <font-awesome-icon v-else :icon="['fas', 'paper-plane']" />
                                            <span>Solicitar Entrada</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ================= ABA 2: DESAFIOS ================= -->
                <div v-else-if="activeTab === 'challenges'">
                    <div v-if="hackathon.challenges?.length === 0" class="text-center py-5 text-muted">
                        <font-awesome-icon :icon="['fas', 'bullseye']" class="fs-2 mb-2 opacity-50" />
                        <h4 class="h6 fw-bold text-dark">Nenhum desafio publicado ainda</h4>
                        <p class="small mb-0">A organização do hackathon ainda não disponibilizou os desafios desta edição.</p>
                    </div>

                    <div v-else class="d-flex flex-column gap-4">
                        <div
                            v-for="(ch, idx) in hackathon.challenges"
                            :key="ch.id"
                            class="card border rounded-4 shadow-sm"
                        >
                            <div class="card-header bg-light py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2 rounded-top-4">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary rounded-pill">Desafio #{{ ch.order || idx + 1 }}</span>
                                    <h3 class="h5 fw-bold mb-0 text-dark">{{ ch.title }}</h3>
                                </div>

                                <div v-if="ch.technologies && ch.technologies.length > 0" class="d-flex gap-1 flex-wrap">
                                    <span
                                        v-for="tech in ch.technologies"
                                        :key="tech"
                                        class="badge bg-white text-dark border small rounded-pill px-3"
                                    >
                                        {{ tech }}
                                    </span>
                                </div>
                            </div>

                            <div class="card-body p-4">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h4 class="h6 fw-bold text-danger d-flex align-items-center gap-2 mb-2">
                                                <font-awesome-icon :icon="['fas', 'triangle-exclamation']" />
                                                <span>Problema Apresentado</span>
                                            </h4>
                                            <p class="text-secondary small mb-0 lh-base">
                                                {{ ch.problem || ch.description || 'Não detalhado.' }}
                                            </p>
                                        </div>

                                        <div v-if="ch.context" class="mb-3">
                                            <h4 class="h6 fw-bold text-dark d-flex align-items-center gap-2 mb-2">
                                                <font-awesome-icon :icon="['fas', 'info-circle']" class="text-info" />
                                                <span>Contexto e Justificativa</span>
                                            </h4>
                                            <p class="text-muted small mb-0 lh-base">{{ ch.context }}</p>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h4 class="h6 fw-bold text-success d-flex align-items-center gap-2 mb-2">
                                                <font-awesome-icon :icon="['fas', 'bullseye']" />
                                                <span>Objetivo da Solução</span>
                                            </h4>
                                            <p class="text-secondary small mb-0 lh-base">
                                                {{ ch.objective || 'Apresentar solução viável para o problema apresentado.' }}
                                            </p>
                                        </div>

                                        <div v-if="ch.expected_results" class="mb-3">
                                            <h4 class="h6 fw-bold text-dark d-flex align-items-center gap-2 mb-2">
                                                <font-awesome-icon :icon="['fas', 'square-check']" class="text-primary" />
                                                <span>Resultados Esperados</span>
                                            </h4>
                                            <p class="text-muted small mb-0 lh-base">{{ ch.expected_results }}</p>
                                        </div>

                                        <div v-if="ch.requirements">
                                            <h4 class="h6 fw-bold text-dark d-flex align-items-center gap-2 mb-2">
                                                <font-awesome-icon :icon="['fas', 'list-check']" class="text-warning" />
                                                <span>Requisitos e Restrições</span>
                                            </h4>
                                            <p class="text-muted small mb-0 lh-base">{{ ch.requirements }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ================= ABA 3: CRONOGRAMA ================= -->
                <div v-else-if="activeTab === 'schedule'">
                    <div v-if="hackathon.stages?.length === 0" class="text-center py-5 text-muted">
                        <font-awesome-icon :icon="['fas', 'calendar-xmark']" class="fs-2 mb-2 opacity-50" />
                        <h4 class="h6 fw-bold text-dark">Nenhuma etapa definida</h4>
                        <p class="small mb-0">O cronograma oficial será anunciado em breve pela organização.</p>
                    </div>

                    <div v-else class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Ordem</th>
                                    <th>Etapa</th>
                                    <th>Início</th>
                                    <th>Encerramento</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="stage in hackathon.stages" :key="stage.id">
                                    <td class="ps-4 fw-bold text-muted">#{{ stage.order }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ stage.name }}</div>
                                        <div v-if="stage.description" class="text-muted small">{{ stage.description }}</div>
                                    </td>
                                    <td class="text-muted small">{{ formatDate(stage.start_date) }}</td>
                                    <td class="text-muted small">{{ formatDate(stage.end_date) }}</td>
                                    <td class="text-end pe-4">
                                        <span class="badge bg-light text-dark border rounded-pill">Definida</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ================= ABA 4: REGRAS & PREMIAÇÃO ================= -->
                <div v-else-if="activeTab === 'rules'">
                    <div class="row g-4">
                        <!-- Card Premiação Geral -->
                        <div class="col-lg-6">
                            <div class="card border rounded-4 h-100 shadow-sm">
                                <div class="card-header bg-light py-3 px-4 rounded-top-4">
                                    <h4 class="h6 fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                        <font-awesome-icon :icon="['fas', 'trophy']" class="text-warning" />
                                        <span>Premiação Geral</span>
                                    </h4>
                                </div>
                                <div class="card-body p-4">
                                    <div v-if="hackathon.total_prize_pool" class="mb-3">
                                        <div class="text-muted small">Premiação Total:</div>
                                        <div class="h4 fw-bold text-success mb-0">R$ {{ Number(hackathon.total_prize_pool).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</div>
                                    </div>

                                    <div v-if="hackathon.prizes_distribution" class="alert alert-light border small text-secondary rounded-3">
                                        {{ hackathon.prizes_distribution }}
                                    </div>
                                    <div v-else class="text-muted small">
                                        A distribuição detalhada dos prêmios será informada pela organização.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Critérios de Avaliação -->
                        <div class="col-lg-6">
                            <div class="card border rounded-4 h-100 shadow-sm">
                                <div class="card-header bg-light py-3 px-4 rounded-top-4">
                                    <h4 class="h6 fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                        <font-awesome-icon :icon="['fas', 'scale-balanced']" class="text-primary" />
                                        <span>Critérios de Avaliação</span>
                                    </h4>
                                </div>
                                <div class="card-body p-4">
                                    <div v-if="hackathon.evaluation_criteria?.length === 0" class="text-muted small">
                                        Critérios de avaliação ainda não cadastrados.
                                    </div>
                                    <div v-else class="d-flex flex-column gap-2">
                                        <div
                                            v-for="crit in hackathon.evaluation_criteria"
                                            :key="crit.id"
                                            class="p-3 border rounded-3 bg-light-subtle d-flex align-items-center justify-content-between"
                                        >
                                            <div>
                                                <div class="fw-semibold small text-dark">{{ crit.name }}</div>
                                                <div v-if="crit.description" class="text-muted" style="font-size: 0.75rem;">{{ crit.description }}</div>
                                            </div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3">
                                                Peso: {{ Math.round((crit.weight || 0) * 100) }}%
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Padrão de Criação de Equipe usando ModalDialog -->
        <ModalDialog
            :is-visible="showCreateTeamModal"
            title="Criar Grupo no Hackathon"
            size="md"
            @close="showCreateTeamModal = false"
        >
            <form @submit.prevent="submitCreateGroup">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark">Nome da Equipe *</label>
                    <input
                        type="text"
                        class="form-control"
                        v-model="createGroupForm.name"
                        placeholder="Ex: ByteBusters, DevSquad..."
                        required
                    />
                    <div v-if="createGroupForm.errors.name" class="text-danger small mt-1">
                        {{ createGroupForm.errors.name }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark">Descrição ou Foco</label>
                    <textarea
                        class="form-control"
                        v-model="createGroupForm.description"
                        rows="3"
                        placeholder="Conte brevemente sobre o foco e habilidades da equipe..."
                    ></textarea>
                    <div v-if="createGroupForm.errors.description" class="text-danger small mt-1">
                        {{ createGroupForm.errors.description }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark">Tecnologias (separadas por vírgula)</label>
                    <input
                        type="text"
                        class="form-control"
                        v-model="createGroupForm.technologies_text"
                        placeholder="Ex: Vue, Laravel, Python, Figma"
                    />
                </div>

                <div class="alert alert-info py-2 px-3 small mb-3 border-info-subtle rounded-3">
                    <font-awesome-icon :icon="['fas', 'info-circle']" class="me-1 text-info" />
                    Você será definido automaticamente como <strong>líder da equipe</strong> e poderá aprovar a entrada de outros participantes.
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <button
                        type="button"
                        class="btn btn-outline-secondary rounded-pill px-4"
                        @click="showCreateTeamModal = false"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="btn btn-primary rounded-pill px-4"
                        :disabled="createGroupForm.processing || !createGroupForm.name"
                    >
                        <span v-if="createGroupForm.processing" class="spinner-border spinner-border-sm me-1"></span>
                        Criar Equipe
                    </button>
                </div>
            </form>
        </ModalDialog>

        <!-- Modal de Confirmação Genérico -->
        <ModalConfirmation
            :is-visible="showConfirmation"
            :message="confirmTitle"
            :sub-message="confirmMessage"
            :confirm-text="confirmButtonText"
            @confirm="handleConfirm"
            @cancel="showConfirmation = false"
        />
    </div>
</template>
