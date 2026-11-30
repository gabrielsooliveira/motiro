<script setup>
import { Head, router } from "@inertiajs/vue3";
import { ref } from "vue";
import HackathonDiscoveryCard from "@/js/Components/Hackathon/HackathonDiscoveryCard.vue";

const props = defineProps({
    hackathons: {
        type: Object,
        default: () => ({ data: [] }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const searchQuery = ref(props.filters?.search || "");

const handleSearch = () => {
    router.get(
        route("hackathon.index"),
        { search: searchQuery.value },
        { preserveState: true, preserveScroll: true }
    );
};

const onRegister = (hackathon) => {
    router.visit(route("hackathon.show", hackathon.slug || hackathon.id));
};
</script>

<template>
    <Head>
        <title>Explorar Hackathons</title>
    </Head>

    <div class="container py-4 py-lg-5">
        <div class="row align-items-center gy-4 mb-5 pb-3 border-bottom border-light-subtle">
            <div class="col-12 col-md-6 col-lg-6">
                <div class="eyebrow-tag mb-2">
                    <span class="eyebrow-dot"></span>
                    <span>Desafios Abertos</span>
                </div>
                <h1 class="fw-bold mb-2 h2 text-dark">Explorar Hackathons</h1>
                <p class="text-secondary mb-0 fs-6">Descubra desafios de inovação aberta, monte sua equipe e desenvolva soluções com impacto real.</p>
            </div>
            <div class="col-12 col-md-6 col-lg-6">
                <form @submit.prevent="handleSearch" class="ps-lg-3">
                    <div class="input-group shadow-sm rounded-pill overflow-hidden border border-light-subtle bg-white">
                        <span class="input-group-text bg-white border-0 ps-3 text-muted">
                            <font-awesome-icon :icon="['fas', 'magnifying-glass']" />
                        </span>
                        <input 
                            v-model="searchQuery"
                            class="form-control py-2 px-2 fs-7 border-0 shadow-none" 
                            type="search" 
                            placeholder="Buscar por tema, tecnologia ou organização..." 
                            aria-label="Pesquisar Hackathons"
                        >
                        <button class="btn btn-primary px-4 font-tech fw-semibold" type="submit" aria-label="Pesquisar">
                            Buscar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div v-if="!hackathons.data || hackathons.data.length === 0" class="empty-state my-5 text-center py-5">
            <div class="empty-state-icon mb-3">
                <font-awesome-icon :icon="['fas', 'folder-open']" class="fs-1 text-muted opacity-50" />
            </div>
            <h5 class="fw-bold text-dark">Nenhum Hackathon Encontrado</h5>
            <p class="text-muted small">Não há hackathons disponíveis com os filtros selecionados ou ainda não foram criados.</p>
        </div>

        <div v-else class="row g-4 mt-2">
            <div v-for="hack in hackathons.data" :key="hack.id" class="col-12 col-md-6 col-lg-4">
                <HackathonDiscoveryCard :hackathon="hack" @register="onRegister" />
            </div>
        </div>
    </div>
</template>
