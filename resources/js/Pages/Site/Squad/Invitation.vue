<script setup>
import { Head, Link, router } from "@inertiajs/vue3";

const props = defineProps({
    token: {
        type: String,
        required: true,
    },
    invitation: {
        type: Object,
        default: null,
    },
    isValid: {
        type: Boolean,
        default: false,
    },
    isAuthenticated: {
        type: Boolean,
        default: false,
    },
});

const accept = () => {
    router.post(route("squad.invitations.accept", props.token));
};

const decline = () => {
    router.post(route("squad.invitations.decline", props.token));
};
</script>

<template>
    <Head title="Convite de Squad · Motirõ" />

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="sg-card sg-card--accent-top p-4 p-md-5 text-center shadow-sm">
                    <template v-if="isValid && invitation">
                        <div class="sg-emblem mx-auto mb-4">
                            <font-awesome-icon :icon="['fas', 'people-group']" />
                        </div>
                        <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-2 mb-3 font-tech">
                            Convite Oficial de Squad
                        </span>
                        <h1 class="h3 fw-bold text-dark mb-2">{{ invitation.squad?.name }}</h1>
                        <p class="text-secondary mb-4">
                            O líder <strong>{{ invitation.inviter?.name }}</strong> convidou você para competir junto neste squad no Motirõ.
                        </p>

                        <div v-if="isAuthenticated" class="d-flex justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="decline">
                                Recusar
                            </button>
                            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm" @click="accept">
                                Aceitar e Entrar no Squad
                            </button>
                        </div>

                        <div v-else>
                            <Link :href="route('participant.login')" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                Fazer login para responder
                            </Link>
                        </div>
                    </template>

                    <template v-else>
                        <div class="icon-bubble icon-bubble--xl bg-light text-muted mx-auto mb-3">
                            <font-awesome-icon :icon="['fas', 'envelope-open']" class="fs-3" />
                        </div>
                        <h2 class="h4 fw-bold text-dark mb-2">Convite indisponível</h2>
                        <p class="text-muted mb-4">Este link de convite já foi utilizado, cancelado ou expirou.</p>
                        <Link :href="route('home')" class="btn btn-outline-primary rounded-pill px-4">
                            Voltar para o início
                        </Link>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
