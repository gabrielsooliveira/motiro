<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";

const props = defineProps({
    organizations: {
        type: Array,
        required: true,
    },
    activeOrganization: {
        type: Object,
        required: true,
    },
});

const currentStep = ref(1);
const stepValidationErrors = ref({});

const formatLocalDate = (date) => {
    const pad = (n) => String(n).padStart(2, "0");
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
};

const defaultStages = [
    {
        name: "Inscrições e Formação de Equipes",
        description: "Período para cadastro de participantes, formação ou adesão a equipes.",
        start_date: formatLocalDate(new Date()),
        end_date: formatLocalDate(new Date(Date.now() + 10 * 86400000)),
        allowed_actions: ["team_register"],
        order: 1,
    },
    {
        name: "Desenvolvimento e Mentorias",
        description: "Fase de ideação, prototipagem e desenvolvimento da solução com suporte de mentores.",
        start_date: formatLocalDate(new Date(Date.now() + 10 * 86400000)),
        end_date: formatLocalDate(new Date(Date.now() + 13 * 86400000)),
        allowed_actions: [],
        order: 2,
    },
    {
        name: "Submissão Final de Projetos",
        description: "Prazo limite para envio do repositório, link do pitch e documentação do projeto.",
        start_date: formatLocalDate(new Date(Date.now() + 13 * 86400000)),
        end_date: formatLocalDate(new Date(Date.now() + 14 * 86400000)),
        allowed_actions: ["project_submit"],
        order: 3,
    },
    {
        name: "Avaliação da Banca Julgadora",
        description: "Período em que os juízes avaliam os projetos com base nos critérios estabelecidos.",
        start_date: formatLocalDate(new Date(Date.now() + 14 * 86400000)),
        end_date: formatLocalDate(new Date(Date.now() + 16 * 86400000)),
        allowed_actions: ["judging"],
        order: 4,
    },
    {
        name: "Resultado e Premiação",
        description: "Divulgação do ranking oficial, vencedores e entrega das premiações.",
        start_date: formatLocalDate(new Date(Date.now() + 17 * 86400000)),
        end_date: formatLocalDate(new Date(Date.now() + 17 * 86400000)),
        allowed_actions: [],
        order: 5,
    },
];

const defaultCriteria = [
    {
        name: "Inovação e Criatividade",
        description: "Originalidade da proposta e abordagem não convencional para resolver o problema.",
        weight: 30,
        min_score: 0,
        max_score: 10,
        order: 1,
    },
    {
        name: "Qualidade Técnica e Execução",
        description: "Arquitetura, funcionamento do código ou protótipo funcional demonstrado.",
        weight: 25,
        min_score: 0,
        max_score: 10,
        order: 2,
    },
    {
        name: "Impacto e Viabilidade",
        description: "Potencial real de mercado, escalabilidade e valor gerado para os usuários.",
        weight: 25,
        min_score: 0,
        max_score: 10,
        order: 3,
    },
    {
        name: "Design e Experiência do Usuário (UX/UI)",
        description: "Clareza, facilidade de uso, navegabilidade e refinamento visual da interface.",
        weight: 10,
        min_score: 0,
        max_score: 10,
        order: 4,
    },
    {
        name: "Apresentação e Pitch",
        description: "Capacidade de sintetizar o problema, demonstrar a solução e defender os diferenciais.",
        weight: 10,
        min_score: 0,
        max_score: 10,
        order: 5,
    },
];

const defaultPrizes = [
    {
        title: "1º Lugar (Campeão Geral)",
        amount: "R$ 20.000,00",
        description: "Troféu oficial, premiação em dinheiro e mentoria exclusiva com executivos e investidores.",
    },
    {
        title: "2º Lugar (Vice-Campeão)",
        amount: "R$ 10.000,00",
        description: "Medalhas de honra, premiação em dinheiro e acesso à rede de incubação.",
    },
    {
        title: "3º Lugar",
        amount: "R$ 5.000,00",
        description: "Medalhas de participação e premiação em dinheiro.",
    },
];

const defaultChallenges = [
    {
        title: "Inovação e Soluções Digitais",
        problem: "Muitos cidadãos e empresas enfrentam gargalos de produtividade e integração em serviços cotidianos por falta de ferramentas digitais acessíveis.",
        objective: "Desenvolver soluções e plataformas tecnológicas que simplifiquem fluxos, ampliem a conectividade e gerem valor mensurável.",
        context: "A transformação digital sustentável é indispensável para elevar a eficiência operacional e a inclusão social.",
        expected_results: "Protótipo funcional ou MVP demonstrando viabilidade técnica, código limpo e experiência de usuário fluida.",
        requirements: "Aderência a padrões de segurança, documentação da arquitetura e demonstração prática da proposta.",
        technologies_text: "IA, Fullstack, Mobile, Cloud",
        order: 1,
    },
];

const form = useForm({
    organization_id: props.activeOrganization?.id || props.organizations[0]?.id || "",
    title: "",
    description: "",
    category: "",
    modality: "online",
    location: "",
    external_website: "",
    contact_email: "",
    contact_phone: "",
    livestream_url: "",
    status: "registration",
    start_date: formatLocalDate(new Date()),
    end_date: formatLocalDate(new Date(Date.now() + 17 * 86400000)),
    registration_start_date: formatLocalDate(new Date()),
    registration_end_date: formatLocalDate(new Date(Date.now() + 10 * 86400000)),
    registration_type: "individual_or_team",
    team_formation_mode: "by_participants",
    team_leader_required: true,
    allow_team_creation: true,
    allow_team_invites: true,
    allow_team_requests: true,
    allow_org_team_management: true,
    team_formation_deadline: formatLocalDate(new Date(Date.now() + 10 * 86400000)),
    team_management_deadline: formatLocalDate(new Date(Date.now() + 12 * 86400000)),
    min_team_members: 1,
    max_team_members: 5,
    max_teams: 50,
    max_participants: 250,
    rules: "",
    total_prize_pool: "R$ 35.000,00",
    prizes: JSON.parse(JSON.stringify(defaultPrizes)),
    prize_details: "Os prêmios serão pagos diretamente às equipes vencedoras em até 30 dias após o encerramento do evento.",
    challenges: JSON.parse(JSON.stringify(defaultChallenges)),
    stages: JSON.parse(JSON.stringify(defaultStages)),
    criteria: JSON.parse(JSON.stringify(defaultCriteria)),
});

const totalWeight = computed(() => {
    return form.criteria.reduce((sum, item) => sum + (parseFloat(item.weight) || 0), 0);
});

const isWeightBalanced = computed(() => {
    return Math.abs(totalWeight.value - 100) < 0.01;
});

const statusOptions = [
    {
        value: "registration",
        label: "Inscrições Abertas",
        badge: "bg-success text-white",
        desc: "O hackathon é publicado imediatamente e aparece no catálogo de hackathons abertos para os participantes se inscreverem.",
    },
    {
        value: "published",
        label: "Publicado (Em Breve)",
        badge: "bg-info text-dark",
        desc: "Visível no catálogo para divulgação. A abertura de inscrições seguirá os prazos configurados no cronograma.",
    },
    {
        value: "draft",
        label: "Rascunho",
        badge: "bg-secondary text-white",
        desc: "Oculto dos participantes e do catálogo público. Visível apenas para a instituição organizadora.",
    },
];

const categorySuggestions = [
    "Inteligência Artificial & Machine Learning",
    "Fintech & Meios de Pagamento",
    "Saúde & Biotecnologia (HealthTech)",
    "Sustentabilidade & ESG",
    "Educação & Aprendizagem (EdTech)",
    "Cidades Inteligentes & Mobilidade",
    "Inovação Aberta & Geral",
];

const addPrize = () => {
    form.prizes.push({
        title: `Prêmio Especial ${form.prizes.length + 1}`,
        amount: "",
        description: "",
    });
};

const removePrize = (index) => {
    if (form.prizes.length <= 1) return;
    form.prizes.splice(index, 1);
};

const addChallenge = () => {
    const nextOrder = form.challenges.length + 1;
    form.challenges.push({
        title: `Desafio ${nextOrder}`,
        problem: "",
        objective: "",
        context: "",
        expected_results: "",
        requirements: "",
        technologies_text: "",
        order: nextOrder,
    });
};

const removeChallenge = (index) => {
    form.challenges.splice(index, 1);
    form.challenges.forEach((ch, idx) => {
        ch.order = idx + 1;
    });
};

const addStage = () => {
    const nextOrder = form.stages.length + 1;
    form.stages.push({
        name: `Nova Etapa ${nextOrder}`,
        description: "",
        start_date: form.end_date || formatLocalDate(new Date()),
        end_date: form.end_date || formatLocalDate(new Date(Date.now() + 86400000)),
        allowed_actions: [],
        order: nextOrder,
    });
};

const removeStage = (index) => {
    if (form.stages.length <= 1) return;
    form.stages.splice(index, 1);
    form.stages.forEach((s, idx) => {
        s.order = idx + 1;
    });
};

const toggleStageAction = (stage, actionKey) => {
    if (!stage.allowed_actions) {
        stage.allowed_actions = [];
    }
    const idx = stage.allowed_actions.indexOf(actionKey);
    if (idx > -1) {
        stage.allowed_actions.splice(idx, 1);
    } else {
        stage.allowed_actions.push(actionKey);
    }
};

const addCriterion = () => {
    const nextOrder = form.criteria.length + 1;
    form.criteria.push({
        name: `Critério ${nextOrder}`,
        description: "",
        weight: 10,
        min_score: 0,
        max_score: 10,
        order: nextOrder,
    });
};

const removeCriterion = (index) => {
    if (form.criteria.length <= 1) return;
    form.criteria.splice(index, 1);
    form.criteria.forEach((c, idx) => {
        c.order = idx + 1;
    });
};

const validateStep = (step) => {
    const errors = {};

    if (step === 1) {
        if (!form.organization_id) {
            errors.organization_id = "Selecione a instituição promotora.";
        }
        if (!form.title || form.title.trim().length < 3) {
            errors.title = "O título do evento deve ter no mínimo 3 caracteres.";
        }
        if (!form.modality) {
            errors.modality = "Selecione a modalidade do hackathon.";
        }
        if ((form.modality === "presential" || form.modality === "hybrid") && !form.location?.trim()) {
            errors.location = "Informe o endereço ou local físico para eventos presenciais ou híbridos.";
        }
        if (form.start_date && form.end_date && new Date(form.end_date) < new Date(form.start_date)) {
            errors.end_date = "A data final do evento não pode ser anterior à data de início.";
        }
        if (form.registration_start_date && form.registration_end_date && new Date(form.registration_end_date) < new Date(form.registration_start_date)) {
            errors.registration_end_date = "O encerramento das inscrições não pode ser anterior à abertura.";
        }
    } else if (step === 2) {
        // Premiação é opcional, mas se informou prêmio sem título gera aviso
        form.prizes.forEach((pz, idx) => {
            if (!pz.title || pz.title.trim().length === 0) {
                errors[`prize_${idx}_title`] = `Informe o título do prêmio ${idx + 1}.`;
            }
        });
    } else if (step === 3) {
        // Desafios
        form.challenges.forEach((ch, idx) => {
            if (!ch.title || ch.title.trim().length === 0) {
                errors[`challenge_${idx}_title`] = `Informe o título do desafio ${idx + 1}.`;
            }
        });
    } else if (step === 4) {
        // Regras & Equipes
        if (parseInt(form.min_team_members, 10) < 1) {
            errors.min_team_members = "O número mínimo de membros deve ser pelo menos 1.";
        }
        if (parseInt(form.max_team_members, 10) < parseInt(form.min_team_members, 10)) {
            errors.max_team_members = "O número máximo de membros deve ser maior ou igual ao mínimo.";
        }
    } else if (step === 5) {
        // Cronograma & Avaliação
        if (!form.stages || form.stages.length === 0) {
            errors.stages = "Adicione pelo menos uma etapa no cronograma do hackathon.";
        } else {
            form.stages.forEach((stage, idx) => {
                if (!stage.name || stage.name.trim().length === 0) {
                    errors[`stage_${idx}_name`] = `Informe o nome da etapa ${idx + 1}.`;
                }
                if (!stage.start_date) {
                    errors[`stage_${idx}_start`] = `Informe a data de início da etapa ${idx + 1}.`;
                }
                if (!stage.end_date) {
                    errors[`stage_${idx}_end`] = `Informe a data de término da etapa ${idx + 1}.`;
                }
            });
        }

        if (!form.criteria || form.criteria.length === 0) {
            errors.criteria = "Adicione pelo menos um critério de avaliação.";
        } else {
            form.criteria.forEach((crit, idx) => {
                if (!crit.name || crit.name.trim().length === 0) {
                    errors[`crit_${idx}_name`] = `Informe o nome do critério ${idx + 1}.`;
                }
                if (parseFloat(crit.weight) <= 0 || isNaN(parseFloat(crit.weight))) {
                    errors[`crit_${idx}_weight`] = `O peso do critério ${idx + 1} deve ser maior que 0%.`;
                }
            });

            if (!isWeightBalanced.value) {
                errors.total_weight = `A soma dos pesos deve totalizar exatamente 100% (atual: ${totalWeight.value.toFixed(1)}%).`;
            }
        }
    }

    stepValidationErrors.value = errors;
    return Object.keys(errors).length === 0;
};

const nextStep = () => {
    if (validateStep(currentStep.value)) {
        if (currentStep.value < 6) {
            currentStep.value++;
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    }
};

const prevStep = () => {
    stepValidationErrors.value = {};
    if (currentStep.value > 1) {
        currentStep.value--;
        window.scrollTo({ top: 0, behavior: "smooth" });
    }
};

const goToStep = (step) => {
    if (step < currentStep.value) {
        stepValidationErrors.value = {};
        currentStep.value = step;
        window.scrollTo({ top: 0, behavior: "smooth" });
    } else if (step > currentStep.value) {
        if (validateStep(currentStep.value)) {
            currentStep.value = step;
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    }
};

const submit = (statusOverride = null) => {
    if (statusOverride) {
        form.status = statusOverride;
    }

    // Validate all previous steps
    for (let s = 1; s <= 5; s++) {
        if (!validateStep(s)) {
            currentStep.value = s;
            window.scrollTo({ top: 0, behavior: "smooth" });
            return;
        }
    }

    // Process technologies array for challenges
    const processedForm = form.transform((data) => ({
        ...data,
        challenges: data.challenges.map((ch) => ({
            ...ch,
            technologies: ch.technologies_text
                ? ch.technologies_text.split(",").map((t) => t.trim()).filter(Boolean)
                : [],
        })),
    }));

    processedForm.post(route("hackathon.manage.store"));
};

const formatDate = (isoStr) => {
    if (!isoStr) return "Não informado";
    const d = new Date(isoStr);
    return isNaN(d) ? isoStr : d.toLocaleString("pt-BR", { dateStyle: "short", timeStyle: "short" });
};
</script>

<template>
    <Head title="Criar Novo Hackathon" />

    <div class="container-fluid py-2">
        <!-- Cabeçalho Superior -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 pb-3 border-bottom">
            <div>
                <Link
                    :href="route('organization.dashboard')"
                    class="btn btn-outline-secondary btn-sm mb-2 d-inline-flex align-items-center gap-2"
                >
                    <font-awesome-icon :icon="['fas', 'arrow-left']" />
                    <span>Voltar ao Painel</span>
                </Link>
                <h1 class="h3 fw-bold text-dark mb-0">Cadastro e Configuração de Hackathon</h1>
                <p class="text-muted small mb-0 mt-1">
                    Configure os dados gerais, premiação, desafios, regras de equipes, cronograma e avaliação.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-semibold">
                    Etapa {{ currentStep }} de 6
                </span>
            </div>
        </div>

        <!-- Indicador de Progresso (Wizard Tabs) -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 1 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(1)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 1 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">1</span>
                        <span class="fw-semibold">1. Dados Gerais</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 2 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(2)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 2 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">2</span>
                        <span class="fw-semibold">2. Premiação</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 3 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(3)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 3 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">3</span>
                        <span class="fw-semibold">3. Desafios</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 4 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(4)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 4 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">4</span>
                        <span class="fw-semibold">4. Regras & Equipes</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 5 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(5)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 5 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">5</span>
                        <span class="fw-semibold">5. Cronograma & Avaliação</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-2 border"
                        :class="currentStep === 6 ? 'btn-primary text-white border-primary shadow-sm' : 'btn-light text-secondary border-light-subtle'"
                        @click="goToStep(6)"
                    >
                        <span class="badge rounded-circle p-2 d-flex align-items-center justify-content-center" :class="currentStep === 6 ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-dark'">6</span>
                        <span class="fw-semibold">6. Revisão & Envio</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Alerta de Erro de Validação Geral -->
        <div v-if="Object.keys(stepValidationErrors).length > 0" class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3">
            <font-awesome-icon :icon="['fas', 'triangle-exclamation']" class="fs-4 text-danger" />
            <div>
                <strong class="d-block">Por favor, revise os campos pendentes desta etapa:</strong>
                <ul class="mb-0 ps-3 small">
                    <li v-for="(errMsg, errKey) in stepValidationErrors" :key="errKey">
                        {{ errMsg }}
                    </li>
                </ul>
            </div>
        </div>

        <!-- Formulário Geral -->
        <form @submit.prevent="submit()">
            <!-- ========================================== -->
            <!-- ETAPA 1: Informações Básicas & Modalidade -->
            <!-- ========================================== -->
            <div v-show="currentStep === 1" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="border-bottom pb-3 mb-4">
                    <h5 class="fw-bold text-dark mb-1">Informações Básicas do Evento</h5>
                    <p class="text-muted small mb-0">Preencha o título, instituição promotora, modalidade e datas globais.</p>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Instituição Promotora *</label>
                        <select v-model="form.organization_id" class="form-select" :class="{ 'is-invalid': stepValidationErrors.organization_id || form.errors.organization_id }" required>
                            <option v-for="org in organizations" :key="org.id" :value="org.id">
                                {{ org.name }}
                            </option>
                        </select>
                        <div v-if="stepValidationErrors.organization_id || form.errors.organization_id" class="text-danger small mt-1">
                            {{ stepValidationErrors.organization_id || form.errors.organization_id }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Título do Hackathon *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': stepValidationErrors.title || form.errors.title }"
                            placeholder="ex: Hackathon Nacional de Inovação & Inteligência Artificial 2026"
                            required
                        />
                        <div v-if="stepValidationErrors.title || form.errors.title" class="text-danger small mt-1">
                            {{ stepValidationErrors.title || form.errors.title }}
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Categoria Principal</label>
                        <input
                            v-model="form.category"
                            type="text"
                            class="form-control"
                            list="categoryList"
                            placeholder="ex: Inteligência Artificial, FinTech, Saúde"
                        />
                        <datalist id="categoryList">
                            <option v-for="cat in categorySuggestions" :key="cat" :value="cat" />
                        </datalist>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Modalidade de Participação *</label>
                        <div class="d-flex gap-2">
                            <button
                                type="button"
                                class="btn flex-fill py-2 d-flex flex-column align-items-center gap-1 border"
                                :class="form.modality === 'online' ? 'btn-primary text-white border-primary' : 'btn-light text-dark'"
                                @click="form.modality = 'online'"
                            >
                                <font-awesome-icon :icon="['fas', 'globe']" />
                                <span class="small fw-semibold">Online (Remoto)</span>
                            </button>
                            <button
                                type="button"
                                class="btn flex-fill py-2 d-flex flex-column align-items-center gap-1 border"
                                :class="form.modality === 'presential' ? 'btn-primary text-white border-primary' : 'btn-light text-dark'"
                                @click="form.modality = 'presential'"
                            >
                                <font-awesome-icon :icon="['fas', 'location-dot']" />
                                <span class="small fw-semibold">Presencial</span>
                            </button>
                            <button
                                type="button"
                                class="btn flex-fill py-2 d-flex flex-column align-items-center gap-1 border"
                                :class="form.modality === 'hybrid' ? 'btn-primary text-white border-primary' : 'btn-light text-dark'"
                                @click="form.modality = 'hybrid'"
                            >
                                <font-awesome-icon :icon="['fas', 'laptop-house']" />
                                <span class="small fw-semibold">Híbrido</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="form.modality === 'presential' || form.modality === 'hybrid'" class="mb-3">
                    <label class="form-label fw-semibold">Endereço / Local Físico do Evento *</label>
                    <input
                        v-model="form.location"
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': stepValidationErrors.location || form.errors.location }"
                        placeholder="ex: Centro de Convenções Tecnológicas - Av. Paulista, 1000 - São Paulo, SP"
                    />
                    <div v-if="stepValidationErrors.location || form.errors.location" class="text-danger small mt-1">
                        {{ stepValidationErrors.location || form.errors.location }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Descrição Geral do Hackathon</label>
                    <textarea
                        v-model="form.description"
                        class="form-control"
                        rows="4"
                        placeholder="Apresente o objetivo do evento, temas prioritários, expectativas para as soluções e orientações gerais aos competidores..."
                    ></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Data e Hora de Início do Evento</label>
                        <input v-model="form.start_date" type="datetime-local" class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Data e Hora de Encerramento do Evento</label>
                        <input
                            v-model="form.end_date"
                            type="datetime-local"
                            class="form-control"
                            :class="{ 'is-invalid': stepValidationErrors.end_date || form.errors.end_date }"
                        />
                        <div v-if="stepValidationErrors.end_date || form.errors.end_date" class="text-danger small mt-1">
                            {{ stepValidationErrors.end_date || form.errors.end_date }}
                        </div>
                    </div>
                </div>

                <!-- Links e Contatos -->
                <div class="border-top pt-3 mt-4">
                    <h6 class="fw-bold text-dark mb-3">Canais de Contato e Links Oficiais</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Website Oficial do Evento</label>
                            <input v-model="form.external_website" type="url" class="form-control" placeholder="https://hackathon.exemplo.com.br" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Link da Transmissão / Plataforma (YouTube, Discord, Meet)</label>
                            <input v-model="form.livestream_url" type="url" class="form-control" placeholder="https://youtube.com/live/... ou Discord" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">E-mail de Suporte / Dúvidas</label>
                            <input v-model="form.contact_email" type="email" class="form-control" placeholder="suporte@hackathon.com" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Telefone / WhatsApp de Contato</label>
                            <input v-model="form.contact_phone" type="text" class="form-control" placeholder="(11) 99999-9999" />
                        </div>
                    </div>
                </div>

                <!-- Status Inicial de Publicação -->
                <div class="border-top pt-3 mt-4">
                    <h6 class="fw-bold text-dark mb-3">Status de Lançamento Inicial</h6>
                    <div class="row g-3">
                        <div v-for="st in statusOptions" :key="st.value" class="col-md-4">
                            <div
                                class="border rounded-4 p-3 h-100"
                                :class="form.status === st.value ? 'border-primary bg-primary bg-opacity-10 shadow-sm' : 'border-light-subtle bg-light bg-opacity-25'"
                                style="cursor: pointer;"
                                @click="form.status = st.value"
                            >
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge" :class="st.badge">{{ st.label }}</span>
                                    <input type="radio" :value="st.value" v-model="form.status" class="form-check-input" />
                                </div>
                                <p class="small text-muted mb-0">{{ st.desc }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- ETAPA 2: Premiação Oficial do Hackathon    -->
            <!-- ========================================== -->
            <div v-show="currentStep === 2" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Premiação do Hackathon</h5>
                        <p class="text-muted small mb-0">
                            A premiação pertence ao evento como um todo. Configure a premiação global, categorias e critérios de entrega.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-2 rounded-pill px-3"
                        @click="addPrize"
                    >
                        <font-awesome-icon :icon="['fas', 'plus']" />
                        <span>Adicionar Prêmio</span>
                    </button>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Valor Total da Premiação (Pool Global)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <font-awesome-icon :icon="['fas', 'trophy']" class="text-warning" />
                            </span>
                            <input
                                v-model="form.total_prize_pool"
                                type="text"
                                class="form-control"
                                placeholder="ex: R$ 50.000,00 ou R$ 100.000 em prêmios e créditos"
                            />
                        </div>
                        <span class="text-muted small">Valor total acumulado que será divulgado no banner e na página do evento.</span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Diretrizes de Pagamento / Regras de Premiação</label>
                        <textarea
                            v-model="form.prize_details"
                            class="form-control"
                            rows="2"
                            placeholder="Informações sobre prazo de pagamento, divisão entre membros, impostos ou condições de resgate..."
                        ></textarea>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-3">Distribuição das Categorias de Premiação</h6>
                <div class="d-flex flex-column gap-3">
                    <div
                        v-for="(pz, idx) in form.prizes"
                        :key="idx"
                        class="border rounded-4 p-3 bg-light bg-opacity-25"
                    >
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold px-2 py-1">
                                <font-awesome-icon :icon="['fas', 'award']" class="me-1" />
                                Categoria #{{ idx + 1 }}
                            </span>
                            <button
                                v-if="form.prizes.length > 1"
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill d-flex align-items-center gap-1"
                                @click="removePrize(idx)"
                            >
                                <font-awesome-icon :icon="['fas', 'trash-can']" />
                                <span class="small">Remover</span>
                            </button>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small">Título da Colocação / Prêmio *</label>
                                <input
                                    v-model="pz.title"
                                    type="text"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': stepValidationErrors[`prize_${idx}_title`] }"
                                    placeholder="ex: 1º Lugar, Melhor Pitch, Menção ESG"
                                    required
                                />
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Valor / Benefício</label>
                                <input
                                    v-model="pz.amount"
                                    type="text"
                                    class="form-control form-control-sm"
                                    placeholder="ex: R$ 20.000,00 ou Viagem"
                                />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Descrição dos Benefícios</label>
                                <input
                                    v-model="pz.description"
                                    type="text"
                                    class="form-control form-control-sm"
                                    placeholder="ex: Troféu + Aceleração de 6 meses"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- ETAPA 3: Desafios do Hackathon             -->
            <!-- ========================================== -->
            <div v-show="currentStep === 3" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Desafios e Trilhas da Competição</h5>
                        <p class="text-muted small mb-0">
                            Apresente os problemas, objetivos e oportunidades que os participantes deverão investigar e solucionar.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-2 rounded-pill px-3"
                        @click="addChallenge"
                    >
                        <font-awesome-icon :icon="['fas', 'plus']" />
                        <span>Adicionar Desafio</span>
                    </button>
                </div>

                <div v-if="form.challenges.length === 0" class="text-center py-5 text-muted border rounded-4 bg-light bg-opacity-25">
                    <font-awesome-icon :icon="['fas', 'bullseye']" class="fs-1 text-muted opacity-50 mb-2" />
                    <p class="mb-1 fw-semibold">Nenhum desafio adicionado ainda.</p>
                    <p class="small text-muted mb-3">Você pode cadastrar desafios agora para orientar os participantes ou adicionar mais tarde no painel.</p>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" @click="addChallenge">
                        Adicionar Primeiro Desafio
                    </button>
                </div>

                <div v-else class="d-flex flex-column gap-4">
                    <div
                        v-for="(ch, idx) in form.challenges"
                        :key="idx"
                        class="border rounded-4 p-3 p-md-4 bg-light bg-opacity-25"
                    >
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <span class="badge bg-primary px-3 py-2 rounded-pill small fw-semibold">
                                <font-awesome-icon :icon="['fas', 'bullseye']" class="me-1" />
                                Desafio #{{ idx + 1 }}: {{ ch.title || 'Sem título' }}
                            </span>
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill d-flex align-items-center gap-1"
                                @click="removeChallenge(idx)"
                            >
                                <font-awesome-icon :icon="['fas', 'trash-can']" />
                                <span class="small">Remover</span>
                            </button>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Título do Desafio *</label>
                                <input
                                    v-model="ch.title"
                                    type="text"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': stepValidationErrors[`challenge_${idx}_title`] }"
                                    placeholder="ex: Mobilidade Urbana Inteligente e Acessível"
                                    required
                                />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Tecnologias / Temas Relacionados</label>
                                <input
                                    v-model="ch.technologies_text"
                                    type="text"
                                    class="form-control form-control-sm"
                                    placeholder="ex: IA, IoT, Mobile, Dados Abertos"
                                />
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Descrição do Problema ou Oportunidade</label>
                                <textarea
                                    v-model="ch.problem"
                                    class="form-control form-control-sm"
                                    rows="3"
                                    placeholder="Explique a dor, dificuldade ou oportunidade que os competidores precisam atacar..."
                                ></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Objetivo a Alcançar</label>
                                <textarea
                                    v-model="ch.objective"
                                    class="form-control form-control-sm"
                                    rows="3"
                                    placeholder="Qual é a missão central e impacto esperado das soluções desenvolvidas..."
                                ></textarea>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Contexto e Justificativa</label>
                                <textarea
                                    v-model="ch.context"
                                    class="form-control form-control-sm"
                                    rows="2"
                                    placeholder="Por que esse problema é prioritário agora..."
                                ></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Resultados Esperados</label>
                                <textarea
                                    v-model="ch.expected_results"
                                    class="form-control form-control-sm"
                                    rows="2"
                                    placeholder="O que deve ser entregue: protótipo, código, pitch..."
                                ></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Requisitos / Restrições Específicas</label>
                                <textarea
                                    v-model="ch.requirements"
                                    class="form-control form-control-sm"
                                    rows="2"
                                    placeholder="APIs obrigatórias, formatos ou regras específicas deste desafio..."
                                ></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- ETAPA 4: Regras & Formação de Equipes      -->
            <!-- ========================================== -->
            <div v-show="currentStep === 4" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="border-bottom pb-3 mb-4">
                    <h5 class="fw-bold text-dark mb-1">Regras de Participação e Formação de Equipes</h5>
                    <p class="text-muted small mb-0">Defina se a participação é individual ou em time, limites de membros e vagas.</p>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tipo de Inscrição *</label>
                        <select v-model="form.registration_type" class="form-select">
                            <option value="individual_or_team">Individual ou em Equipe (Flexível)</option>
                            <option value="team_only">Apenas em Equipe (Obrigatório time formado)</option>
                            <option value="individual">Apenas Individual (Sem equipes)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Modo de Formação de Equipes *</label>
                        <select v-model="form.team_formation_mode" class="form-select">
                            <option value="by_participants">Pelos Participantes (Livre escolha e convites)</option>
                            <option value="by_organization">Pela Organização (Montadas pela coordenação)</option>
                            <option value="both">Ambos (Participantes formam e organização aloca)</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Mínimo de Membros / Equipe *</label>
                        <input
                            v-model.number="form.min_team_members"
                            type="number"
                            min="1"
                            class="form-control"
                            :class="{ 'is-invalid': stepValidationErrors.min_team_members || form.errors.min_team_members }"
                        />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Máximo de Membros / Equipe *</label>
                        <input
                            v-model.number="form.max_team_members"
                            type="number"
                            :min="form.min_team_members || 1"
                            class="form-control"
                            :class="{ 'is-invalid': stepValidationErrors.max_team_members || form.errors.max_team_members }"
                        />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Limite Máximo de Equipes</label>
                        <input
                            v-model.number="form.max_teams"
                            type="number"
                            min="1"
                            class="form-control"
                            placeholder="ex: 50 (Opcional)"
                        />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Limite Máximo de Inscritos</label>
                        <input
                            v-model.number="form.max_participants"
                            type="number"
                            min="1"
                            class="form-control"
                            placeholder="ex: 250 (Opcional)"
                        />
                    </div>
                </div>

                <!-- Período de Inscrições e Prazos de Equipes -->
                <div class="row g-3 mb-3 border-top pt-3 mt-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Início das Inscrições</label>
                        <input v-model="form.registration_start_date" type="datetime-local" class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Encerramento das Inscrições</label>
                        <input
                            v-model="form.registration_end_date"
                            type="datetime-local"
                            class="form-control"
                            :class="{ 'is-invalid': stepValidationErrors.registration_end_date || form.errors.registration_end_date }"
                        />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Prazo Limite para Formação de Equipes</label>
                        <input v-model="form.team_formation_deadline" type="datetime-local" class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Prazo Limite para Trocas / Convites</label>
                        <input v-model="form.team_management_deadline" type="datetime-local" class="form-control" />
                    </div>
                </div>

                <!-- Toggles de Permissões das Equipes -->
                <div class="border-top pt-3 mt-4">
                    <h6 class="fw-bold text-dark mb-3">Políticas e Ações das Equipes</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch p-3 border rounded-3 bg-light bg-opacity-25">
                                <input v-model="form.team_leader_required" class="form-check-input ms-0 me-3" type="checkbox" id="leaderReq" />
                                <label class="form-check-label fw-semibold" for="leaderReq">Exigir Líder de Equipe</label>
                                <p class="small text-muted mb-0 mt-1">Cada time precisa indicar um capitão responsável pela submissão do projeto.</p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch p-3 border rounded-3 bg-light bg-opacity-25">
                                <input v-model="form.allow_team_creation" class="form-check-input ms-0 me-3" type="checkbox" id="allowCreate" />
                                <label class="form-check-label fw-semibold" for="allowCreate">Permitir Criação de Equipes</label>
                                <p class="small text-muted mb-0 mt-1">Competidores têm autonomia para fundar novos times dentro do evento.</p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch p-3 border rounded-3 bg-light bg-opacity-25">
                                <input v-model="form.allow_team_invites" class="form-check-input ms-0 me-3" type="checkbox" id="allowInvites" />
                                <label class="form-check-label fw-semibold" for="allowInvites">Permitir Convites por E-mail</label>
                                <p class="small text-muted mb-0 mt-1">Líderes podem disparar convites para outros participantes inscritos.</p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch p-3 border rounded-3 bg-light bg-opacity-25">
                                <input v-model="form.allow_team_requests" class="form-check-input ms-0 me-3" type="checkbox" id="allowRequests" />
                                <label class="form-check-label fw-semibold" for="allowRequests">Permitir Solicitações de Entrada</label>
                                <p class="small text-muted mb-0 mt-1">Participantes sem time podem solicitar ingresso em equipes abertas.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Regulamento Oficial -->
                <div class="border-top pt-3 mt-4">
                    <label class="form-label fw-semibold">Regulamento Oficial / Diretrizes de Conduta</label>
                    <textarea
                        v-model="form.rules"
                        class="form-control"
                        rows="4"
                        placeholder="Insira as regras oficiais do hackathon, propriedade intelectual das soluções, penalidades e critérios de desclassificação..."
                    ></textarea>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- ETAPA 5: Cronograma & Avaliação            -->
            <!-- ========================================== -->
            <div v-show="currentStep === 5" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Cronograma de Fases e Prazos Limites</h5>
                        <p class="text-muted small mb-0">Configure as etapas da competição, prazos de entrega e critérios de avaliação.</p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-2 rounded-pill px-3"
                        @click="addStage"
                    >
                        <font-awesome-icon :icon="['fas', 'plus']" />
                        <span>Adicionar Etapa</span>
                    </button>
                </div>

                <!-- Fases -->
                <div class="d-flex flex-column gap-3 mb-5">
                    <div
                        v-for="(stage, idx) in form.stages"
                        :key="idx"
                        class="border rounded-4 p-3 p-md-4 bg-light bg-opacity-25"
                    >
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-primary px-3 py-2 rounded-pill small fw-semibold">
                                Etapa {{ idx + 1 }}: {{ stage.name || 'Nova Etapa' }}
                            </span>
                            <button
                                v-if="form.stages.length > 1"
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill d-flex align-items-center gap-1"
                                @click="removeStage(idx)"
                            >
                                <font-awesome-icon :icon="['fas', 'trash-can']" />
                                <span class="small">Remover</span>
                            </button>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nome da Etapa *</label>
                                <input
                                    v-model="stage.name"
                                    type="text"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': stepValidationErrors[`stage_${idx}_name`] }"
                                    placeholder="ex: Submissão Final de Projetos"
                                    required
                                />
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Data e Hora de Início *</label>
                                <input
                                    v-model="stage.start_date"
                                    type="datetime-local"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': stepValidationErrors[`stage_${idx}_start`] }"
                                    required
                                />
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Data e Hora de Término *</label>
                                <input
                                    v-model="stage.end_date"
                                    type="datetime-local"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': stepValidationErrors[`stage_${idx}_end`] }"
                                    required
                                />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Descrição e Instruções da Fase</label>
                            <input
                                v-model="stage.description"
                                type="text"
                                class="form-control form-control-sm"
                                placeholder="Descreva as orientações práticas para os participantes nesta etapa..."
                            />
                        </div>

                        <div>
                            <label class="form-label fw-semibold small d-block mb-1">Ações Habilitadas nesta Etapa</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill"
                                    :class="stage.allowed_actions?.includes('team_register') ? 'btn-primary text-white' : 'btn-outline-secondary'"
                                    @click="toggleStageAction(stage, 'team_register')"
                                >
                                    <font-awesome-icon :icon="['fas', 'users']" class="me-1" />
                                    <span>Inscrição / Formação de Times</span>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill"
                                    :class="stage.allowed_actions?.includes('project_submit') ? 'btn-primary text-white' : 'btn-outline-secondary'"
                                    @click="toggleStageAction(stage, 'project_submit')"
                                >
                                    <font-awesome-icon :icon="['fas', 'file-arrow-up']" class="me-1" />
                                    <span>Submissão de Projetos / Pitch</span>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill"
                                    :class="stage.allowed_actions?.includes('judging') ? 'btn-primary text-white' : 'btn-outline-secondary'"
                                    @click="toggleStageAction(stage, 'judging')"
                                >
                                    <font-awesome-icon :icon="['fas', 'gavel']" class="me-1" />
                                    <span>Avaliação dos Jurados</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Critérios de Avaliação -->
                <div class="border-top pt-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark mb-1">Critérios de Avaliação e Ponderação de Notas</h5>
                            <p class="text-muted small mb-0">A soma de todos os pesos percentuais deve totalizar exatamente 100%.</p>
                        </div>
                        <button
                            type="button"
                            class="btn btn-outline-primary btn-sm d-flex align-items-center gap-2 rounded-pill px-3"
                            @click="addCriterion"
                        >
                            <font-awesome-icon :icon="['fas', 'plus']" />
                            <span>Adicionar Critério</span>
                        </button>
                    </div>

                    <!-- Barra de Status dos Pesos -->
                    <div
                        class="p-3 rounded-4 mb-4 border"
                        :class="isWeightBalanced ? 'bg-success-subtle border-success text-success-emphasis' : 'bg-warning-subtle border-warning text-warning-emphasis'"
                    >
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small">
                                <font-awesome-icon :icon="isWeightBalanced ? ['fas', 'circle-check'] : ['fas', 'triangle-exclamation']" class="me-1" />
                                Distribuição dos Pesos Avaliativos (Total: {{ totalWeight.toFixed(1) }}% de 100%)
                            </span>
                            <span v-if="isWeightBalanced" class="badge bg-success text-white">
                                Pesos Balanceados (100%)
                            </span>
                            <span v-else class="badge bg-warning text-dark">
                                Ajuste necessário: {{ (100 - totalWeight).toFixed(1) }}%
                            </span>
                        </div>

                        <div class="progress" style="height: 10px;">
                            <div
                                class="progress-bar"
                                :class="isWeightBalanced ? 'bg-success' : (totalWeight > 100 ? 'bg-danger' : 'bg-warning')"
                                role="progressbar"
                                :style="{ width: `${Math.min(totalWeight, 100)}%` }"
                            ></div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div
                            v-for="(crit, idx) in form.criteria"
                            :key="idx"
                            class="border rounded-4 p-3 bg-light bg-opacity-25"
                        >
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small text-dark">Critério {{ idx + 1 }}</span>
                                <button
                                    v-if="form.criteria.length > 1"
                                    type="button"
                                    class="btn btn-outline-danger btn-sm rounded-pill d-flex align-items-center gap-1"
                                    @click="removeCriterion(idx)"
                                >
                                    <font-awesome-icon :icon="['fas', 'trash-can']" />
                                    <span class="small">Remover</span>
                                </button>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold small">Nome do Critério *</label>
                                    <input
                                        v-model="crit.name"
                                        type="text"
                                        class="form-control form-control-sm"
                                        :class="{ 'is-invalid': stepValidationErrors[`crit_${idx}_name`] }"
                                        placeholder="ex: Qualidade Técnica e Execução"
                                        required
                                    />
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Peso Percentual (%) *</label>
                                    <div class="input-group input-group-sm">
                                        <input
                                            v-model.number="crit.weight"
                                            type="number"
                                            min="1"
                                            max="100"
                                            class="form-control"
                                            :class="{ 'is-invalid': stepValidationErrors[`crit_${idx}_weight`] }"
                                            required
                                        />
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label fw-semibold small">Nota Mínima</label>
                                    <input v-model.number="crit.min_score" type="number" step="0.5" class="form-control form-control-sm" />
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label fw-semibold small">Nota Máxima</label>
                                    <input v-model.number="crit.max_score" type="number" step="0.5" class="form-control form-control-sm" />
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Descrição / Orientação para os Jurados</label>
                                    <input
                                        v-model="crit.description"
                                        type="text"
                                        class="form-control form-control-sm"
                                        placeholder="Orientações aos avaliadores ao pontuar neste quesito..."
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- ETAPA 6: Revisão Geral & Confirmação       -->
            <!-- ========================================== -->
            <div v-show="currentStep === 6" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="border-bottom pb-3 mb-4">
                    <h5 class="fw-bold text-dark mb-1">Revisão Geral e Confirmação</h5>
                    <p class="text-muted small mb-0">Confira atentamente os parâmetros configurados antes de efetivar o cadastro do hackathon.</p>
                </div>

                <div class="row g-4 mb-4">
                    <!-- Resumo Dados Gerais -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">1. Dados do Evento</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(1)">
                                    Editar
                                </button>
                            </div>
                            <p class="mb-1"><strong>Título:</strong> {{ form.title || 'Não informado' }}</p>
                            <p class="mb-1">
                                <strong>Status:</strong>
                                <span v-if="form.status === 'registration'" class="badge bg-success ms-1">Inscrições Abertas</span>
                                <span v-else-if="form.status === 'published'" class="badge bg-info text-dark ms-1">Publicado</span>
                                <span v-else class="badge bg-secondary ms-1">Rascunho</span>
                            </p>
                            <p class="mb-1"><strong>Categoria:</strong> {{ form.category || 'Geral' }}</p>
                            <p class="mb-1"><strong>Modalidade:</strong> <span class="text-capitalize">{{ form.modality }}</span></p>
                            <p v-if="form.location" class="mb-1"><strong>Local:</strong> {{ form.location }}</p>
                            <p class="mb-1"><strong>Período:</strong> {{ formatDate(form.start_date) }} até {{ formatDate(form.end_date) }}</p>
                        </div>
                    </div>

                    <!-- Resumo Premiação -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">2. Premiação Oficial</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(2)">
                                    Editar
                                </button>
                            </div>
                            <p class="mb-2"><strong>Total da Premiação:</strong> <span class="text-success fw-bold">{{ form.total_prize_pool || 'A definir' }}</span></p>
                            <ul class="list-unstyled mb-0">
                                <li v-for="(pz, idx) in form.prizes" :key="idx" class="mb-1 small">
                                    <strong>{{ pz.title }}:</strong> {{ pz.amount || pz.description || 'Definido no regulamento' }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Resumo Desafios -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">3. Desafios Propostos ({{ form.challenges.length }})</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(3)">
                                    Editar
                                </button>
                            </div>
                            <div v-if="form.challenges.length === 0" class="text-muted small">
                                Nenhum desafio cadastrado na criação.
                            </div>
                            <ul v-else class="list-unstyled mb-0">
                                <li v-for="(ch, idx) in form.challenges" :key="idx" class="mb-2 pb-1 border-bottom border-light-subtle last:border-0">
                                    <strong class="small d-block">{{ idx + 1 }}. {{ ch.title }}</strong>
                                    <span v-if="ch.problem" class="text-muted small d-block text-truncate">{{ ch.problem }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Resumo Regras de Equipes -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">4. Regras & Participação</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(4)">
                                    Editar
                                </button>
                            </div>
                            <p class="mb-1"><strong>Inscrições:</strong> {{ formatDate(form.registration_start_date) }} até {{ formatDate(form.registration_end_date) }}</p>
                            <p class="mb-1"><strong>Equipes:</strong> {{ form.min_team_members }} a {{ form.max_team_members }} membros</p>
                            <p class="mb-1"><strong>Líder Obrigatório:</strong> {{ form.team_leader_required ? 'Sim' : 'Não' }}</p>
                        </div>
                    </div>

                    <!-- Resumo Cronograma -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">5. Fases do Cronograma ({{ form.stages.length }})</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(5)">
                                    Editar
                                </button>
                            </div>
                            <ul class="list-unstyled mb-0">
                                <li v-for="(st, idx) in form.stages" :key="idx" class="mb-1 small">
                                    <strong>{{ idx + 1 }}. {{ st.name }}:</strong> {{ formatDate(st.start_date) }} - {{ formatDate(st.end_date) }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Resumo Critérios -->
                    <div class="col-md-6">
                        <div class="border rounded-4 p-3 bg-light bg-opacity-25 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <h6 class="fw-bold text-dark mb-0">6. Critérios de Avaliação (100%)</h6>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" @click="goToStep(5)">
                                    Editar
                                </button>
                            </div>
                            <ul class="list-unstyled mb-0">
                                <li v-for="(cr, idx) in form.criteria" :key="idx" class="mb-1 small d-flex justify-content-between">
                                    <span>{{ cr.name }}</span>
                                    <span class="badge bg-primary">{{ cr.weight }}%</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botões Inferiores de Ação e Navegação -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 pt-2 mb-5">
                <div>
                    <button
                        v-if="currentStep > 1"
                        type="button"
                        class="btn btn-outline-secondary d-flex align-items-center gap-2 rounded-pill px-4"
                        @click="prevStep"
                    >
                        <font-awesome-icon :icon="['fas', 'arrow-left']" />
                        <span>Voltar para Etapa Anterior</span>
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button
                        v-if="currentStep < 6"
                        type="button"
                        class="btn btn-primary d-flex align-items-center gap-2 rounded-pill px-4 shadow-sm"
                        @click="nextStep"
                    >
                        <span>Avançar para Próxima Etapa</span>
                        <font-awesome-icon :icon="['fas', 'arrow-right']" />
                    </button>

                    <template v-else>
                        <button
                            type="button"
                            class="btn btn-outline-secondary d-flex align-items-center gap-2 rounded-pill px-4"
                            :disabled="form.processing"
                            @click="submit('draft')"
                        >
                            <font-awesome-icon :icon="['fas', 'floppy-disk']" />
                            <span>Salvar como Rascunho</span>
                        </button>

                        <button
                            type="submit"
                            class="btn btn-success text-white d-flex align-items-center gap-2 rounded-pill px-4 shadow-sm"
                            :disabled="form.processing || !isWeightBalanced"
                        >
                            <font-awesome-icon v-if="form.processing" :icon="['fas', 'spinner']" spin />
                            <font-awesome-icon v-else :icon="['fas', 'rocket']" />
                            <span>Criar Hackathon e Publicar</span>
                        </button>
                    </template>
                </div>
            </div>
        </form>
    </div>
</template>
