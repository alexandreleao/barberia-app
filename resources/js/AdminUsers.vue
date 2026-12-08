<script setup>
import { ref, onMounted } from 'vue';
import api from './services/api';

const users = ref([]);
const pagination = ref(null);

const search = ref('');
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const success = ref('');

const modalOpen = ref(false);
const modalMode = ref('create');
const selectedUser = ref(null);

const form = ref({
    name: '',
    email: '',
    password: '',
});

function formatDate(value) {
    if (!value) return 'Não disponível';

    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

function formatRole(role) {
    const labels = {
        receptionist: 'Recepcionista',
        barber: 'Barbeiro',
        professional: 'Profissional',
        manager: 'Gerente',
        owner: 'Proprietário',
    };

    return labels[role] || role || 'Não informado';
}

function clearMessages() {
    error.value = '';
    success.value = '';
}

async function loadUsers(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const params = { page };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        const response = await api.get('/api/admin/users', { params });

        users.value = response.data.data;
        pagination.value = response.data;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os usuários.';
    } finally {
        loading.value = false;
    }
}

function openCreateModal() {
    clearMessages();

    modalMode.value = 'create';
    selectedUser.value = null;

    form.value = {
        name: '',
        email: '',
        password: '',
    };

    modalOpen.value = true;
}

function openEditModal(user) {
    clearMessages();

    modalMode.value = 'edit';
    selectedUser.value = user;

    form.value = {
        name: user.name || '',
        email: user.email || '',
        password: '',
    };

    modalOpen.value = true;
}

async function openDetails(user) {
    clearMessages();

    try {
        const response = await api.get(`/api/admin/users/${user.id}`);

        selectedUser.value = response.data.data;
        selectedUser.value.barbershops = response.data.barbershops || [];

        modalMode.value = 'details';
        modalOpen.value = true;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível consultar os detalhes do usuário.';
    }
}

function closeModal() {
    if (saving.value) return;

    modalOpen.value = false;
    selectedUser.value = null;
}

async function saveUser() {
    saving.value = true;
    clearMessages();

    try {
        if (modalMode.value === 'create') {
            await api.post('/api/admin/users', {
                name: form.value.name,
                email: form.value.email,
                password: form.value.password,
            });

            success.value = 'Usuário cadastrado com sucesso.';
        } else {
            await api.patch(
                `/api/admin/users/${selectedUser.value.id}`,
                {
                    name: form.value.name,
                    email: form.value.email,
                }
            );

            success.value = 'Usuário atualizado com sucesso.';
        }

        modalOpen.value = false;
        await loadUsers(1);
    } catch (err) {
        const validationErrors = err.response?.data?.errors;

        if (validationErrors) {
            error.value = Object.values(validationErrors).flat().join(' ');
        } else {
            error.value = err.response?.data?.message
                || 'Não foi possível salvar o usuário.';
        }
    } finally {
        saving.value = false;
    }
}

onMounted(() => {
    loadUsers();
});
</script>

<template>
    <section class="admin-users-module">
        <div class="module-header">
            <div>
                <div class="module-eyebrow">GESTÃO DA PLATAFORMA</div>
                <h1>Usuários</h1>
                <p>Gerencie as contas comuns cadastradas no Barberia App.</p>
            </div>

            <button class="primary-button" type="button" @click="openCreateModal">
                <span class="material-icons">person_add</span>
                Novo usuário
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

        <div class="users-toolbar">
            <form class="search-form" @submit.prevent="loadUsers(1)">
                <span class="material-icons">search</span>

                <input
                    v-model="search"
                    type="search"
                    placeholder="Pesquisar por nome ou e-mail"
                >

                <button type="submit">Pesquisar</button>
            </form>
        </div>

        <div class="users-table-card">
            <div class="table-heading">
                <div>
                    <h2>Contas cadastradas</h2>
                    <p>
                        {{ pagination?.total ?? 0 }}
                        {{ pagination?.total === 1 ? 'usuário' : 'usuários' }}
                    </p>
                </div>

                <button
                    class="icon-button"
                    type="button"
                    title="Atualizar listagem"
                    :disabled="loading"
                    @click="loadUsers(pagination?.current_page || 1)"
                >
                    <span class="material-icons">refresh</span>
                </button>
            </div>

            <div v-if="loading" class="table-state">
                <span class="material-icons loading-icon">sync</span>
                Carregando usuários...
            </div>

            <div v-else-if="users.length" class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Usuário</th>
                            <th>Papel operacional</th>
                            <th>Barbearias</th>
                            <th>Cadastro</th>
                            <th class="actions-column">Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="user in users" :key="user.id">
                            <td>
                                <div class="user-identity">
                                    <div class="user-avatar">
                                        <span class="material-icons">person</span>
                                    </div>

                                    <div>
                                        <strong>{{ user.name }}</strong>
                                        <span>{{ user.email }}</span>
                                    </div>
                                </div>
                            </td>

                            <td>{{ formatRole(user.role) }}</td>

                            <td>
                                <strong>{{ user.barbershops_count ?? 0 }}</strong>
                            </td>

                            <td>{{ formatDate(user.created_at) }}</td>

                            <td>
                                <div class="row-actions">
                                    <button
                                        type="button"
                                        title="Visualizar"
                                        @click="openDetails(user)"
                                    >
                                        <span class="material-icons">visibility</span>
                                    </button>

                                    <button
                                        type="button"
                                        title="Editar"
                                        @click="openEditModal(user)"
                                    >
                                        <span class="material-icons">edit</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="table-state empty-table-state">
                <span class="material-icons">people</span>
                <strong>Nenhum usuário encontrado</strong>

                <p>
                    {{ search
                        ? 'Tente modificar o termo da pesquisa.'
                        : 'Cadastre o primeiro usuário comum da plataforma.' }}
                </p>

                <button
                    v-if="!search"
                    class="primary-button"
                    type="button"
                    @click="openCreateModal"
                >
                    <span class="material-icons">person_add</span>
                    Cadastrar usuário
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
                        @click="loadUsers(pagination.current_page - 1)"
                    >
                        Anterior
                    </button>

                    <button
                        type="button"
                        :disabled="!pagination.next_page_url || loading"
                        @click="loadUsers(pagination.current_page + 1)"
                    >
                        Próxima
                    </button>
                </div>
            </div>
        </div>

        <div v-if="modalOpen" class="modal-overlay" @click.self="closeModal">
            <section class="user-modal">
                <header class="modal-header">
                    <div>
                        <h2>
                            {{
                                modalMode === 'create'
                                    ? 'Novo usuário'
                                    : modalMode === 'edit'
                                        ? 'Editar usuário'
                                        : 'Detalhes do usuário'
                            }}
                        </h2>
                        <p>
                            {{
                                modalMode === 'details'
                                    ? 'Informações da conta e vínculos.'
                                    : 'Preencha os dados da conta.'
                            }}
                        </p>
                    </div>

                    <button
                        class="modal-close"
                        type="button"
                        :disabled="saving"
                        @click="closeModal"
                    >
                        <span class="material-icons">close</span>
                    </button>
                </header>

                <form
                    v-if="modalMode !== 'details'"
                    class="user-form"
                    @submit.prevent="saveUser"
                >
                    <label>
                        Nome completo
                        <input
                            v-model="form.name"
                            type="text"
                            maxlength="255"
                            required
                            autocomplete="name"
                        >
                    </label>

                    <label>
                        E-mail
                        <input
                            v-model="form.email"
                            type="email"
                            maxlength="255"
                            required
                            autocomplete="email"
                        >
                    </label>

                    <label v-if="modalMode === 'create'">
                        Senha inicial
                        <input
                            v-model="form.password"
                            type="password"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                        <small>Mínimo de 8 caracteres.</small>
                    </label>

                    <div class="form-note">
                        O usuário será cadastrado como conta comum da plataforma.
                    </div>

                    <footer class="modal-actions">
                        <button
                            class="secondary-button"
                            type="button"
                            :disabled="saving"
                            @click="closeModal"
                        >
                            Cancelar
                        </button>

                        <button class="primary-button" type="submit" :disabled="saving">
                            <span class="material-icons">
                                {{ saving ? 'sync' : 'save' }}
                            </span>
                            {{ saving ? 'Salvando...' : 'Salvar' }}
                        </button>
                    </footer>
                </form>

                <div v-else-if="selectedUser" class="user-details">
                    <div class="detail-row">
                        <span>Nome</span>
                        <strong>{{ selectedUser.name }}</strong>
                    </div>

                    <div class="detail-row">
                        <span>E-mail</span>
                        <strong>{{ selectedUser.email }}</strong>
                    </div>

                    <div class="detail-row">
                        <span>Papel operacional</span>
                        <strong>{{ formatRole(selectedUser.role) }}</strong>
                    </div>

                    <div class="detail-row">
                        <span>Tipo de conta</span>
                        <strong>Usuário comum</strong>
                    </div>

                    <div class="detail-row">
                        <span>Data de cadastro</span>
                        <strong>{{ formatDate(selectedUser.created_at) }}</strong>
                    </div>

                    <div class="barbershop-links">
                        <h3>Barbearias vinculadas</h3>

                        <div
                            v-if="selectedUser.barbershops?.length"
                            class="linked-barbershops"
                        >
                            <div
                                v-for="barbershop in selectedUser.barbershops"
                                :key="barbershop.id"
                            >
                                <strong>{{ barbershop.name }}</strong>
                                <span>{{ barbershop.slug }}</span>
                            </div>
                        </div>

                        <p v-else class="no-links">
                            Este usuário ainda não está vinculado a uma barbearia.
                        </p>
                    </div>

                    <footer class="modal-actions">
                        <button
                            class="secondary-button"
                            type="button"
                            @click="closeModal"
                        >
                            Fechar
                        </button>

                        <button
                            class="primary-button"
                            type="button"
                            @click="openEditModal(selectedUser)"
                        >
                            <span class="material-icons">edit</span>
                            Editar usuário
                        </button>
                    </footer>
                </div>
            </section>
        </div>
    </section>
</template>

<style scoped>
.admin-users-module {
    color: #252525;
}

.module-header,
.table-heading,
.modal-header,
.modal-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.module-header {
    margin-bottom: 28px;
}

.module-eyebrow {
    color: #a17b3c;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.module-header h1 {
    margin: 0;
    font-size: 30px;
    font-weight: 750;
}

.module-header p,
.table-heading p,
.modal-header p {
    margin: 7px 0 0;
    color: #777;
    font-size: 13px;
}

.primary-button,
.secondary-button,
.search-form button,
.pagination button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 8px;
    padding: 11px 15px;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.primary-button {
    color: #171717;
    background: #c49a55;
}

.primary-button:hover {
    background: #d8b477;
}

.primary-button:disabled,
.secondary-button:disabled {
    opacity: .6;
    cursor: wait;
}

.primary-button .material-icons {
    font-size: 18px;
}

.secondary-button {
    color: #444;
    background: #eee;
}

.module-alert {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 13px;
}

.module-alert button {
    border: 0;
    background: transparent;
    font-size: 20px;
    cursor: pointer;
}

.success-alert {
    color: #276444;
    background: #e8f4ec;
}

.error-alert {
    color: #963b35;
    background: #fbeceb;
}

.users-toolbar {
    display: flex;
    margin-bottom: 18px;
}

.search-form {
    display: flex;
    align-items: center;
    width: min(100%, 600px);
    padding: 5px;
    border: 1px solid #e5e5e2;
    border-radius: 9px;
    background: #fff;
}

.search-form > .material-icons {
    margin: 0 10px;
    color: #888;
}

.search-form input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: 0;
    padding: 10px 4px;
    font: inherit;
    font-size: 13px;
}

.search-form button {
    color: #fff;
    background: #252525;
}

.users-table-card {
    overflow: hidden;
    border: 1px solid #e9e9e6;
    border-radius: 12px;
    background: #fff;
}

.table-heading {
    padding: 20px 22px;
    border-bottom: 1px solid #eee;
}

.table-heading h2 {
    margin: 0;
    font-size: 16px;
}

.icon-button {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border: 1px solid #e8e8e5;
    border-radius: 8px;
    color: #555;
    background: #fff;
    cursor: pointer;
}

.icon-button:disabled {
    opacity: .5;
}

.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    white-space: nowrap;
}

th {
    padding: 13px 18px;
    color: #777;
    background: #fafaf9;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .4px;
}

td {
    padding: 15px 18px;
    border-top: 1px solid #f0f0ed;
    font-size: 13px;
}

.user-identity {
    display: flex;
    align-items: center;
    gap: 11px;
}

.user-avatar {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    color: #8e6b32;
    background: #f6eddd;
}

.user-identity > div:last-child,
.linked-barbershops > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.user-identity strong {
    font-size: 13px;
}

.user-identity span,
.linked-barbershops span {
    color: #888;
    font-size: 12px;
}

.row-actions {
    display: flex;
    gap: 6px;
}

.row-actions button {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border: 1px solid #eee;
    border-radius: 7px;
    color: #555;
    background: #fff;
    cursor: pointer;
}

.row-actions button:hover {
    color: #8e6b32;
    border-color: #d8b477;
}

.row-actions .material-icons {
    font-size: 18px;
}

.table-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 180px;
    color: #777;
    font-size: 13px;
}

.table-state > .material-icons {
    font-size: 32px;
    color: #aaa;
}

.table-state strong {
    color: #444;
}

.table-state p {
    margin: 0;
    text-align: center;
}

.empty-table-state {
    padding: 28px;
}

.pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 22px;
    border-top: 1px solid #eee;
    color: #777;
    font-size: 12px;
}

.pagination > div {
    display: flex;
    gap: 8px;
}

.pagination button {
    padding: 9px 12px;
    color: #444;
    background: #f1f1ef;
}

.pagination button:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.modal-overlay {
    position: fixed;
    z-index: 1000;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgb(0 0 0 / 45%);
}

.user-modal {
    width: min(100%, 560px);
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 20px 70px rgb(0 0 0 / 20%);
}

.modal-header {
    padding: 22px 24px;
    border-bottom: 1px solid #eee;
}

.modal-header h2 {
    margin: 0;
    font-size: 20px;
}

.modal-close {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border: 0;
    border-radius: 8px;
    color: #555;
    background: #f3f3f1;
    cursor: pointer;
}

.user-form,
.user-details {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 24px;
}

.user-form label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    color: #444;
    font-size: 13px;
    font-weight: 700;
}

.user-form input {
    width: 100%;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 12px;
    outline: none;
    font: inherit;
    font-size: 14px;
}

.user-form input:focus {
    border-color: #c49a55;
    box-shadow: 0 0 0 3px rgb(196 154 85 / 15%);
}

.user-form small {
    color: #888;
    font-weight: 400;
}

.form-note {
    padding: 12px;
    border-radius: 8px;
    color: #76603a;
    background: #f8f1e5;
    font-size: 12px;
}

.modal-actions {
    justify-content: flex-end;
    padding-top: 6px;
}

.detail-row {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0f0ed;
}

.detail-row span {
    color: #888;
    font-size: 12px;
}

.detail-row strong {
    color: #333;
    font-size: 14px;
    overflow-wrap: anywhere;
}

.barbershop-links h3 {
    margin: 0 0 12px;
    font-size: 14px;
}

.linked-barbershops {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.linked-barbershops > div {
    padding: 12px;
    border: 1px solid #eee;
    border-radius: 8px;
}

.no-links {
    margin: 0;
    color: #888;
    font-size: 13px;
}

.loading-icon {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

@media (max-width: 700px) {
    .module-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .module-header h1 {
        font-size: 25px;
    }

    .pagination {
        align-items: flex-start;
        flex-direction: column;
    }

    .modal-overlay {
        padding: 10px;
    }

    .user-modal {
        max-height: 95vh;
    }

    .modal-header,
    .user-form,
    .user-details {
        padding: 18px;
    }
}
</style>
