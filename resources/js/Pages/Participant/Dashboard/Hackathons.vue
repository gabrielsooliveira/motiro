<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed, watch } from "vue";
import HackathonDiscoveryCard from "@/js/Components/Hackathon/HackathonDiscoveryCard.vue";
import HackathonFilters from "@/js/Components/Hackathon/HackathonFilters.vue";
import Pagination from "@/js/Components/Pagination.vue";
import ModalDialog from "@/js/Components/Modals/ModalDialog.vue";

const props = defineProps({
    hackathons: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    userTeams: {
        type: Array,
        default: () => [],
    },
});

const selectedHackathon = ref(null);
const showRegisterModal = ref(false);

const registrationForm = useForm({
    hackathon_id: "",
    participation_type: "individual",
    team_id: "",
});

watch(
    () => registrationForm.participation_type,
    (newVal) => {
        if (newVal === "individual") {
            registrationForm.team_id = "";
        } else if (newVal === "team" && !registrationForm.team_id) {
            registrationForm.team_id = props.userTeams?.[0]?.id || "";
        }
    }
);

const allowsIndividual = computed(() => {
    if (!selectedHackathon.value) return true;
    return selectedHackathon.value.registration_type !== "team_only";
});

const allowsTeam = computed(() => {
    if (!selectedHackathon.value) return true;
    return selectedHackathon.value.registration_type !== "individual";
});

const selectedTeamObj = computed(() => {
    return props.userTeams.find(t => t.id === registrationForm.team_id);
});

const selectedTeamMembersCount = computed(() => {
    return selectedTeamObj.value?.members?.length || 1;
});

const teamValidationError = computed(() => {
    if (registrationForm.participation_type !== 'team' || !selectedTeamObj.value || !selectedHackathon.value) return null;
    const count = selectedTeamMembersCount.value;
    const min = selectedHackathon.value.min_team_members || 1;
    const max = selectedHackathon.value.max_team_members || 999;

    if (count < min) {
        return `A equipe '${selectedTeamObj.value.name}' possui ${count} integrante(s), mas este evento exige no mínimo ${min} integrantes.`;
    }
    if (count > max) {
        return `A equipe '${selectedTeamObj.value.name}' possui ${count} integrantes, excedendo o limite máximo de ${max} integrantes.`;
    }
    if (selectedHackathon.value.team_leader_required && !selectedTeamObj.value.leader_id) {
        return `A equipe '${selectedTeamObj.value.name}' precisa definir um líder formal antes de concluir a inscrição.`;
    }
    return null;
});

function openRegisterModal(hackathon) {
    selectedHackathon.value = hackathon;
    registrationForm.hackathon_id = hackathon.id;

    if (hackathon.registration_type === "team_only") {
        registrationForm.participation_type = "team";
        registrationForm.team_id = props.userTeams?.[0]?.id || "";
    } else {
        registrationForm.participation_type = "individual";
        registrationForm.team_id = "";
    }

    showRegisterModal.value = true;
}

function closeRegisterModal() {
    showRegisterModal.value = false;
    selectedHackathon.value = null;
    registrationForm.reset();
    registrationForm.clearErrors();
}

function submitRegistration() {
    registrationForm.post(route("registration.store"), {
        preserveScroll: true,
        onSuccess: () => {
            closeRegisterModal();
        },
    });
}
</script>

<template>

    <Head title="Explorar Hackathons" />


    <header class="discovery-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h1 class="discovery-header__title">
                Explorar Hackathons
            </h1>
            <p class="discovery-header__subtitle">
                Descubra desafios, forme equipes e construa soluções inovadoras na plataforma Motirõ.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <Link :href="route('participant.dashboard')" class="btn btn-outline-secondary btn-sm">
                <font-awesome-icon :icon="['fas', 'arrow-left']" class="me-1" />
                Meu Painel
            </Link>
        </div>
    </header>


    <HackathonFilters :filters="filters" :total-count="hackathons.total" />


    <section v-if="hackathons.data && hackathons.data.length > 0" aria-label="Lista de Hackathons">
        <div class="row g-4">
            <div v-for="hackathon in hackathons.data" :key="hackathon.id" class="col-12 col-md-6 col-lg-4">
                <HackathonDiscoveryCard :hackathon="hackathon" @register="openRegisterModal" />
            </div>
        </div>


        <div class="mt-5 d-flex justify-content-center">
            <Pagination :links="hackathons.links" />
        </div>
    </section>


    <section v-else class="empty-state py-5 text-center bg-surface border rounded-4 p-5"
        aria-label="Nenhum hackathon encontrado">
        <div class="empty-state__icon-wrapper mb-3">
            <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="display-4 text-muted" />
        </div>
        <h2 class="h4 fw-bold text-dark mb-2">Nenhum hackathon encontrado</h2>
        <p class="text-secondary max-w-md mx-auto mb-4">
            Não localizamos nenhum evento correspondente aos filtros selecionados. Tente ajustar os termos de busca ou
            remover as restrições de filtro.
        </p>
        <div>
            <Link :href="route('participant.hackathon.index')" class="btn btn-primary">
                <font-awesome-icon :icon="['fas', 'rotate-left']" class="me-1" />
                Redefinir filtros
            </Link>
        </div>
    </section>

    <!-- Modal de Inscrição no Hackathon -->
    <ModalDialog :is-visible="Boolean(showRegisterModal && selectedHackathon)" title="Inscrição no Hackathon" size="md"
        @close="closeRegisterModal">
        <form v-if="selectedHackathon" @submit.prevent="submitRegistration">
            <div class="mb-3 text-muted small">
                Evento: <strong class="text-dark">{{ selectedHackathon.title }}</strong>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold text-dark">
                    Como deseja participar?
                </label>

                <div class="d-flex flex-column gap-2">
                    <div v-if="allowsIndividual" class="form-check p-3 border rounded-3">
                        <input id="regTypeIndividual" v-model="registrationForm.participation_type"
                            class="form-check-input" type="radio" value="individual" />
                        <label class="form-check-label w-100 cursor-pointer" for="regTypeIndividual">
                            <div class="fw-semibold text-dark">Participação Individual</div>
                            <div class="small text-muted">Você participará do evento de forma autônoma.</div>
                        </label>
                    </div>

                    <div v-if="allowsTeam" class="form-check p-3 border rounded-3">
                        <input id="regTypeTeam" v-model="registrationForm.participation_type" class="form-check-input"
                            type="radio" value="team" />
                        <label class="form-check-label w-100 cursor-pointer" for="regTypeTeam">
                            <div class="fw-semibold text-dark">Participação por Equipe</div>
                            <div class="small text-muted">Inscreva uma de suas equipes cadastradas no evento.</div>
                        </label>
                    </div>
                </div>
            </div>

            <div v-if="registrationForm.participation_type === 'team'" class="mb-3">
                <label class="form-label fw-semibold text-dark" for="teamSelector">
                    Selecione a sua equipe
                </label>

                <div v-if="userTeams && userTeams.length > 0">
                    <select id="teamSelector" v-model="registrationForm.team_id" class="form-select" required>
                        <option value="" disabled>Escolha uma equipe...</option>
                        <option v-for="team in userTeams" :key="team.id" :value="team.id">
                            {{ team.name }} ({{ team.members ? team.members.length : 1 }} integrante(s))
                        </option>
                    </select>

                    <div v-if="teamValidationError" class="alert alert-warning py-2 px-3 small mt-2 mb-0">
                        <font-awesome-icon :icon="['fas', 'triangle-exclamation']" class="me-1" />
                        {{ teamValidationError }}
                        <div v-if="selectedTeamObj" class="mt-1">
                            <Link :href="route('participant.guilds.show', selectedTeamObj.id)" class="fw-bold text-decoration-none">
                                Gerenciar Integrantes da Equipe &rarr;
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="alert alert-warning small mb-0">
                    <font-awesome-icon :icon="['fas', 'triangle-exclamation']" class="me-1" />
                    Você ainda não possui equipes cadastradas.
                    <span class="d-block mt-1">
                        Crie uma equipe antes de realizar a inscrição por equipe.
                    </span>
                    <div class="mt-2">
                        <Link :href="route('participant.guilds.index')" class="btn btn-sm btn-outline-primary">
                            Criar Nova Equipe
                        </Link>
                    </div>
                </div>

                <div v-if="registrationForm.errors.team_id" class="text-danger small mt-1">
                    {{ registrationForm.errors.team_id }}
                </div>
            </div>

            <div v-if="registrationForm.errors.hackathon_id" class="text-danger small mt-1">
                {{ registrationForm.errors.hackathon_id }}
            </div>

            <div v-if="registrationForm.errors.registration" class="alert alert-danger py-2 small mt-2">
                <font-awesome-icon :icon="['fas', 'circle-exclamation']" class="me-1" />
                {{ registrationForm.errors.registration }}
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <button type="button" class="btn btn-outline-secondary" @click="closeRegisterModal">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary"
                    :disabled="registrationForm.processing || (registrationForm.participation_type === 'team' && (userTeams.length === 0 || !registrationForm.team_id || Boolean(teamValidationError)))">
                    <span v-if="registrationForm.processing" class="spinner-border spinner-border-sm me-1" role="status"
                        aria-hidden="true"></span>
                    Confirmar Inscrição
                </button>
            </div>
        </form>
    </ModalDialog>
</template>
