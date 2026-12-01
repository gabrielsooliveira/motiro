<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";

const props = defineProps({
    team: {
        type: Object,
        default: () => ({}),
    },
    guild: {
        type: Object,
        default: () => ({}),
    },
    isLeader: {
        type: Boolean,
        default: false,
    },
    isCreator: {
        type: Boolean,
        default: false,
    },
    isModerator: {
        type: Boolean,
        default: false,
    },
    canManage: {
        type: Boolean,
        default: false,
    },
    canManageMembers: {
        type: Boolean,
        default: false,
    },
    canPublishPosts: {
        type: Boolean,
        default: false,
    },
    currentUserId: {
        type: String,
        default: "",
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

const currentGuild = computed(() =>
    props.guild && Object.keys(props.guild).length > 0 ? props.guild : props.team
);

const activeTab = ref("members");
const memberSearch = ref("");
const roleFilter = ref("all");
const showPostModal = ref(false);
const editingPostId = ref(null);
const showTransferModal = ref(false);
const selectedLeaderId = ref("");

const addMemberForm = useForm({
    email_or_username: "",
    role: "member",
});

const inviteForm = useForm({
    email_or_username: "",
});

const postForm = useForm({
    title: "",
    category: "news",
    excerpt: "",
    content: "",
    event_date: "",
    event_location: "",
    event_url: "",
    status: "published",
});

const editForm = useForm({
    name: currentGuild.value.name || "",
    tagline: currentGuild.value.tagline || "",
    description: currentGuild.value.description || "",
    institution: currentGuild.value.institution || "",
    location: currentGuild.value.location || "",
    area_of_focus: currentGuild.value.area_of_focus || "",
    is_public: currentGuild.value.is_public ?? true,
    is_looking_for_members: currentGuild.value.is_looking_for_members ?? true,
    social_links: {
        website: currentGuild.value.social_links?.website || "",
        instagram: currentGuild.value.social_links?.instagram || "",
        linkedin: currentGuild.value.social_links?.linkedin || "",
        github: currentGuild.value.social_links?.github || "",
        discord: currentGuild.value.social_links?.discord || "",
        youtube: currentGuild.value.social_links?.youtube || "",
        x: currentGuild.value.social_links?.x || "",
    },
});

const moderatorsCount = computed(() =>
    (currentGuild.value.members || []).filter((m) => m.pivot?.role === "moderator").length
);

const filteredMembers = computed(() => {
    let list = [...(currentGuild.value.members || [])];

    if (roleFilter.value === "leader") {
        list = list.filter((m) => m.id === currentGuild.value.leader_id);
    } else if (roleFilter.value === "moderator") {
        list = list.filter((m) => m.pivot?.role === "moderator");
    } else if (roleFilter.value === "member") {
        list = list.filter((m) => m.id !== currentGuild.value.leader_id && m.pivot?.role !== "moderator");
    }

    const q = memberSearch.value.toLowerCase().trim();
    if (q) {
        list = list.filter(
            (m) =>
                m.name?.toLowerCase().includes(q) ||
                m.email?.toLowerCase().includes(q) ||
                m.username?.toLowerCase().includes(q)
        );
    }
    return list;
});

const socialEntries = computed(() => {
    const links = currentGuild.value.social_links || {};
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

const submitAddMember = () => {
    addMemberForm.post(route("participant.guilds.members.add", currentGuild.value.id), {
        preserveScroll: true,
        onSuccess: () => addMemberForm.reset(),
    });
};

const submitInvite = () => {
    inviteForm.post(route("participant.guilds.invite", currentGuild.value.id), {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset(),
    });
};

const toggleModerator = (member) => {
    const newRole = member.pivot?.role === "moderator" ? "member" : "moderator";
    router.patch(
        route("participant.guilds.members.role", [currentGuild.value.id, member.id]),
        { role: newRole },
        { preserveScroll: true }
    );
};

const removeMember = (member) => {
    if (!confirm(`Remover ${member.name} da guilda?`)) return;
    router.delete(route("participant.guilds.members.remove", [currentGuild.value.id, member.id]), {
        preserveScroll: true,
    });
};

const transferLeadership = () => {
    if (!selectedLeaderId.value) return;
    router.post(
        route("participant.guilds.electLeader", currentGuild.value.id),
        { leader_id: selectedLeaderId.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                showTransferModal.value = false;
                selectedLeaderId.value = "";
            },
        }
    );
};

const leaveGuild = () => {
    if (!confirm("Deseja sair desta guilda?")) return;
    router.delete(route("participant.guilds.leave", currentGuild.value.id));
};

const openNewPostModal = () => {
    editingPostId.value = null;
    postForm.reset();
    postForm.category = "news";
    postForm.status = "published";
    showPostModal.value = true;
};

const openEditPostModal = (post) => {
    editingPostId.value = post.id;
    postForm.title = post.title || "";
    postForm.category = post.category || "news";
    postForm.excerpt = post.excerpt || "";
    postForm.content = post.content || "";
    postForm.event_date = post.event_date ? String(post.event_date).slice(0, 16) : "";
    postForm.event_location = post.event_location || "";
    postForm.event_url = post.event_url || "";
    postForm.status = post.status || "published";
    showPostModal.value = true;
};

const submitPost = () => {
    if (editingPostId.value) {
        postForm.put(route("participant.guilds.posts.update", [currentGuild.value.id, editingPostId.value]), {
            preserveScroll: true,
            onSuccess: () => {
                showPostModal.value = false;
                editingPostId.value = null;
                postForm.reset();
            },
        });
    } else {
        postForm.post(route("participant.guilds.posts.store", currentGuild.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showPostModal.value = false;
                postForm.reset();
            },
        });
    }
};

const deletePost = (post) => {
    if (!confirm(`Excluir a publicação "${post.title}"?`)) return;
    router.delete(route("participant.guilds.posts.destroy", [currentGuild.value.id, post.id]), {
        preserveScroll: true,
    });
};

const saveSettings = () => {
    editForm.put(route("participant.guilds.update", currentGuild.value.id), {
        preserveScroll: true,
    });
};

const deleteGuild = () => {
    if (!confirm("Tem certeza que deseja excluir esta guilda permanentemente?")) return;
    router.delete(route("participant.guilds.destroy", currentGuild.value.id));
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
    <Head :title="`Guilda: ${currentGuild.name}`" />

    <!-- HERO COMUNIDADE -->
    <div class="sg-hero sg-hero--guild p-4 p-lg-5 mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-4">
            <div class="d-flex align-items-start gap-3 gap-md-4 flex-grow-1">
                <div class="sg-emblem sg-emblem--emerald flex-shrink-0">
                    <img
                        v-if="currentGuild.logo"
                        :src="`/storage/${currentGuild.logo}`"
                        :alt="currentGuild.name"
                        class="w-100 h-100 object-fit-cover"
                    />
                    <span v-else>{{ getInitials(currentGuild.name) }}</span>
                </div>

                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="sg-hero-eyebrow">
                            <font-awesome-icon :icon="['fas', 'shield-halved']" />
                            <span>Guilda / Comunidade</span>
                        </span>
                        <span v-if="isLeader" class="badge rounded-pill bg-warning text-dark fw-semibold px-3 py-1">
                            <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Líder
                        </span>
                        <span v-else-if="isModerator" class="badge rounded-pill bg-info text-dark fw-semibold px-3 py-1">
                            <font-awesome-icon :icon="['fas', 'shield-halved']" class="me-1" /> Moderador
                        </span>
                    </div>

                    <h1 class="h2 fw-bold text-white mb-1">{{ currentGuild.name }}</h1>
                    <p v-if="currentGuild.tagline" class="fw-semibold mb-2" style="color: #a5b4fc;">
                        {{ currentGuild.tagline }}
                    </p>
                    <p v-if="currentGuild.description" class="text-white-50 mb-3" style="max-width: 650px;">
                        {{ currentGuild.description }}
                    </p>

                    <div class="d-flex flex-wrap gap-3 small text-white-50 mb-3">
                        <span v-if="currentGuild.institution">
                            <font-awesome-icon :icon="['fas', 'building-columns']" class="me-1 text-info" />
                            {{ currentGuild.institution }}
                        </span>
                        <span v-if="currentGuild.location">
                            <font-awesome-icon :icon="['fas', 'location-dot']" class="me-1 text-warning" />
                            {{ currentGuild.location }}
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

            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <Link
                    :href="route('participant.guilds.index')"
                    class="btn btn-outline-light btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                    <span>Guildas</span>
                </Link>
                <Link
                    :href="route('guild.show', currentGuild.slug)"
                    class="btn btn-light text-dark btn-sm fw-semibold rounded-pill px-3 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-up-right-from-square']" class="text-primary" />
                    <span>Página Pública</span>
                </Link>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-2">
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value">{{ currentGuild.members?.length || 0 }}</div>
                <div class="sg-kpi-label">Membros</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-info">{{ moderatorsCount }}</div>
                <div class="sg-kpi-label">Moderadores</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value text-warning">{{ championsShowcase.stats?.total_trophies || 0 }}</div>
                <div class="sg-kpi-label">Troféus na Vitrine</div>
            </div>
            <div class="sg-kpi-glass">
                <div class="sg-kpi-value" style="color: #34d399;">{{ posts.length }}</div>
                <div class="sg-kpi-label">Posts & Eventos</div>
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
                <span>Membros & Moderação</span>
                <span class="sg-tab-count">{{ currentGuild.members?.length || 0 }}</span>
            </button>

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
                :class="{ 'is-active': activeTab === 'champions' }"
                @click="activeTab = 'champions'"
            >
                <font-awesome-icon :icon="['fas', 'trophy']" />
                <span>Premiações</span>
                <span class="sg-tab-count">{{ championsShowcase.achievements?.length || 0 }}</span>
            </button>

            <button
                v-if="canManage"
                type="button"
                class="sg-tab-btn"
                :class="{ 'is-active': activeTab === 'settings' }"
                @click="activeTab = 'settings'"
            >
                <font-awesome-icon :icon="['fas', 'gear']" />
                <span>Configurações & Redes</span>
            </button>
        </div>
    </div>

    <!-- ABA 1: MEMBROS & MODERAÇÃO -->
    <div v-if="activeTab === 'members'" class="row g-4 pb-5">
        <div class="col-12 col-lg-7">
            <div class="sg-card p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">Membros da Comunidade</h5>
                        <small class="text-muted">Sem limite de participantes — gerido por líder e moderadores.</small>
                    </div>
                    <button
                        v-if="canManage && (currentGuild.members?.length || 0) > 1"
                        type="button"
                        class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-semibold"
                        @click="showTransferModal = true"
                    >
                        <font-awesome-icon :icon="['fas', 'crown']" class="me-1" />
                        Transferir Liderança
                    </button>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
                    <div class="sg-search-bar flex-grow-1">
                        <font-awesome-icon :icon="['fas', 'magnifying-glass']" class="text-muted small" />
                        <input v-model="memberSearch" type="text" placeholder="Filtrar membros..." />
                    </div>
                    <select v-model="roleFilter" class="form-select form-select-sm rounded-pill bg-light" style="max-width: 170px;">
                        <option value="all">Todos os papéis</option>
                        <option value="leader">Líder</option>
                        <option value="moderator">Moderadores</option>
                        <option value="member">Membros</option>
                    </select>
                </div>

                <div class="d-flex flex-column gap-2">
                    <div
                        v-for="member in filteredMembers"
                        :key="member.id"
                        class="p-3 rounded-4 border border-light-subtle bg-light bg-opacity-50 d-flex justify-content-between align-items-center gap-2 flex-wrap"
                    >
                        <div class="d-flex align-items-center gap-3">
                            <div
                                class="sg-avatar"
                                :class="{
                                    'sg-avatar--leader': member.id === currentGuild.leader_id,
                                    'sg-avatar--mod': member.pivot?.role === 'moderator',
                                }"
                            >
                                {{ getInitials(member.name) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                                    <span>{{ member.name }}</span>
                                    <span v-if="member.id === currentGuild.leader_id" class="badge rounded-pill bg-warning text-dark">
                                        <font-awesome-icon :icon="['fas', 'crown']" class="me-1" /> Líder
                                    </span>
                                    <span v-else-if="member.pivot?.role === 'moderator'" class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                        <font-awesome-icon :icon="['fas', 'shield-halved']" class="me-1" /> Moderador
                                    </span>
                                    <span v-else class="badge rounded-pill bg-white text-secondary border">Membro</span>
                                </div>
                                <div class="small text-muted">{{ member.email }}</div>
                            </div>
                        </div>

                        <div v-if="member.id !== currentGuild.leader_id" class="d-flex gap-1">
                            <button
                                v-if="canManage"
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill"
                                @click="toggleModerator(member)"
                            >
                                {{ member.pivot?.role === "moderator" ? "Remover Mod" : "Promover Mod" }}
                            </button>
                            <button
                                v-if="canManageMembers && (canManage || member.pivot?.role !== 'moderator')"
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill"
                                @click="removeMember(member)"
                            >
                                Remover
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" @click="leaveGuild">
                        Sair da Guilda
                    </button>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div v-if="canManageMembers" class="sg-card sg-card--accent-top sg-card--accent-emerald p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="icon-bubble bg-success-subtle text-success" style="width: 38px; height: 38px;">
                        <font-awesome-icon :icon="['fas', 'user-plus']" />
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 h6">Adicionar Pessoa à Guilda</h5>
                        <small class="text-muted">Permissão de líder e moderadores</small>
                    </div>
                </div>

                <form @submit.prevent="submitAddMember" class="mb-4">
                    <div class="mb-2">
                        <input
                            v-model="addMemberForm.email_or_username"
                            type="text"
                            class="form-control"
                            placeholder="E-mail ou username do participante"
                            required
                        />
                    </div>
                    <div v-if="canManage" class="mb-2">
                        <select v-model="addMemberForm.role" class="form-select form-select-sm">
                            <option value="member">Adicionar como Membro</option>
                            <option value="moderator">Adicionar como Moderador</option>
                        </select>
                    </div>
                    <div v-if="addMemberForm.errors.email_or_username" class="text-danger small mb-2">
                        {{ addMemberForm.errors.email_or_username }}
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold" :disabled="addMemberForm.processing">
                        Adicionar à Guilda
                    </button>
                </form>

                <hr />

                <h6 class="fw-bold mb-2 small text-uppercase text-muted font-tech">Ou Enviar Convite por E-mail</h6>
                <form @submit.prevent="submitInvite">
                    <div class="input-group input-group-sm">
                        <input
                            v-model="inviteForm.email_or_username"
                            type="text"
                            class="form-control"
                            placeholder="convidado@email.com"
                            required
                        />
                        <button type="submit" class="btn btn-outline-primary fw-semibold" :disabled="inviteForm.processing">
                            Convidar
                        </button>
                    </div>
                    <div v-if="inviteForm.errors.email_or_username" class="text-danger small mt-1">
                        {{ inviteForm.errors.email_or_username }}
                    </div>
                </form>
            </div>

            <div v-else class="sg-card p-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <font-awesome-icon :icon="['fas', 'lock']" class="text-muted" />
                    <h6 class="fw-bold mb-0">Gestão de Entrada</h6>
                </div>
                <p class="small text-muted mb-0">
                    Somente o líder e os moderadores da guilda podem adicionar ou remover membros da comunidade.
                </p>
            </div>
        </div>
    </div>

    <!-- ABA 2: VITRINE DOS CAMPEÕES -->
    <div v-if="activeTab === 'champions'" class="pb-5">
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="sg-card p-3 text-center">
                    <div class="fs-4 fw-bold text-warning font-tech">🥇 {{ championsShowcase.stats?.first_places || 0 }}</div>
                    <div class="small text-muted">1º Lugares</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sg-card p-3 text-center">
                    <div class="fs-4 fw-bold text-secondary font-tech">🥈 {{ championsShowcase.stats?.second_places || 0 }}</div>
                    <div class="small text-muted">2º Lugares</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sg-card p-3 text-center">
                    <div class="fs-4 fw-bold font-tech" style="color: #d97706;">🥉 {{ championsShowcase.stats?.third_places || 0 }}</div>
                    <div class="small text-muted">3º Lugares</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sg-card p-3 text-center">
                    <div class="fs-4 fw-bold text-primary font-tech">{{ championsShowcase.stats?.champions_count || 0 }}</div>
                    <div class="small text-muted">Campeões da Guilda</div>
                </div>
            </div>
        </div>

        <div v-if="!championsShowcase.achievements?.length" class="sg-card p-5 text-center">
            <div class="icon-bubble icon-bubble--xl bg-warning-subtle text-warning mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'trophy']" class="fs-2" />
            </div>
            <h5 class="fw-bold text-dark">A Galeria dos Campeões está pronta para brilhar</h5>
            <p class="small text-muted mx-auto mb-0" style="max-width: 520px;">
                Sempre que membros desta guilda subirem ao pódio ou conquistarem prêmios em hackathons, os troféus aparecerão automaticamente nesta vitrine.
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
                        <div class="small text-muted mb-2">Membros da guilda nesta conquista:</div>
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

    <!-- ABA 3: MINI-BLOG & EVENTOS -->
    <div v-if="activeTab === 'blog'" class="pb-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0">Mini-blog da Guilda</h5>
                <small class="text-muted">Publique notícias, divulgue eventos próprios e celebre conquistas da comunidade.</small>
            </div>
            <button
                v-if="canPublishPosts"
                type="button"
                class="btn btn-primary rounded-pill px-4 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm"
                @click="openNewPostModal"
            >
                <font-awesome-icon :icon="['fas', 'plus']" />
                <span>Nova Publicação</span>
            </button>
        </div>

        <div v-if="posts.length === 0" class="sg-card p-5 text-center">
            <div class="icon-bubble icon-bubble--xl bg-primary-subtle text-primary mx-auto mb-3">
                <font-awesome-icon :icon="['fas', 'newspaper']" class="fs-2" />
            </div>
            <h5 class="fw-bold text-dark">Nenhuma publicação no mini-blog ainda</h5>
            <p class="small text-muted mb-0">
                Líderes e moderadores podem criar posts de divulgação e anunciar eventos da comunidade aqui.
            </p>
        </div>

        <div v-else class="row g-4">
            <div v-for="post in posts" :key="post.id" class="col-12 col-md-6">
                <div class="sg-post-card p-4">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <span class="badge rounded-pill px-3 py-1" :class="categoryMeta(post.category).cls">
                            {{ categoryMeta(post.category).label }}
                        </span>
                        <span
                            class="badge rounded-pill"
                            :class="post.status === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'"
                        >
                            {{ post.status === "published" ? "Publicado" : "Rascunho" }}
                        </span>
                    </div>

                    <h5 class="fw-bold text-dark mb-2">{{ post.title }}</h5>
                    <p class="small text-secondary mb-3 flex-grow-1">
                        {{ post.excerpt || post.content.slice(0, 150) }}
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

                    <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2 flex-wrap">
                        <span class="small text-muted">Por <strong>{{ post.author?.name || "Moderação" }}</strong></span>
                        <div class="d-flex gap-2">
                            <Link
                                v-if="post.status === 'published'"
                                :href="route('guild.blog.show', [currentGuild.slug, post.slug])"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3"
                            >
                                Ler
                            </Link>
                            <button
                                v-if="canPublishPosts"
                                type="button"
                                class="btn btn-outline-secondary btn-sm rounded-pill"
                                @click="openEditPostModal(post)"
                            >
                                Editar
                            </button>
                            <button
                                v-if="canPublishPosts"
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill"
                                @click="deletePost(post)"
                            >
                                Excluir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 4: CONFIGURAÇÕES & REDES SOCIAIS -->
    <div v-if="activeTab === 'settings' && canManage" class="pb-5">
        <div class="sg-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Identidade da Guilda & Redes Sociais</h5>
            <form @submit.prevent="saveSettings">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">Nome da Guilda *</label>
                        <input v-model="editForm.name" type="text" class="form-control" required />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">Frase Curta (Tagline)</label>
                        <input v-model="editForm.tagline" type="text" class="form-control" placeholder="Ex.: Liga Universitária de Tecnologia e Hackathons" />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">Instituição / Universidade</label>
                        <input v-model="editForm.institution" type="text" class="form-control" placeholder="Ex.: USP, UFMG, Comunidade Dev SP" />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">Localização</label>
                        <input v-model="editForm.location" type="text" class="form-control" placeholder="Ex.: São Paulo, SP • Online" />
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Sobre a Guilda</label>
                        <textarea v-model="editForm.description" rows="3" class="form-control"></textarea>
                    </div>
                </div>

                <hr class="my-4" />
                <h6 class="fw-bold mb-3">Redes Sociais da Comunidade</h6>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small">Website</label>
                        <input v-model="editForm.social_links.website" type="url" class="form-control" placeholder="https://suaguilda.org" />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">Instagram</label>
                        <input v-model="editForm.social_links.instagram" type="url" class="form-control" placeholder="https://instagram.com/..." />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">LinkedIn</label>
                        <input v-model="editForm.social_links.linkedin" type="url" class="form-control" placeholder="https://linkedin.com/company/..." />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">GitHub</label>
                        <input v-model="editForm.social_links.github" type="url" class="form-control" placeholder="https://github.com/..." />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">Discord</label>
                        <input v-model="editForm.social_links.discord" type="url" class="form-control" placeholder="https://discord.gg/..." />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">YouTube</label>
                        <input v-model="editForm.social_links.youtube" type="url" class="form-control" placeholder="https://youtube.com/@..." />
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small">X (Twitter)</label>
                        <input v-model="editForm.social_links.x" type="url" class="form-control" placeholder="https://x.com/..." />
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
            <h6 class="fw-bold text-danger">Excluir Guilda</h6>
            <p class="small text-muted mb-3">A exclusão remove a guilda e cancela todos os convites pendentes.</p>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" @click="deleteGuild">
                Excluir Guilda
            </button>
        </div>
    </div>

    <!-- MODAL DE PUBLICAÇÃO DO MINI-BLOG -->
    <div v-if="showPostModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3 bg-light">
                    <h5 class="modal-title fw-bold">{{ editingPostId ? "Editar Publicação" : "Nova Publicação no Mini-blog" }}</h5>
                    <button type="button" class="btn-close" @click="showPostModal = false"></button>
                </div>
                <form @submit.prevent="submitPost">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-8">
                                <label class="form-label fw-semibold small">Título *</label>
                                <input v-model="postForm.title" type="text" class="form-control" required />
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold small">Categoria</label>
                                <select v-model="postForm.category" class="form-select">
                                    <option value="news">Divulgação</option>
                                    <option value="event">Evento</option>
                                    <option value="achievement">Conquista</option>
                                    <option value="article">Artigo</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Resumo</label>
                                <input v-model="postForm.excerpt" type="text" class="form-control" maxlength="300" placeholder="Breve resumo exibido nos cards..." />
                            </div>
                            <template v-if="postForm.category === 'event'">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold small">Data do Evento</label>
                                    <input v-model="postForm.event_date" type="datetime-local" class="form-control" />
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold small">Local / Formato</label>
                                    <input v-model="postForm.event_location" type="text" class="form-control" placeholder="Auditório / Online" />
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Link de Inscrição / Página do Evento</label>
                                    <input v-model="postForm.event_url" type="url" class="form-control" placeholder="https://..." />
                                </div>
                            </template>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Conteúdo *</label>
                                <textarea v-model="postForm.content" rows="6" class="form-control" required placeholder="Escreva o conteúdo completo..."></textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold small">Status</label>
                                <select v-model="postForm.status" class="form-select">
                                    <option value="published">Publicado</option>
                                    <option value="draft">Rascunho</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3 bg-light">
                        <button type="button" class="btn btn-outline-secondary rounded-pill" @click="showPostModal = false">Cancelar</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" :disabled="postForm.processing">
                            {{ editingPostId ? "Salvar Alterações" : "Publicar" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL DE TRANSFERÊNCIA DE LIDERANÇA -->
    <div v-if="showTransferModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3 bg-light">
                    <h5 class="modal-title fw-bold">Transferir Liderança da Guilda</h5>
                    <button type="button" class="btn-close" @click="showTransferModal = false"></button>
                </div>
                <div class="modal-body p-4">
                    <select v-model="selectedLeaderId" class="form-select">
                        <option value="" disabled>Selecione o novo líder...</option>
                        <option
                            v-for="m in (currentGuild.members || []).filter((u) => u.id !== currentGuild.leader_id)"
                            :key="m.id"
                            :value="m.id"
                        >
                            {{ m.name }} ({{ m.email }})
                        </option>
                    </select>
                </div>
                <div class="modal-footer border-top px-4 py-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill" @click="showTransferModal = false">Cancelar</button>
                    <button type="button" class="btn btn-warning text-dark fw-semibold rounded-pill px-4" :disabled="!selectedLeaderId" @click="transferLeadership">
                        Confirmar
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
