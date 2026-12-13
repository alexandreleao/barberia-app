
<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';

import {
    login as apiLogin,
    logout as apiLogout,
    getAuthenticatedUser,
} from './services/api';

import api from './services/api';
import Customers from './components/Customers.vue';
import Services from './components/Services.vue';
import Professionals from './components/Professionals.vue';
import Agenda from './components/Agenda.vue';
import Appointments from './components/Appointments.vue';
import Configuracoes from './components/Configuracoes.vue';
import Financeiro from './components/Financeiro.vue';

const drawer = ref(true);
const activeMenu = ref('Dashboard');

const user = ref(null);
const authChecking = ref(true);
const loginLoading = ref(false);
const loginEmail = ref('teste@barberia.local');
const loginPassword = ref('');
const loginError = ref('');

const dashboard = ref(null);
const dashboardLoading = ref(false);
const dashboardError = ref('');

const customersComponent = ref(null);
const servicesComponent = ref(null);
const professionalsComponent = ref(null);
const agendaComponent = ref(null);
const appointmentsComponent = ref(null);

async function loadDashboard() {
    dashboardLoading.value = true;
    dashboardError.value = '';

    try {
        const response = await api.get('/api/dashboard');
        dashboard.value = response.data;
    } catch (error) {
        dashboardError.value =
            error.response?.data?.message ||
            'Não foi possível carregar os dados do dashboard.';
    } finally {
        dashboardLoading.value = false;
    }
}

async function checkAuthentication() {
    try {
        user.value = await getAuthenticatedUser();

        if (user.value) {
            await loadDashboard();
        }
    } catch (error) {
        user.value = null;
    } finally {
        authChecking.value = false;
    }
}

async function handleLogin() {
    loginLoading.value = true;
    loginError.value = '';

    try {
        const response = await apiLogin(
            loginEmail.value,
            loginPassword.value
        );

        user.value = response.user;
        loginPassword.value = '';

        await loadDashboard();
    } catch (error) {
        loginError.value =
            error.response?.data?.message ||
            'Não foi possível realizar o login. Verifique suas credenciais.';
    } finally {
        loginLoading.value = false;
    }
}

async function handleLogout() {
    try {
        await apiLogout();

        user.value = null;
        dashboard.value = null;
        loginPassword.value = '';
        activeMenu.value = 'Dashboard';
    } catch (error) {
        loginError.value = 'Não foi possível encerrar a sessão.';
    }
}

async function openCustomerRegistration() {
    activeMenu.value = 'Clientes';

    await nextTick();

    if (customersComponent.value) {
        customersComponent.value.openCreateDialog();
    }
}

async function openServiceRegistration() {
    activeMenu.value = 'Serviços';

    await nextTick();

    if (servicesComponent.value) {
        servicesComponent.value.openCreateDialog();
    }
}

async function openProfessionalRegistration() {
    activeMenu.value = 'Profissionais';

    await nextTick();

    if (professionalsComponent.value) {
        professionalsComponent.value.openCreateDialog();
    }
}

async function openAppointmentRegistration() {
    activeMenu.value = 'Agenda';

    await nextTick();

    if (agendaComponent.value) {
        agendaComponent.value.openCreateDialog();
    }
}

const menuItems = [
    { title: 'Dashboard', icon: 'dashboard' },
    { title: 'Agenda', icon: 'calendar_month' },
    { title: 'Agendamentos', icon: 'event_available' },
    { title: 'Clientes', icon: 'people' },
    { title: 'Profissionais', icon: 'content_cut' },
    { title: 'Serviços', icon: 'design_services' },
    { title: 'Financeiro', icon: 'payments' },
    { title: 'Configurações', icon: 'settings' },
];

const metrics = computed(() => {
    const data = dashboard.value?.metrics;

    return [
        {
            title: 'Agendamentos hoje',
            value: data ? data.appointments_today : '—',
            description: 'Atendimentos programados',
            icon: 'event',
        },
        {
            title: 'Concluídos',
            value: '—',
            description: 'Indicador ainda não disponível',
            icon: 'check_circle',
        },
        {
            title: 'Aguardando',
            value: data ? data.scheduled_today : '—',
            description: 'Atendimentos pendentes',
            icon: 'schedule',
        },
        {
            title: 'Faturamento do dia',
            value: data
                ? Number(data.revenue_today).toLocaleString('pt-BR', {
                    style: 'currency',
                    currency: 'BRL',
                })
                : '—',
            description: 'Pagamentos recebidos hoje',
            icon: 'payments',
        },
    ];
});

const appointments = computed(() => {
    const items = dashboard.value?.upcoming_appointments || [];

    return items.map((appointment) => ({
        id: appointment.id,

        time: appointment.start_at
            ? appointment.start_at.substring(11, 16)
            : '--:--',

        customer: appointment.customer || 'Cliente não informado',

        service: appointment.services?.join(' + ') ||
            'Serviço não informado',

        professional: appointment.professional || 'Não informado',

        status: appointment.status === 'confirmed'
            ? 'Confirmado'
            : 'Aguardando',
    }));
});

onMounted(checkAuthentication);
</script>

<template>
    <div v-if="authChecking" class="auth-loading">
        <q-spinner size="42px" color="primary" />
        <p>Verificando sua sessão...</p>
    </div>

    <div v-else-if="!user" class="login-page">
        <q-card flat class="login-card">
            <q-card-section class="text-center">
                <q-avatar size="68px" class="brand-icon">
                    <q-icon name="content_cut" size="36px" />
                </q-avatar>

                <h1 class="login-title">Barberia App</h1>

                <p class="login-subtitle">
                    Gestão profissional para sua barbearia
                </p>
            </q-card-section>

            <q-card-section>
                <q-form @submit.prevent="handleLogin">
                    <q-input
                        v-model="loginEmail"
                        outlined
                        label="E-mail"
                        type="email"
                        autocomplete="username"
                        class="q-mb-md"
                        :disable="loginLoading"
                        required
                    />

                    <q-input
                        v-model="loginPassword"
                        outlined
                        label="Senha"
                        type="password"
                        autocomplete="current-password"
                        class="q-mb-md"
                        :disable="loginLoading"
                        required
                    />

                    <q-banner
                        v-if="loginError"
                        rounded
                        class="bg-red-1 text-negative q-mb-md"
                    >
                        {{ loginError }}
                    </q-banner>

                    <q-btn
                        type="submit"
                        unelevated
                        color="primary"
                        text-color="dark"
                        label="Entrar"
                        class="full-width"
                        size="lg"
                        :loading="loginLoading"
                    />
                </q-form>
            </q-card-section>
        </q-card>
    </div>

    <q-layout v-else view="lHh Lpr lFf" class="app-layout">
        <q-header class="app-header">
            <q-toolbar class="toolbar">
                <q-btn
                    flat
                    round
                    dense
                    icon="menu"
                    color="white"
                    @click="drawer = !drawer"
                />

                <q-toolbar-title class="toolbar-title">
                    Barberia <span>App</span>
                </q-toolbar-title>

                <q-space />

                <q-btn
                    flat
                    round
                    dense
                    icon="notifications_none"
                    color="white"
                />

                <q-avatar color="primary" text-color="dark" size="36px">
                    {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                </q-avatar>

                <q-btn
                    flat
                    dense
                    color="white"
                    icon="logout"
                    label="Sair"
                    no-caps
                    @click="handleLogout"
                />
            </q-toolbar>
        </q-header>

        <q-drawer
            v-model="drawer"
            show-if-above
            :width="250"
            class="sidebar"
        >
            <div class="sidebar-brand">
                <q-avatar size="52px" class="brand-icon">
                    <q-icon name="content_cut" size="30px" />
                </q-avatar>

                <div>
                    <div class="brand-name">BARBERIA</div>
                    <div class="brand-subtitle">
                        GESTÃO PROFISSIONAL
                    </div>
                </div>
            </div>

            <div class="menu-label">MENU PRINCIPAL</div>

            <q-list padding>
                <q-item
                    v-for="item in menuItems"
                    :key="item.title"
                    clickable
                    v-ripple
                    :active="activeMenu === item.title"
                    active-class="menu-active"
                    class="menu-item"
                    @click="activeMenu = item.title"
                >
                    <q-item-section avatar>
                        <q-icon :name="item.icon" />
                    </q-item-section>

                    <q-item-section>
                        {{ item.title }}
                    </q-item-section>
                </q-item>
            </q-list>

            <div class="sidebar-footer">
                <q-icon name="store" size="18px" />
                <span>Minha barbearia</span>
            </div>
        </q-drawer>

        <q-page-container>
            <q-page class="dashboard-page">
                <template v-if="activeMenu === 'Dashboard'">
                    <div class="page-heading">
                        <div>
                            <div class="welcome-text">
                                PAINEL ADMINISTRATIVO
                            </div>

                            <h1>{{ activeMenu }}</h1>

                            <p>
                                Bem-vindo ao gerenciamento da sua barbearia.
                            </p>
                        </div>

                        <q-btn
                            unelevated
                            color="primary"
                            text-color="dark"
                            icon="add"
                            label="Novo agendamento"
                            no-caps
                            @click="openAppointmentRegistration"
                        />
                    </div>

                    <q-banner
                        v-if="dashboardError"
                        rounded
                        class="bg-red-1 text-negative q-mb-md"
                    >
                        {{ dashboardError }}

                        <template v-slot:action>
                            <q-btn
                                flat
                                color="negative"
                                label="Tentar novamente"
                                no-caps
                                @click="loadDashboard"
                            />
                        </template>
                    </q-banner>

                    <div class="metrics-grid">
                        <q-card
                            v-for="metric in metrics"
                            :key="metric.title"
                            flat
                            class="metric-card"
                        >
                            <q-card-section>
                                <div class="metric-top">
                                    <span>{{ metric.title }}</span>

                                    <q-avatar class="metric-icon">
                                        <q-icon
                                            :name="metric.icon"
                                            size="22px"
                                        />
                                    </q-avatar>
                                </div>

                                <div class="metric-value">
                                    {{ metric.value }}
                                </div>

                                <div class="metric-description">
                                    {{ metric.description }}
                                </div>
                            </q-card-section>
                        </q-card>
                    </div>

                    <div class="content-grid">
                        <q-card flat class="appointments-card">
                            <q-card-section class="card-heading">
                                <div>
                                    <h2>Próximos atendimentos</h2>
                                    <p>Confira os horários programados.</p>
                                </div>

                                <q-btn
                                    flat
                                    color="primary"
                                    icon="refresh"
                                    label="Atualizar"
                                    no-caps
                                    :loading="dashboardLoading"
                                    @click="loadDashboard"
                                />
                            </q-card-section>

                            <q-separator />

                            <q-list separator>
                                <q-item
                                    v-if="dashboardLoading"
                                    class="appointment-item"
                                >
                                    <q-item-section>
                                        <q-item-label caption>
                                            Carregando próximos atendimentos...
                                        </q-item-label>
                                    </q-item-section>
                                </q-item>

                                <q-item
                                    v-else-if="appointments.length === 0"
                                    class="appointment-item"
                                >
                                    <q-item-section>
                                        <q-item-label>
                                            Nenhum atendimento futuro encontrado.
                                        </q-item-label>

                                        <q-item-label caption>
                                            Os próximos agendamentos aparecerão aqui.
                                        </q-item-label>
                                    </q-item-section>
                                </q-item>

                                <q-item
                                    v-for="appointment in appointments"
                                    :key="appointment.id"
                                    class="appointment-item"
                                >
                                    <q-item-section avatar>
                                        <div class="appointment-time">
                                            {{ appointment.time }}
                                        </div>
                                    </q-item-section>

                                    <q-item-section>
                                        <q-item-label class="customer-name">
                                            {{ appointment.customer }}
                                        </q-item-label>

                                        <q-item-label caption>
                                            {{ appointment.service }}
                                        </q-item-label>
                                    </q-item-section>

                                    <q-item-section side>
                                        <div class="professional-name">
                                            {{ appointment.professional }}
                                        </div>

                                        <q-badge
                                            :color="appointment.status === 'Confirmado' ? 'positive' : 'warning'"
                                            :label="appointment.status"
                                        />
                                    </q-item-section>
                                </q-item>
                            </q-list>
                        </q-card>

                        <q-card flat class="quick-card">
                            <q-card-section>
                                <h2>Acesso rápido</h2>

                                <p>
                                    Atalhos para as principais atividades.
                                </p>

                                <div class="quick-actions">
                                    <q-btn
                                        outline
                                        color="primary"
                                        icon="person_add"
                                        label="Cadastrar cliente"
                                        no-caps
                                        class="quick-button"
                                        @click="openCustomerRegistration"
                                    />

                                    <q-btn
                                        outline
                                        color="primary"
                                        icon="content_cut"
                                        label="Cadastrar serviço"
                                        no-caps
                                        class="quick-button"
                                        @click="openServiceRegistration"
                                    />

                                    <q-btn
                                        outline
                                        color="primary"
                                        icon="groups"
                                        label="Profissionais"
                                        no-caps
                                        class="quick-button"
                                        @click="openProfessionalRegistration"
                                    />

                                    <q-btn
                                        outline
                                        color="primary"
                                        icon="calendar_month"
                                        label="Consultar agenda"
                                        no-caps
                                        class="quick-button"
                                        @click="activeMenu = 'Agenda'"
                                    />
                                </div>
                            </q-card-section>
                        </q-card>
                    </div>

                    <div class="footer-note">
                        Barberia App · Sistema de gerenciamento de barbearia
                    </div>
                </template>

                <Customers
                    v-else-if="activeMenu === 'Clientes'"
                    ref="customersComponent"
                />

                <Services
                    v-else-if="activeMenu === 'Serviços'"
                    ref="servicesComponent"
                />

                <Professionals
                    v-else-if="activeMenu === 'Profissionais'"
                    ref="professionalsComponent"
                />

                <Agenda
                    v-else-if="activeMenu === 'Agenda'"
                    ref="agendaComponent"
                />

                <Appointments
                    v-else-if="activeMenu === 'Agendamentos'"
                    ref="appointmentsComponent"
                />

                <Financeiro
                    v-else-if="activeMenu === 'Financeiro'"
                />

                <Configuracoes
                    v-else-if="activeMenu === 'Configurações'"
                />

                <div
                    v-else
                    class="page-heading"
                >
                    <div>
                        <div class="welcome-text">
                            PAINEL ADMINISTRATIVO
                        </div>

                        <h1>{{ activeMenu }}</h1>

                        <p>
                            Esta seção será implementada nas próximas etapas.
                        </p>
                    </div>
                </div>
            </q-page>
        </q-page-container>
    </q-layout>
</template>

<style>
:root {
    font-family: 'Instrument Sans', Arial, sans-serif;
    color: #242424;
    background: #f5f5f5;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
}

.auth-loading,
.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: #f5f5f5;
}

.auth-loading {
    flex-direction: column;
    gap: 12px;
}

.auth-loading p {
    color: #777;
    font-size: 14px;
}

.login-card {
    width: 100%;
    max-width: 420px;
    padding: 20px 12px;
    border-radius: 16px;
    border: 1px solid #ededed;
}

.login-title {
    font-size: 25px;
    font-weight: 800;
    margin: 18px 0 5px;
}

.login-subtitle {
    color: #888;
    font-size: 13px;
    margin: 0;
}

.app-layout {
    background: #f5f5f5;
}

.app-header {
    background: #202020;
}

.toolbar {
    min-height: 64px;
    padding: 0 24px;
}

.toolbar-title {
    font-weight: 700;
    font-size: 20px;
}

.toolbar-title span {
    color: #c49a55;
}

.sidebar {
    background: #202020;
    color: #dedede;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 28px 20px;
}

.brand-icon {
    background: #c49a55;
    color: #202020;
}

.brand-name {
    color: #fff;
    font-weight: 800;
    letter-spacing: 2px;
    font-size: 18px;
}

.brand-subtitle {
    color: #a5a5a5;
    font-size: 9px;
    letter-spacing: 1.5px;
    margin-top: 4px;
}

.menu-label {
    color: #888;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    padding: 20px 24px 8px;
}

.menu-item {
    margin: 3px 12px;
    border-radius: 8px;
    min-height: 46px;
    color: #c5c5c5;
}

.menu-item .q-icon {
    color: #aaa;
}

.menu-active {
    background: rgba(196, 154, 85, .16);
    color: #e3bd7c !important;
}

.menu-active .q-icon {
    color: #e3bd7c !important;
}

.sidebar-footer {
    position: absolute;
    bottom: 20px;
    left: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #aaa;
    font-size: 13px;
}

.dashboard-page {
    padding: 32px;
    max-width: 1600px;
    margin: 0 auto;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 28px;
}

.welcome-text {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.page-heading h1 {
    font-size: 28px;
    margin: 7px 0;
    font-weight: 700;
}

.page-heading p,
.card-heading p,
.quick-card p {
    color: #888;
    margin: 0;
    font-size: 13px;
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}

.metric-card,
.appointments-card,
.quick-card {
    border-radius: 12px;
    background: #fff;
    border: 1px solid #ededed;
}

.metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #777;
    font-size: 13px;
    gap: 8px;
}

.metric-icon {
    background: #f6efe3;
    color: #a17b3e;
}

.metric-value {
    font-size: 27px;
    font-weight: 800;
    margin-top: 17px;
}

.metric-description {
    color: #999;
    font-size: 11px;
    margin-top: 5px;
}

.content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(260px, 1fr);
    gap: 20px;
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.card-heading h2,
.quick-card h2 {
    font-size: 17px;
    font-weight: 700;
    margin: 0 0 6px;
}

.appointment-item {
    min-height: 76px;
}

.appointment-time {
    font-size: 14px;
    font-weight: 800;
    color: #a17b3e;
}

.customer-name {
    font-weight: 700;
}

.professional-name {
    color: #888;
    font-size: 11px;
    margin-bottom: 7px;
}

.quick-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 24px;
}

.quick-button {
    justify-content: flex-start;
    min-height: 45px;
}

.footer-note {
    color: #aaa;
    font-size: 11px;
    text-align: center;
    margin-top: 35px;
}

@media (max-width: 1050px) {
    .metrics-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .dashboard-page {
        padding: 20px 14px;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-heading h1 {
        font-size: 24px;
    }

    .metrics-grid {
        gap: 10px;
    }

    .metric-value {
        font-size: 22px;
    }

    .metric-top {
        font-size: 11px;
    }

    .toolbar {
        padding: 0 12px;
    }
}
</style>
