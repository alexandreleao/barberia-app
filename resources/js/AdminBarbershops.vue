<script setup>
import { ref, onMounted } from 'vue';
import api from './services/api';

const barbershops = ref([]);
const pagination = ref(null);

const search = ref('');
const statusFilter = ref('');

const loading = ref(false);
const saving = ref(false);
const error = ref('');
const success = ref('');

const modalOpen = ref(false);
const modalMode = ref('create');
const selectedBarbershop = ref(null);

const form = ref({
    name: '',
    email: '',
    phone: '',
    status: 'active',
});

const statusOptions = [
    { value: 'active', label: 'Ativa' },
    { value: 'suspended', label: 'Suspensa' },
    { value: 'inactive', label: 'Inativa' },
];

function formatStatus(status) {
    const labels = {
        active: 'Ativa',
        suspended: 'Suspensa',
        inactive: 'Inativa',
    };

    return labels[status] || status || 'Sem status';
}

function formatDate(value) {
    if (!value) return 'Não disponível';

    return new Intl.DateTimeFormat('pt-BR').format(new Date(value));
}

function clearMessages() {
    error.value = '';
    success.value = '';
}

async function loadBarbershops(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const params = { page };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        if (statusFilter.value) {
            params.status = statusFilter.value;
        }

        const response = await api.get('/api/admin/barbershops', { params });

        barbershops.value = response.data.data;
        pagination.value = response.data;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar as barbearias.';
    } finally {
        loading.value = false;
    }
}

function openCreateModal() {
    clearMessages();

    modalMode.value = 'create';
    selectedBarbershop.value = null;

    form.value = {
        name: '',
        email: '',
        phone: '',
        status: 'active',
    };

    modalOpen.value = true;
}

function openEditModal(barbershop) {
    clearMessages();

    modalMode.value = 'edit';
    selectedBarbershop.value = barbershop;

    form.value = {
        name: barbershop.name || '',
        email: barbershop.email || '',
        phone: barbershop.phone || '',
        status: barbershop.status || 'active',
    };

    modalOpen.value = true;
}

async function openDetails(barbershop) {
    clearMessages();

    try {
        const response = await api.get(
            `/api/admin/barbershops/${barbershop.id}`
        );

        selectedBarbershop.value = response.data.data;
        modalMode.value = 'details';
        modalOpen.value = true;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível consultar os detalhes da barbearia.';
    }
}

function closeModal() {
    if (saving.value) return;

    modalOpen.value = false;
    selectedBarbershop.value = null;
}

async function saveBarbershop() {
    saving.value = true;
    clearMessages();

    try {
        if (modalMode.value === 'create') {
            await api.post('/api/admin/barbershops', form.value);
            success.value = 'Barbearia cadastrada com sucesso.';
        } else {
            await api.patch(
                `/api/admin/barbershops/${selectedBarbershop.value.id}`,
                form.value
            );

            success.value = 'Barbearia atualizada com sucesso.';
        }

        modalOpen.value = false;
        await loadBarbershops(1);
    } catch (err) {
        const validationErrors = err.response?.data?.errors;

        if (validationErrors) {
            error.value = Object.values(validationErrors).flat().join(' ');
        } else {
            error.value = err.response?.data?.message
                || 'Não foi possível salvar a barbearia.';
        }
    } finally {
        saving.value = false;
    }
}

async function changeStatus(barbershop) {
    clearMessages();

    const newStatus = barbershop.status === 'active'
        ? 'suspended'
        : 'active';

    const action = newStatus === 'suspended'
        ? 'suspender'
        : 'reativar';

    if (!window.confirm(`Deseja realmente ${action} esta barbearia?`)) {
        return;
    }

    try {
        await api.patch(`/api/admin/barbershops/${barbershop.id}`, {
            status: newStatus,
        });

        success.value = `Barbearia ${newStatus === 'active' ? 'reativada' : 'suspensa'} com sucesso.`;

        await loadBarbershops(pagination.value?.current_page || 1);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível alterar a situação da barbearia.';
    }
}

async function deleteBarbershop(barbershop) {
    clearMessages();

    const confirmed = window.confirm(
        `Deseja excluir definitivamente a barbearia "${barbershop.name}"? Esta ação não poderá ser desfeita.`
    );

    if (!confirmed) return;

    try {
        await api.delete(`/api/admin/barbershops/${barbershop.id}`);

        success.value = 'Barbearia excluída com sucesso.';

        const currentPage = pagination.value?.current_page || 1;
        const nextPage = barbershops.value.length === 1 && currentPage > 1
            ? currentPage - 1
            : currentPage;

        await loadBarbershops(nextPage);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível excluir a barbearia.';
    }
}

onMounted(() => {
    loadBarbershops();
});
</script>

<template>
    <section class="barbershops-module">
        <div class="module-header">
            <div>
                <div class="module-eyebrow">GESTÃO DA PLATAFORMA</div>
                <h1>Barbearias</h1>
                <p>Gerencie os estabelecimentos cadastrados no Barberia App.</p>
            </div>

            <button class="primary-button" type="button" @click="openCreateModal">
                <span class="material-icons">add</span>
                Nova barbearia
            </button>
        </div>

        <div v-if="success" class="module-alert success-alert">
            {{ success }}
            <button type="button" @click="success = ''">×</button>
        </div>

        <div v-if="error" class="module-alert error-alert">
            {{ error }}
            <button type="button" @click="error = ''">×</button>
        </div>

        <div class="barbershops-toolbar">
            <form class="search-form" @submit.prevent="loadBarbershops(1)">
                <span class="material-icons">search</span>

                <input
                    v-model="search"
                    type="search"
                    placeholder="Pesquisar por nome, slug, e-mail ou telefone"
                >

                <button type="submit">Pesquisar</button>
            </form>

            <select
                v-model="statusFilter"
                class="status-filter"
                aria-label="Filtrar por situação"
                @change="loadBarbershops(1)"
            >
                <option value="">Todas as situações</option>
                <option value="active">Ativas</option>
                <option value="suspended">Suspensas</option>
                <option value="inactive">Inativas</option>
            </select>
        </div>

        <div class="barbershops-table-card">
            <div class="table-heading">
                <div>
                    <h2>Estabelecimentos cadastrados</h2>
                    <p>
                        {{ pagination?.total ?? 0 }}
                        {{ pagination?.total === 1 ? 'estabelecimento' : 'estabelecimentos' }}
                    </p>
                </div>

                <button
                    class="icon-button"
                    type="button"
                    title="Atualizar listagem"
                    :disabled="loading"
                    @click="loadBarbershops(pagination?.current_page || 1)"
                >
                    <span class="material-icons">refresh</span>
                </button>
            </div>

            <div v-if="loading" class="table-state">
                <span class="material-icons loading-icon">sync</span>
                Carregando barbearias...
            </div>

            <div v-else-if="barbershops.length" class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Barbearia</th>
                            <th>Contato</th>
                            <th>Usuários</th>
                            <th>Situação</th>
                            <th>Cadastro</th>
                            <th class="actions-column">Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="barbershop in barbershops" :key="barbershop.id">
                            <td>
                                <div class="barbershop-identity">
                                    <div class="barbershop-avatar">
                                        <span class="material-icons">store</span>
                                    </div>

                                    <div>
                                        <strong>{{ barbershop.name }}</strong>
                                        <span>{{ barbershop.slug }}</span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="contact-info">
                                    <span>{{ barbershop.email || 'Sem e-mail' }}</span>
                                    <span>{{ barbershop.phone || 'Sem telefone' }}</span>
                                </div>
                            </td>

                            <td>
                                <strong>{{ barbershop.active_users_count ?? 0 }}</strong>
                                <span class="users-total">
                                    / {{ barbershop.users_count ?? 0 }} total
                                </span>
                            </td>

                            <td>
                                <span
                                    class="status-badge"
                                    :class="`status-${barbershop.status}`"
                                >
                                    {{ formatStatus(barbershop.status) }}
                                </span>
                            </td>

                            <td>{{ formatDate(barbershop.created_at) }}</td>

                            <td>
                                <div class="row-actions">
                                    <button
                                        type="button"
                                        title="Visualizar"
                                        @click="openDetails(barbershop)"
                                    >
                                        <span class="material-icons">visibility</span>
                                    </button>

                                    <button
                                        type="button"
                                        title="Editar"
                                        @click="openEditModal(barbershop)"
                                    >
                                        <span class="material-icons">edit</span>
                                    </button>

                                    <button
                                        type="button"
                                        :title="barbershop.status === 'active' ? 'Suspender' : 'Reativar'"
                                        @click="changeStatus(barbershop)"
                                    >
                                        <span class="material-icons">
                                            {{ barbershop.status === 'active' ? 'pause_circle' : 'play_circle' }}
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        class="delete-action"
                                        title="Excluir"
                                        @click="deleteBarbershop(barbershop)"
                                    >
                                        <span class="material-icons">delete_outline</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="table-state empty-table-state">
                <span class="material-icons">store</span>

                <strong>Nenhuma barbearia encontrada</strong>

                <p>
                    {{ search || statusFilter
                        ? 'Tente modificar os filtros da pesquisa.'
                        : 'Cadastre a primeira barbearia da plataforma.' }}
                </p>

                <button
                    v-if="!search && !statusFilter"
                    class="primary-button"
                    type="button"
                    @click="openCreateModal"
                >
                    <span class="material-icons">add</span>
                    Cadastrar barbearia
                </button>
            </div>

            <div v-if="pagination && pagination.last_page > 1" class="pagination">
                <span>
                    Página {{ pagination.current_page }} de {{ pagination.last_page }}
                </span>

                <div>
                    <button
                        type="button"
                        :disabled="!pagination.prev_page_url || loading"
                        @click="loadBarbershops(pagination.current_page - 1)"
                    >
                        Anterior
                    </button>

                    <button
                        type="button"
                        :disabled="!pagination.next_page_url || loading"
                        @click="loadBarbershops(pagination.current_page + 1)"
                    >
                        Próxima
                    </button>
                </div>
            </div>
        </div>

        <div v-if="modalOpen" class="modal-overlay" @click.self="closeModal">
            <section class="barbershop-modal">
                <header class="modal-header">
                    <div>
                        <h2>
                            {{
                                modalMode === 'create'
                                    ? 'Nova barbearia'
                                    : modalMode === 'edit'
                                        ? 'Editar barbearia'
                                        : 'Detalhes da barbearia'
                            }}
                        </h2>

                        <p>
                            {{
                                modalMode === 'details'
                                    ? 'Informações do estabelecimento.'
                                    : 'Preencha os dados do estabelecimento.'
                            }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="modal-close"
                        :disabled="saving"
                        @click="closeModal"
                    >
                        ×
                    </button>
                </header>

                <form
                    v-if="modalMode !== 'details'"
                    class="barbershop-form"
                    @submit.prevent="saveBarbershop"
                >
                    <label>
                        Nome da barbearia *
                        <input
                            v-model.trim="form.name"
                            type="text"
                            maxlength="150"
                            required
                            placeholder="Nome do estabelecimento"
                        >
                    </label>

                    <label>
                        E-mail
                        <input
                            v-model.trim="form.email"
                            type="email"
                            maxlength="255"
                            placeholder="contato@barbearia.com"
                        >
                    </label>

                    <label>
                        Telefone
                        <input
                            v-model.trim="form.phone"
                            type="tel"
                            maxlength="20"
                            placeholder="(71) 99999-9999"
                        >
                    </label>

                    <label>
                        Situação *
                        <select v-model="form.status" required>
                            <option
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>

                    <footer class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            :disabled="saving"
                            @click="closeModal"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            class="primary-button"
                            :disabled="saving"
                        >
                            {{ saving ? 'Salvando...' : 'Salvar barbearia' }}
                        </button>
                    </footer>
                </form>

                <div v-else-if="selectedBarbershop" class="details-content">
                    <div class="detail-field">
                        <span>Nome</span>
                        <strong>{{ selectedBarbershop.name }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>Identificador (slug)</span>
                        <strong>{{ selectedBarbershop.slug }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>E-mail</span>
                        <strong>{{ selectedBarbershop.email || 'Não informado' }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>Telefone</span>
                        <strong>{{ selectedBarbershop.phone || 'Não informado' }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>Situação</span>
                        <strong>{{ formatStatus(selectedBarbershop.status) }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>Usuários vinculados</span>
                        <strong>
                            {{ selectedBarbershop.active_users_count ?? 0 }}
                            ativos de {{ selectedBarbershop.users_count ?? 0 }} total
                        </strong>
                    </div>

                    <div class="detail-field">
                        <span>Data de cadastro</span>
                        <strong>{{ formatDate(selectedBarbershop.created_at) }}</strong>
                    </div>

                    <div class="detail-field">
                        <span>Última atualização</span>
                        <strong>{{ formatDate(selectedBarbershop.updated_at) }}</strong>
                    </div>

                    <footer class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="closeModal"
                        >
                            Fechar
                        </button>

                        <button
                            type="button"
                            class="primary-button"
                            @click="openEditModal(selectedBarbershop)"
                        >
                            Editar barbearia
                        </button>
                    </footer>
                </div>
            </section>
        </div>
    </section>
</template>

<style scoped>
.barbershops-module {
    width: 100%;
    color: #252525;
}

.module-header,
.table-heading,
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.module-header {
    margin-bottom: 28px;
}

.module-eyebrow {
    color: #a47b38;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.module-header h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
}

.module-header p,
.table-heading p,
.modal-header p {
    margin: 6px 0 0;
    color: #858585;
    font-size: 13px;
}

.primary-button,
.secondary-button {
    min-height: 42px;
    padding: 0 17px;
    border: 0;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.primary-button {
    color: white;
    background: #252525;
}

.primary-button:hover {
    background: #3b3b3b;
}

.secondary-button {
    color: #454545;
    background: #eeeeec;
}

.primary-button:disabled,
.secondary-button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.primary-button .material-icons {
    font-size: 19px;
}

.module-alert {
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 7px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
}

.module-alert button {
    border: 0;
    background: transparent;
    font-size: 20px;
    cursor: pointer;
}

.success-alert {
    color: #216b42;
    background: #e8f5ec;
}

.error-alert {
    color: #a22e2e;
    background: #fcecec;
}

.barbershops-toolbar {
    display: flex;
    gap: 12px;
    margin-bottom: 18px;
}

.search-form {
    min-width: 0;
    flex: 1;
    height: 46px;
    padding: 0 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    border: 1px solid #e9e9e7;
    border-radius: 7px;
}

.search-form > .material-icons {
    color: #999;
    font-size: 20px;
}

.search-form input {
    min-width: 0;
    flex: 1;
    border: 0;
    outline: none;
    font: inherit;
    font-size: 13px;
}

.search-form button,
.pagination button {
    padding: 8px 13px;
    border: 0;
    border-radius: 5px;
    background: #eeeeec;
    color: #333;
    font: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.status-filter {
    min-width: 180px;
    padding: 0 12px;
    border: 1px solid #e9e9e7;
    border-radius: 7px;
    background: white;
    color: #444;
    font: inherit;
    font-size: 13px;
}

.barbershops-table-card {
    overflow: hidden;
    background: white;
    border: 1px solid #ebebea;
    border-radius: 9px;
}

.table-heading {
    padding: 20px 22px;
    border-bottom: 1px solid #eeeeec;
}

.table-heading h2 {
    margin: 0;
    font-size: 15px;
}

.icon-button {
    width: 36px;
    height: 36px;
    border: 1px solid #e9e9e7;
    border-radius: 6px;
    background: white;
    color: #555;
    cursor: pointer;
}

.icon-button:disabled {
    opacity: .5;
    cursor: wait;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    white-space: nowrap;
}

th {
    padding: 13px 17px;
    background: #fafaf9;
    color: #858585;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
}

td {
    padding: 15px 17px;
    border-top: 1px solid #f0f0ee;
    color: #555;
    font-size: 12px;
}

.barbershop-identity {
    display: flex;
    align-items: center;
    gap: 11px;
}

.barbershop-avatar {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 7px;
    background: #f5f0e6;
    color: #a47b38;
}

.barbershop-identity strong,
.barbershop-identity span,
.contact-info span {
    display: block;
}

.barbershop-identity strong {
    color: #292929;
    font-size: 12px;
}

.barbershop-identity span,
.contact-info span {
    margin-top: 4px;
    color: #929292;
    font-size: 11px;
}

.users-total {
    color: #999;
    font-size: 11px;
}

.status-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.status-active {
    color: #287448;
    background: #e9f5ed;
}

.status-suspended {
    color: #a35b22;
    background: #fff1e3;
}

.status-inactive {
    color: #777;
    background: #eeeeee;
}

.actions-column {
    text-align: center;
}

.row-actions {
    display: flex;
    justify-content: center;
    gap: 5px;
}

.row-actions button {
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 5px;
    background: transparent;
    color: #777;
    cursor: pointer;
}

.row-actions button:hover {
    background: #f1f1ef;
    color: #252525;
}

.row-actions button .material-icons {
    font-size: 18px;
}

.row-actions .delete-action:hover {
    color: #bd3838;
    background: #fff0f0;
}

.table-state {
    min-height: 180px;
    padding: 30px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: #888;
    font-size: 13px;
}

.empty-table-state > .material-icons {
    color: #c6b18c;
    font-size: 38px;
}

.empty-table-state strong {
    color: #444;
}

.empty-table-state p {
    margin: 0 0 8px;
    text-align: center;
}

.loading-icon {
    animation: barbershops-spin 1s linear infinite;
}

@keyframes barbershops-spin {
    to { transform: rotate(360deg); }
}

.pagination {
    padding: 15px 20px;
    border-top: 1px solid #eeeeec;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #777;
    font-size: 12px;
}

.pagination > div {
    display: flex;
    gap: 8px;
}

.pagination button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    padding: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgb(0 0 0 / 45%);
}

.barbershop-modal {
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 10px;
    background: white;
    box-shadow: 0 15px 50px rgb(0 0 0 / 20%);
}

.modal-header {
    padding: 22px 24px;
    border-bottom: 1px solid #eeeeec;
}

.modal-header h2 {
    margin: 0;
    font-size: 18px;
}

.modal-close {
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 5px;
    background: #f1f1ef;
    color: #555;
    font-size: 22px;
    cursor: pointer;
}

.barbershop-form,
.details-content {
    padding: 22px 24px;
}

.barbershop-form label {
    display: block;
    margin-bottom: 17px;
    color: #555;
    font-size: 12px;
    font-weight: 600;
}

.barbershop-form input,
.barbershop-form select {
    width: 100%;
    height: 43px;
    margin-top: 7px;
    padding: 0 12px;
    border: 1px solid #dededb;
    border-radius: 6px;
    outline-color: #c49a55;
    background: white;
    color: #333;
    font: inherit;
    font-size: 13px;
}

.modal-actions {
    margin-top: 22px;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.detail-field {
    padding: 12px 0;
    border-bottom: 1px solid #eeeeec;
}

.detail-field span,
.detail-field strong {
    display: block;
}

.detail-field span {
    margin-bottom: 5px;
    color: #888;
    font-size: 11px;
}

.detail-field strong {
    color: #333;
    font-size: 13px;
    overflow-wrap: anywhere;
}

@media (max-width: 700px) {
    .module-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .barbershops-toolbar {
        flex-direction: column;
    }

    .status-filter {
        height: 44px;
    }

    .search-form button {
        padding: 8px;
    }

    .pagination {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .modal-overlay {
        padding: 10px;
    }

    .barbershop-modal {
        max-height: 95vh;
    }
}
</style>
