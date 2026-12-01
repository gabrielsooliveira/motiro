<script setup>
import { Head, Link, usePage, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import GuildsList from "@/js/Pages/Participant/Dashboard/Guild/Partials/GuildsList.vue";
import GuildInvites from "@/js/Pages/Participant/Dashboard/Guild/Partials/GuildInvites.vue";
import GuildMembers from "@/js/Pages/Participant/Dashboard/Guild/Partials/GuildMembers.vue";
import CreateGuildModal from "@/js/Components/Team/CreateGuildModal.vue";

const props = defineProps({
    guilds: {
        type: Array,
        default: () => [],
    },
    teams: {
        type: Array,
        default: () => [],
    },
    invitations: {
        type: Array,
        default: () => [],
    },
    user: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const currentUser = computed(() =>
    props.user && Object.keys(props.user).length > 0
        ? props.user
        : (page.props.auth?.user || page.props.user || {})
);

const effectiveGuilds = computed(() => {
    return props.guilds && props.guilds.length > 0 ? props.guilds : props.teams;
});

const searchParams = typeof window !== "undefined" ? new URLSearchParams(window.location.search) : null;
const queryTab = searchParams?.get("tab");
const validTabs = ["guilds", "invites", "members"];
const activeTab = ref(validTabs.includes(queryTab) ? queryTab : "guilds");

const showCreateGuildModal = ref(false);

const leaderCount = computed(() => {
    const userId = currentUser.value?.id;
    return effectiveGuilds.value.filter((g) => g.leader_id === userId).length;
});

const totalMembersCount = computed(() => {
    const memberIds = new Set();
    effectiveGuilds.value.forEach((guild) => {
        if (guild.members && Array.isArray(guild.members)) {
            guild.members.forEach((m) => memberIds.add(m.id));
        }
    });
    return memberIds.size;
});

const handleAcceptInvite = (id) => {
    const targetRoute = route().has("participant.guilds.invite.accept")
        ? route("participant.guilds.invite.accept", id)
        : route("participant.teams.invite.accept", id);
    router.post(targetRoute);
};

const handleDeclineInvite = (id) => {
    const targetRoute = route().has("participant.guilds.invite.decline")
        ? route("participant.guilds.invite.decline", id)
        : route("participant.teams.invite.decline", id);
    router.post(targetRoute);
};

const selectTab = (tab) => {
    activeTab.value = tab;
    if (typeof window !== "undefined" && window.history?.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set("tab", tab);
        window.history.replaceState({}, "", url.toString());
    }
};
</script>

<template>
    <Head title="Minhas Guildas" />

    <!-- HERO COMUNIDADES -->
    <div class="sg-hero sg-hero--guild p-4 p-lg-5 mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-4">
            <div class="flex-grow-1">
                <div class="sg-hero-eyebrow mb-3">
                    <font-awesome-icon :icon="['fas', 'shield-halved']" />
                    <span>Comunidades & Ligas</span>
                </div>
                <h1 class="h2 fw-bold text-white mb-2">Minhas Guildas</h1>
                <p class="mb-0 text-white-50" style="max-width: 650px;">
                    Conecte comunidades, ligas universitárias e grupos de tecnologia. Exiba a vitrine dos campeões de hackathons, redes sociais e um mini-blog para divulgar seus eventos.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <Link
                    :href="route('guild.index')"
                    class="btn btn-outline-light rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'compass']" />
                    <span>Explorar Guildas</span>
                </Link>
                <button
                    type="button"
                    class="btn btn-light text-dark fw-semibold rounded-pill px-4 d-inline-flex align-items-center gap-2 shadow-sm"
                    @click="showCreateGuildModal = true"
                >
                    <font-awesome-icon :icon="['fas', 'plus']" class="text-primary" />
                    <span>Nova Guilda</span>
                </button>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-2">
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value">{{ effectiveGuilds.length }}</div>
                <div class="sg-kpi-label">Minhas Guildas</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-warning">{{ leaderCount }}</div>
                <div class="sg-kpi-label">Como Líder</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value" style="color: #34d399;">{{ totalMembersCount }}</div>
                <div class="sg-kpi-label">Membros Conectados</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-info">{{ invitations.length }}</div>
                <div class="sg-kpi-label">Convites Pendentes</div>
            </div>
        </div>
    </div>

    <!-- ABAS SEGMENTADAS -->
    <div class="mb-4">
        <div class="sg-tabs">
            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'guilds' }"
                @click="selectTab('guilds')"
            >
                <font-awesome-icon :icon="['fas', 'shield-halved']" />
                <span>Minhas Guildas</span>
                <span class="sg-tab-count">{{ effectiveGuilds.length }}</span>
            </button>

            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'invites' }"
                @click="selectTab('invites')"
            >
                <font-awesome-icon :icon="['fas', 'envelope-open-text']" />
                <span>Convites Recebidos</span>
                <span class="sg-tab-count" :class="invitations.length > 0 ? 'bg-danger text-white' : ''">
                    {{ invitations.length }}
                </span>
            </button>

            <button
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'members' }"
                @click="selectTab('members')"
            >
                <font-awesome-icon :icon="['fas', 'users']" />
                <span>Membros Conectados</span>
                <span class="sg-tab-count">{{ totalMembersCount }}</span>
            </button>
        </div>
    </div>

    <div class="tab-content-viewport pb-5">
        <GuildsList
            v-if="activeTab === 'guilds'"
            :guilds="effectiveGuilds"
            :teams="effectiveGuilds"
            :current-user="currentUser"
            @open-create-modal="showCreateGuildModal = true"
        />

        <GuildInvites
            v-if="activeTab === 'invites'"
            :invitations="invitations"
            :current-user="currentUser"
            @accept="handleAcceptInvite"
            @decline="handleDeclineInvite"
        />

        <GuildMembers
            v-if="activeTab === 'members'"
            :guilds="effectiveGuilds"
            :teams="effectiveGuilds"
            :current-user="currentUser"
        />
    </div>

    <CreateGuildModal
        :show="showCreateGuildModal"
        @close="showCreateGuildModal = false"
        @submitted="showCreateGuildModal = false"
    />
</template>
