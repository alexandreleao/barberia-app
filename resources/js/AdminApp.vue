<script setup>
import { ref, onMounted } from 'vue';
import api from './services/api';
import AdminBarbershops from './AdminBarbershops.vue';
import AdminUsers from './AdminUsers.vue';
import AdminAdministrators from './AdminAdministrators.vue';
import AdminPlans from './AdminPlans.vue';
import AdminSubscriptions from './AdminSubscriptions.vue';
import AdminPlatformFinance from './AdminPlatformFinance.vue';
import AdminSupport from './AdminSupport.vue';
import AdminPlatformSettings from './AdminPlatformSettings.vue';
import AdminAuditLogs from './AdminAuditLogs.vue';

const user = ref(null);
const dashboard = ref(null);
const activeModule = ref('Visão geral');

const loading = ref(true);
const dashboardLoading = ref(true);

const error = ref('');
const dashboardError = ref('');

const menuItems = [
    { label: 'Visão geral', icon: 'dashboard' },
    { label: 'Barbearias', icon: 'store' },
    { label: 'Usuários', icon: 'people' },
    { label: 'Administradores', icon: 'admin_panel_settings' },
    { label: 'Planos', icon: 'inventory_2' },
    { label: 'Assinaturas', icon: 'subscriptions' },
    { label: 'Financeiro', icon: 'payments' },
    { label: 'Suporte', icon: 'support_agent' },
    { label: 'Configurações', icon: 'settings' },
    { label: 'Logs e auditoria', icon: 'fact_check' },
];

async function loadAdminUser() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/api/admin/user');
        user.value = response.data;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os dados administrativos.';

        if (err.response?.status === 401 || err.response?.status === 403) {
            window.location.href = '/';
        }
    } finally {
        loading.value = false;
    }
}

async function loadDashboard() {
    dashboardLoading.value = true;
    dashboardError.value = '';

    try {
        const response = await api.get('/api/admin/dashboard');
        dashboard.value = response.data;
    } catch (err) {
        dashboardError.value = err.response?.data?.message
            || 'Não foi possível carregar os indicadores da plataforma.';

        if (err.response?.status === 401 || err.response?.status === 403) {
            window.location.href = '/';
        }
    } finally {
        dashboardLoading.value = false;
    }
}

function formatDate(value) {
    if (!value) return 'Data não disponível';

    return new Intl.DateTimeFormat('pt-BR').format(new Date(value));
}

function formatStatus(status) {
    const labels = {
        active: 'Ativa',
        suspended: 'Suspensa',
        inactive: 'Inativa',
    };

    return labels[status] || status || 'Sem status';
}

async function logout() {
    try {
        await api.post('/logout');
        window.location.href = '/';
    } catch (err) {
        error.value = 'Não foi possível encerrar a sessão.';
    }
}

onMounted(() => {
    loadAdminUser();
    loadDashboard();
});
</script>

<template>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-symbol">B</div>

                <div>
                    <strong>BARBERIA</strong>
                    <span>ADMINISTRAÇÃO</span>
                </div>
            </div>

            <div class="sidebar-section-label">PLATAFORMA</div>

            <nav class="navigation">
                <button
                    v-for="item in menuItems"
                    :key="item.label"
                    class="nav-item"
                    :class="{ active: activeModule === item.label }"
                    type="button"
                    @click="activeModule = item.label"
                >
                    <span class="material-icons">{{ item.icon }}</span>
                    <span>{{ item.label }}</span>
                </button>
            </nav>

            <div class="sidebar-bottom">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Plataforma administrativa
                </div>

                <div class="sidebar-version">Barberia App · Painel interno</div>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <div>
                    <span class="breadcrumb">Plataforma</span>
                    <span class="breadcrumb-separator">/</span>
                    <strong>{{ activeModule }}</strong>
                </div>

                <div class="topbar-user" v-if="user">
                    <div class="user-avatar">
                        {{ user.name?.charAt(0)?.toUpperCase() || 'A' }}
                    </div>

                    <div class="user-info">
                        <strong>{{ user.name }}</strong>
                        <span>{{
                            user.platform_role === 'super_admin'
                                ? 'Superadministrador'
                                : 'Administrador'
                        }}</span>
                    </div>

                    <button
                        class="logout-button"
                        type="button"
                        title="Sair"
                        @click="logout"
                    >
                        <span class="material-icons">logout</span>
                    </button>
                </div>
            </header>

            <section class="content">
                <div v-if="loading" class="loading-state">
                    Carregando painel administrativo...
                </div>

                <div v-else-if="error" class="error-message">
                    {{ error }}
                    <button type="button" @click="loadAdminUser">
                        Tentar novamente
                    </button>
                </div>

                <template v-else>
                    <template v-if="activeModule === 'Visão geral'">
                    <div class="welcome-area">
                        <div>
                            <div class="eyebrow">CENTRAL DE CONTROLE</div>
                            <h1>Visão geral</h1>
                            <p>
                                Bem-vindo ao painel administrativo do Barberia App.
                            </p>
                        </div>

                        <div class="welcome-icon">
                            <span class="material-icons">space_dashboard</span>
                        </div>
                    </div>

                    <div class="section-heading">
                        <div>
                            <h2>Administração da plataforma</h2>
                            <p>
                                Gerencie os recursos e acompanhe a operação do sistema.
                            </p>
                        </div>
                    </div>

                    <div class="section-heading dashboard-heading">
                        <div>
                            <h2>Indicadores da plataforma</h2>
                            <p>
                                Acompanhe os números gerais da estrutura SaaS.
                            </p>
                        </div>

                        <button
                            class="refresh-button"
                            type="button"
                            @click="loadDashboard"
                            :disabled="dashboardLoading"
                        >
                            <span class="material-icons">refresh</span>
                            Atualizar
                        </button>
                    </div>

                    <div v-if="dashboardLoading" class="dashboard-loading">
                        Carregando indicadores da plataforma...
                    </div>

                    <div v-else-if="dashboardError" class="dashboard-error">
                        <span>{{ dashboardError }}</span>

                        <button type="button" @click="loadDashboard">
                            Tentar novamente
                        </button>
                    </div>

                    <template v-else-if="dashboard">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Total de barbearias</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">store</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.barbershops.total }}
                                </strong>
                                <span class="stat-description">
                                    Estabelecimentos cadastrados
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Barbearias ativas</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">check_circle</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.barbershops.active }}
                                </strong>
                                <span class="stat-description">
                                    Com status ativo
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Barbearias suspensas</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">pause_circle</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.barbershops.suspended }}
                                </strong>
                                <span class="stat-description">
                                    Com status suspenso
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Total de usuários</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">people</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.users.total }}
                                </strong>
                                <span class="stat-description">
                                    Contas cadastradas
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Superadministradores</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">admin_panel_settings</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.users.super_admins }}
                                </strong>
                                <span class="stat-description">
                                    Administradores da plataforma
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Usuários comuns</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">person</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.users.common_users }}
                                </strong>
                                <span class="stat-description">
                                    Contas sem função administrativa
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Vínculos ativos</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">link</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.memberships.active }}
                                </strong>
                                <span class="stat-description">
                                    Usuários vinculados às barbearias
                                </span>
                            </div>

                            <div class="stat-card">
                                <div class="stat-card-top">
                                    <span class="stat-label">Vínculos inativos</span>
                                    <div class="stat-icon">
                                        <span class="material-icons">link_off</span>
                                    </div>
                                </div>
                                <strong class="stat-value">
                                    {{ dashboard.memberships.inactive }}
                                </strong>
                                <span class="stat-description">
                                    Vínculos desativados
                                </span>
                            </div>
                        </div>

                        <div class="dashboard-details">
                            <section class="detail-card">
                                <div class="detail-card-heading">
                                    <div>
                                        <h3>Barbearias por status</h3>
                                        <p>Distribuição dos estabelecimentos cadastrados.</p>
                                    </div>
                                </div>

                                <div
                                    v-if="Object.keys(dashboard.barbershops.by_status).length"
                                    class="status-list"
                                >
                                    <div
                                        v-for="(total, status) in dashboard.barbershops.by_status"
                                        :key="status"
                                        class="status-row"
                                    >
                                        <span>{{ formatStatus(status) }}</span>
                                        <strong>{{ total }}</strong>
                                    </div>
                                </div>

                                <div v-else class="empty-state">
                                    Nenhuma barbearia cadastrada até o momento.
                                </div>
                            </section>

                            <section class="detail-card">
                                <div class="detail-card-heading">
                                    <div>
                                        <h3>Barbearias recentes</h3>
                                        <p>Últimos estabelecimentos cadastrados.</p>
                                    </div>
                                </div>

                                <div
                                    v-if="dashboard.barbershops.recent.length"
                                    class="recent-list"
                                >
                                    <div
                                        v-for="barbershop in dashboard.barbershops.recent"
                                        :key="barbershop.id"
                                        class="recent-row"
                                    >
                                        <div class="recent-avatar">
                                            <span class="material-icons">store</span>
                                        </div>

                                        <div class="recent-info">
                                            <strong>{{ barbershop.name }}</strong>
                                            <span>{{ barbershop.slug }}</span>
                                        </div>

                                        <div class="recent-meta">
                                            <span class="recent-status">
                                                {{ formatStatus(barbershop.status) }}
                                            </span>
                                            <span>{{ formatDate(barbershop.created_at) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div v-else class="empty-state">
                                    Nenhuma barbearia cadastrada até o momento.
                                </div>
                            </section>
                        </div>
                    </template>

                    <div class="section-heading modules-heading">
                        <div>
                            <h2>Módulos da plataforma</h2>
                            <p>Módulos disponíveis e integrados à plataforma.</p>
                        </div>
                    </div>

                    <div class="module-grid">
                        <div
                            v-for="item in menuItems.slice(1)"
                            :key="item.label"
                            class="module-card"
                            role="button"
                            tabindex="0"
                            @click="activeModule = item.label"
                            @keydown.enter="activeModule = item.label"
                            @keydown.space.prevent="activeModule = item.label"
                        >
                            <div class="module-icon">
                                <span class="material-icons">{{ item.icon }}</span>
                            </div>

                            <div>
                                <strong>{{ item.label }}</strong>
                                <span class="module-status-complete">Módulo concluído</span>
                            </div>

                            <span class="material-icons module-arrow">
                                chevron_right
                            </span>
                        </div>
                    </div>
                    </template>

                    <AdminBarbershops
                        v-else-if="activeModule === 'Barbearias'"
                    />

                    <AdminUsers
                        v-else-if="activeModule === 'Usuários'"
                    />

                    <AdminAdministrators
                        v-else-if="activeModule === 'Administradores'"
                    />
                    <AdminPlans
                        v-else-if="activeModule === 'Planos'"
                    />
                    <AdminSubscriptions
                        v-else-if="activeModule === 'Assinaturas'"
                    />

                    <AdminPlatformFinance
                        v-else-if="activeModule === 'Financeiro'"
                    />

                    <AdminSupport
                        v-else-if="activeModule === 'Suporte'"
                    />

                    <AdminPlatformSettings
                        v-else-if="activeModule === 'Configurações'"
                    />

                    <AdminAuditLogs
                        v-else-if="activeModule === 'Logs e auditoria'"
                    />




                    <div v-else class="module-placeholder">
                        <span class="material-icons">construction</span>
                        <h2>{{ activeModule }}</h2>
                        <p>
                            Este módulo será disponibilizado nas próximas
                            etapas do painel administrativo.
                        </p>
                    </div>
                </template>
            </section>
        </main>
    </div>
</template>

<style>
:root {
    font-family: 'Instrument Sans', sans-serif;
    color: #252525;
    background: #f6f6f5;
    font-synthesis: none;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-width: 320px;
}

button {
    font: inherit;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 258px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    background: #202020;
    color: #fff;
    padding: 27px 17px 20px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 9px 34px;
}

.brand-symbol {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: #c49a55;
    color: #202020;
    font-size: 25px;
    font-weight: 700;
}

.brand strong,
.brand span {
    display: block;
}

.brand strong {
    font-size: 15px;
    letter-spacing: 2px;
}

.brand span {
    margin-top: 4px;
    color: #b7a17e;
    font-size: 9px;
    letter-spacing: 2px;
}

.sidebar-section-label {
    padding: 0 12px 13px;
    color: #888;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 1.5px;
}

.navigation {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.nav-item {
    width: 100%;
    min-height: 43px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 12px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #c2c2c2;
    text-align: left;
    font-size: 13px;
    cursor: default;
}

.nav-item .material-icons {
    font-size: 19px;
}

.nav-item.active {
    background: rgba(196, 154, 85, 0.16);
    color: #e2bd7d;
    font-weight: 600;
}

.sidebar-bottom {
    margin-top: auto;
    padding: 20px 10px 0;
}

.admin-status {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #bcbcbc;
    font-size: 11px;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #65b98b;
}

.sidebar-version {
    margin-top: 17px;
    color: #777;
    font-size: 10px;
}

.main-area {
    min-width: 0;
    flex: 1;
}

.topbar {
    height: 76px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 38px;
    background: #fff;
    border-bottom: 1px solid #eae9e6;
}

.breadcrumb {
    color: #858585;
    font-size: 12px;
}

.breadcrumb-separator {
    margin: 0 10px;
    color: #bbb;
}

.topbar strong {
    font-size: 12px;
}

.topbar-user {
    display: flex;
    align-items: center;
    gap: 11px;
}

.user-avatar {
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #f0e5d2;
    color: #8c6936;
    font-weight: 700;
}

.user-info strong,
.user-info span {
    display: block;
}

.user-info strong {
    font-size: 12px;
}

.user-info span {
    margin-top: 3px;
    color: #888;
    font-size: 10px;
}

.logout-button {
    width: 34px;
    height: 34px;
    margin-left: 8px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #777;
    cursor: pointer;
}

.logout-button:hover {
    background: #f3f0eb;
    color: #9b7136;
}

.content {
    max-width: 1500px;
    margin: 0 auto;
    padding: 39px 38px 55px;
}

.loading-state,
.error-message {
    padding: 30px;
    border-radius: 10px;
    background: #fff;
    color: #666;
}

.error-message {
    color: #a33;
}

.error-message button {
    display: block;
    margin-top: 15px;
    padding: 9px 14px;
    border: 0;
    border-radius: 6px;
    background: #252525;
    color: white;
    cursor: pointer;
}

.welcome-area {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 39px;
}

.eyebrow {
    color: #a17b43;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.7px;
}

.welcome-area h1 {
    margin: 9px 0 5px;
    font-size: 29px;
    font-weight: 600;
    letter-spacing: -0.8px;
}

.welcome-area p,
.section-heading p {
    margin: 0;
    color: #858585;
    font-size: 13px;
}

.welcome-icon {
    width: 62px;
    height: 62px;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: #f0e7d8;
    color: #a17b43;
}

.welcome-icon .material-icons {
    font-size: 30px;
}

.section-heading {
    margin-bottom: 17px;
}

.section-heading h2 {
    margin: 0 0 5px;
    font-size: 16px;
    font-weight: 600;
}

.welcome-card {
    display: flex;
    align-items: flex-start;
    gap: 17px;
    padding: 23px;
    border: 1px solid #eae4d9;
    border-radius: 10px;
    background: #fff;
}

.welcome-card-icon,
.module-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 9px;
    background: #f4eddf;
    color: #a17b43;
}

.welcome-card h3 {
    margin: 1px 0 7px;
    font-size: 14px;
}

.welcome-card p {
    max-width: 680px;
    margin: 0;
    color: #777;
    font-size: 12px;
    line-height: 1.7;
}

.modules-heading {
    margin-top: 37px;
}

.module-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
}

.module-card {
    min-height: 79px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border: 1px solid #eae9e6;
    border-radius: 9px;
    background: #fff;
}

.module-card strong,
.module-card div span {
    display: block;
}

.module-card strong {
    font-size: 12px;
}

.module-card div span {
    margin-top: 5px;
    color: #999;
    font-size: 10px;
}

.module-arrow {
    margin-left: auto;
    color: #bbb;
    font-size: 18px;
}


/* Dashboard administrativo */

.dashboard-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.refresh-button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 13px;
    border: 1px solid #e5dfd4;
    border-radius: 7px;
    background: #fff;
    color: #806239;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.refresh-button:hover {
    background: #f8f4ed;
}

.refresh-button:disabled {
    opacity: 0.6;
    cursor: wait;
}

.refresh-button .material-icons {
    font-size: 16px;
}

.dashboard-loading,
.dashboard-error {
    padding: 22px;
    border: 1px solid #eae9e6;
    border-radius: 9px;
    background: #fff;
    color: #777;
    font-size: 13px;
}

.dashboard-error {
    color: #a33;
}

.dashboard-error button {
    display: block;
    margin-top: 12px;
    padding: 8px 12px;
    border: 0;
    border-radius: 6px;
    background: #252525;
    color: #fff;
    cursor: pointer;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.stat-card {
    min-width: 0;
    padding: 19px;
    border: 1px solid #eae9e6;
    border-radius: 9px;
    background: #fff;
}

.stat-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.stat-label {
    color: #777;
    font-size: 11px;
    line-height: 1.4;
}

.stat-icon {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 8px;
    background: #f4eddf;
    color: #a17b43;
}

.stat-icon .material-icons {
    font-size: 19px;
}

.stat-value {
    display: block;
    margin-top: 15px;
    color: #252525;
    font-size: 29px;
    font-weight: 600;
    letter-spacing: -0.7px;
}

.stat-description {
    display: block;
    margin-top: 5px;
    color: #999;
    font-size: 10px;
}

.dashboard-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-top: 25px;
}

.detail-card {
    min-width: 0;
    padding: 21px;
    border: 1px solid #eae9e6;
    border-radius: 9px;
    background: #fff;
}

.detail-card-heading {
    margin-bottom: 17px;
}

.detail-card-heading h3 {
    margin: 0 0 5px;
    font-size: 13px;
    font-weight: 600;
}

.detail-card-heading p {
    margin: 0;
    color: #999;
    font-size: 10px;
}

.status-list {
    display: flex;
    flex-direction: column;
}

.status-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid #f0efed;
    color: #777;
    font-size: 11px;
}

.status-row strong {
    color: #252525;
}

.empty-state {
    padding: 18px 0;
    color: #999;
    font-size: 11px;
}

.recent-list {
    display: flex;
    flex-direction: column;
}

.recent-row {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 0;
    border-top: 1px solid #f0efed;
}

.recent-avatar {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 8px;
    background: #f4eddf;
    color: #a17b43;
}

.recent-avatar .material-icons {
    font-size: 18px;
}

.recent-info {
    min-width: 0;
    flex: 1;
}

.recent-info strong,
.recent-info span,
.recent-meta span {
    display: block;
}

.recent-info strong {
    overflow: hidden;
    color: #333;
    font-size: 11px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.recent-info span {
    margin-top: 4px;
    overflow: hidden;
    color: #999;
    font-size: 10px;
    text-overflow: ellipsis;
}

.recent-meta {
    flex-shrink: 0;
    text-align: right;
}

.recent-meta span {
    color: #999;
    font-size: 9px;
}

.recent-meta .recent-status {
    margin-bottom: 4px;
    color: #8b713f;
    font-weight: 600;
}

@media (max-width: 1050px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .module-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .dashboard-details {
        grid-template-columns: 1fr;
    }

    .dashboard-heading {
        align-items: flex-start;
    }

    .sidebar {
        width: 66px;
        padding: 20px 9px;
    }

    .brand {
        justify-content: center;
        padding: 0 0 30px;
    }

    .brand > div:last-child,
    .sidebar-section-label,
    .nav-item span:not(.material-icons),
    .sidebar-bottom {
        display: none;
    }

    .nav-item {
        justify-content: center;
        padding: 0;
    }

    .topbar {
        height: 66px;
        padding: 0 15px;
    }

    .content {
        padding: 27px 16px;
    }

    .user-info {
        display: none;
    }

    .module-grid {
        grid-template-columns: 1fr;
    }

    .welcome-area h1 {
        font-size: 24px;
    }
}

.module-placeholder {
    min-height: 280px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 32px;
    text-align: center;
    background: #ffffff;
    border: 1px solid #eeeeec;
    border-radius: 12px;
}

.module-placeholder > .material-icons {
    color: #c49a55;
    font-size: 42px;
    margin-bottom: 12px;
}

.module-placeholder h2 {
    margin: 0 0 8px;
    font-size: 20px;
}

.module-placeholder p {
    max-width: 440px;
    color: #777777;
    font-size: 14px;
    line-height: 1.6;
}

</style>
