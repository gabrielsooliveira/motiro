<script setup>
import { Link } from "@inertiajs/vue3";
</script>

<template>
    <footer class="main-footer pt-5 pb-4">
        <div class="container py-2">
            <div class="row g-5 mb-5">
                <!-- Coluna 1: Marca & Manifesto -->
                <div class="col-12 col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-2 px-2 py-1 fs-6 font-tech">M</span>
                        <span class="fs-4 fw-bold footer-brand-title title-page">Motirõ</span>
                    </div>

                    <p class="text-secondary small mb-3 lh-base">
                        A plataforma que conecta organizações, participantes e desafios para transformar ideias em soluções reais de alto impacto.
                    </p>

                    <div class="footer-status-badge mb-4">
                        <span class="status-dot"></span>
                        <span>Ecossistema Operacional · Multi-Hackathons</span>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="https://github.com" target="_blank" rel="noopener noreferrer" class="social-icon-btn" aria-label="GitHub">
                            <font-awesome-icon :icon="['fab', 'github']" />
                        </a>
                        <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" class="social-icon-btn" aria-label="LinkedIn">
                            <font-awesome-icon :icon="['fab', 'linkedin']" />
                        </a>
                        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="social-icon-btn" aria-label="Instagram">
                            <font-awesome-icon :icon="['fab', 'instagram']" />
                        </a>
                        <a href="https://discord.com" target="_blank" rel="noopener noreferrer" class="social-icon-btn" aria-label="Discord">
                            <font-awesome-icon :icon="['fab', 'discord']" />
                        </a>
                    </div>
                </div>

                <!-- Coluna 2: Navegação & Eventos -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h4 class="footer-title text-uppercase font-tech">Plataforma</h4>
                    <ul class="footer-links-list">
                        <li>
                            <Link :href="route('home')">Início</Link>
                        </li>
                        <li>
                            <Link :href="route('hackathon.index')">Explorar Hackathons</Link>
                        </li>
                        <li>
                            <Link :href="route('guild.index')">Guilds & Comunidade</Link>
                        </li>
                        <li>
                            <Link :href="route('news.index')">Notícias & Desafios</Link>
                        </li>
                    </ul>
                </div>

                <!-- Coluna 3: Ecossistema -->
                <div class="col-6 col-md-4 col-lg-3">
                    <h4 class="footer-title text-uppercase font-tech">Ecossistema</h4>
                    <ul class="footer-links-list">
                        <li>
                            <Link :href="route('participant.register')">Portal do Competidor</Link>
                        </li>
                        <li>
                            <Link :href="route('organization.register')">Portal da Organização</Link>
                        </li>
                        <li>
                            <Link :href="route('select.login')">Acesso à Plataforma</Link>
                        </li>
                        <li>
                            <a href="#como-funciona">Metodologia de Avaliação</a>
                        </li>
                    </ul>
                </div>

                <!-- Coluna 4: Origem Ancestral & Contato -->
                <div class="col-12 col-md-4 col-lg-3">
                    <h4 class="footer-title text-uppercase font-tech">Origem & Propósito</h4>
                    <p class="text-secondary small mb-3 lh-base">
                        <em>Motirõ</em> tem origem Tupi-Guarani: a tradição de reunir pessoas para colher ou construir algo juntas, ajudando-se mutuamente.
                    </p>
                    <div class="text-secondary small">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <font-awesome-icon :icon="['fas', 'envelope']" class="text-primary small" />
                            <span>contato@motiro.app</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <font-awesome-icon :icon="['fas', 'globe']" class="text-primary small" />
                            <span>Salvador, BA · Conexão Nacional</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra Inferior de Créditos & Termos -->
            <div class="footer-bottom-bar d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                <p class="mb-0">
                    &copy; {{ new Date().getFullYear() }} Motirõ Plataforma de Inovação. Todos os direitos reservados.
                </p>
                <div class="d-flex gap-4">
                    <Link :href="route('home')">Termos de Uso</Link>
                    <Link :href="route('home')">Privacidade</Link>
                    <Link :href="route('home')">Diretrizes de Ética</Link>
                </div>
            </div>
        </div>
    </footer>
</template>
