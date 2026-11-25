<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';

const customers = ref([]);
const loading = ref(false);
const saving = ref(false);

const search = ref('');
const activeFilter = ref('all');

const currentPage = ref(1);
const lastPage = ref(1);
const total = ref(0);

const formDialog = ref(false);
const deleteDialog = ref(false);
const editingCustomer = ref(null);
const selectedCustomer = ref(null);

const successMessage = ref('');
const errorMessage = ref('');

const emptyForm = () => ({
    name: '',
    phone: '',
    email: '',
    birth_date: '',
    notes: '',
    is_active: true,
});

const form = ref(emptyForm());

function clearMessages() {
    successMessage.value = '';
    errorMessage.value = '';
}

function getErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    if (validationErrors) {
        return Object.values(validationErrors).flat().join(' ');
    }

    return error.response?.data?.message ||
        'Ocorreu um erro. Tente novamente.';
}

async function loadCustomers(page = 1) {
    loading.value = true;

    try {
        const params = {
            page,
        };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        if (activeFilter.value !== 'all') {
            params.is_active = activeFilter.value === 'active';
        }

        const response = await api.get('/api/customers', { params });

        customers.value = response.data.data || [];
        currentPage.value = response.data.current_page || 1;
        lastPage.value = response.data.last_page || 1;
        total.value = response.data.total || 0;
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    loadCustomers(1);
}

function openCreateDialog() {
    editingCustomer.value = null;
    form.value = emptyForm();
    clearMessages();
    formDialog.value = true;
}

function openEditDialog(customer) {
    editingCustomer.value = customer;

    form.value = {
        name: customer.name || '',
        phone: customer.phone || '',
        email: customer.email || '',
        birth_date: customer.birth_date
            ? String(customer.birth_date).substring(0, 10)
            : '',
        notes: customer.notes || '',
        is_active: Boolean(customer.is_active),
    };

    clearMessages();
    formDialog.value = true;
}

async function saveCustomer() {
    saving.value = true;
    clearMessages();

    const payload = {
        name: form.value.name.trim(),
        phone: form.value.phone.trim(),
        email: form.value.email.trim() || null,
        birth_date: form.value.birth_date || null,
        notes: form.value.notes.trim() || null,
        is_active: form.value.is_active,
    };

    try {
        if (editingCustomer.value) {
            await api.put(
                `/api/customers/${editingCustomer.value.id}`,
                payload
            );

            successMessage.value = 'Cliente atualizado com sucesso.';
        } else {
            await api.post('/api/customers', payload);

            successMessage.value = 'Cliente cadastrado com sucesso.';
        }

        formDialog.value = false;
        await loadCustomers(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

function openDeleteDialog(customer) {
    selectedCustomer.value = customer;
    deleteDialog.value = true;
}

async function deleteCustomer() {
    if (!selectedCustomer.value) {
        return;
    }

    loading.value = true;
    clearMessages();

    try {
        await api.delete(
            `/api/customers/${selectedCustomer.value.id}`
        );

        deleteDialog.value = false;
        successMessage.value = 'Cliente excluído com sucesso.';

        const page = customers.value.length === 1 && currentPage.value > 1
            ? currentPage.value - 1
            : currentPage.value;

        await loadCustomers(page);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

function formatDate(date) {
    if (!date) {
        return '—';
    }

    const parts = String(date).substring(0, 10).split('-');

    if (parts.length !== 3) {
        return '—';
    }

    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

defineExpose({
    openCreateDialog,
});

onMounted(() => loadCustomers());
</script>

<template>
    <div class="customers-page">
        <div class="customers-heading">
            <div>
                <div class="customers-eyebrow">CADASTROS</div>
                <h2>Clientes</h2>
                <p>Gerencie os clientes da sua barbearia.</p>
            </div>

            <q-btn
                unelevated
                color="primary"
                text-color="dark"
                icon="person_add"
                label="Novo cliente"
                no-caps
                @click="openCreateDialog"
            />
        </div>

        <q-banner
            v-if="successMessage"
            rounded
            class="bg-green-1 text-positive q-mb-md"
        >
            {{ successMessage }}
            <template v-slot:action>
                <q-btn
                    flat
                    dense
                    icon="close"
                    color="positive"
                    @click="successMessage = ''"
                />
            </template>
        </q-banner>

        <q-banner
            v-if="errorMessage"
            rounded
            class="bg-red-1 text-negative q-mb-md"
        >
            {{ errorMessage }}
            <template v-slot:action>
                <q-btn
                    flat
                    dense
                    icon="close"
                    color="negative"
                    @click="errorMessage = ''"
                />
            </template>
        </q-banner>

        <q-card flat class="customers-card">
            <q-card-section class="customers-filters">
                <q-input
                    v-model="search"
                    outlined
                    dense
                    clearable
                    placeholder="Pesquisar por nome ou telefone"
                    class="customer-search"
                    @keyup.enter="applyFilters"
                    @clear="applyFilters"
                >
                    <template v-slot:prepend>
                        <q-icon name="search" />
                    </template>
                </q-input>

                <q-select
                    v-model="activeFilter"
                    outlined
                    dense
                    emit-value
                    map-options
                    :options="[
                        { label: 'Todos os clientes', value: 'all' },
                        { label: 'Ativos', value: 'active' },
                        { label: 'Inativos', value: 'inactive' },
                    ]"
                    class="customer-status-filter"
                    @update:model-value="applyFilters"
                />

                <q-btn
                    outline
                    color="primary"
                    icon="search"
                    label="Pesquisar"
                    no-caps
                    @click="applyFilters"
                />
            </q-card-section>

            <q-separator />

            <q-card-section class="customers-table-section">
                <div class="customers-summary">
                    <span>
                        {{ total }}
                        {{ total === 1 ? 'cliente cadastrado' : 'clientes cadastrados' }}
                    </span>

                    <q-btn
                        flat
                        round
                        dense
                        color="primary"
                        icon="refresh"
                        :loading="loading"
                        @click="loadCustomers(currentPage)"
                    >
                        <q-tooltip>Atualizar lista</q-tooltip>
                    </q-btn>
                </div>

                <div class="customers-table-wrapper">
                    <q-markup-table flat separator="horizontal">
                        <thead>
                            <tr>
                                <th class="text-left">Cliente</th>
                                <th class="text-left">Telefone</th>
                                <th class="text-left">E-mail</th>
                                <th class="text-left">Nascimento</th>
                                <th class="text-center">Situação</th>
                                <th class="text-right">Ações</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-if="loading">
                                <td colspan="6" class="text-center q-pa-xl">
                                    <q-spinner color="primary" size="32px" />
                                    <div class="q-mt-sm text-grey">
                                        Carregando clientes...
                                    </div>
                                </td>
                            </tr>

                            <tr v-else-if="customers.length === 0">
                                <td colspan="6" class="text-center q-pa-xl">
                                    <q-icon
                                        name="people_outline"
                                        size="42px"
                                        color="grey-5"
                                    />
                                    <div class="text-weight-medium q-mt-sm">
                                        Nenhum cliente encontrado
                                    </div>
                                    <div class="text-grey text-caption">
                                        Cadastre um cliente ou altere os filtros da pesquisa.
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="customer in customers"
                                :key="customer.id"
                            >
                                <td>
                                    <div class="customer-table-name">
                                        {{ customer.name }}
                                    </div>
                                </td>

                                <td>{{ customer.phone }}</td>

                                <td>{{ customer.email || '—' }}</td>

                                <td>{{ formatDate(customer.birth_date) }}</td>

                                <td class="text-center">
                                    <q-badge
                                        :color="customer.is_active ? 'positive' : 'grey-6'"
                                        :label="customer.is_active ? 'Ativo' : 'Inativo'"
                                    />
                                </td>

                                <td class="text-right">
                                    <q-btn
                                        flat
                                        round
                                        dense
                                        color="primary"
                                        icon="edit"
                                        @click="openEditDialog(customer)"
                                    >
                                        <q-tooltip>Editar cliente</q-tooltip>
                                    </q-btn>

                                    <q-btn
                                        flat
                                        round
                                        dense
                                        color="negative"
                                        icon="delete_outline"
                                        @click="openDeleteDialog(customer)"
                                    >
                                        <q-tooltip>Excluir cliente</q-tooltip>
                                    </q-btn>
                                </td>
                            </tr>
                        </tbody>
                    </q-markup-table>
                </div>

                <div
                    v-if="lastPage > 1"
                    class="customers-pagination"
                >
                    <span class="text-caption text-grey">
                        Página {{ currentPage }} de {{ lastPage }}
                    </span>

                    <q-pagination
                        v-model="currentPage"
                        :max="lastPage"
                        :max-pages="5"
                        direction-links
                        boundary-links
                        color="primary"
                        @update:model-value="loadCustomers"
                    />
                </div>
            </q-card-section>
        </q-card>

        <q-dialog v-model="formDialog" persistent>
            <q-card class="customer-dialog">
                <q-card-section>
                    <div class="text-h6">
                        {{ editingCustomer ? 'Editar cliente' : 'Novo cliente' }}
                    </div>

                    <div class="text-caption text-grey">
                        Preencha os dados do cliente.
                    </div>
                </q-card-section>

                <q-separator />

                <q-form @submit.prevent="saveCustomer">
                    <q-card-section class="q-gutter-md">
                        <q-input
                            v-model="form.name"
                            outlined
                            label="Nome completo *"
                            maxlength="150"
                            :rules="[value => !!value?.trim() || 'Informe o nome do cliente.']"
                            lazy-rules
                        />

                        <q-input
                            v-model="form.phone"
                            outlined
                            label="Telefone *"
                            mask="(##) #####-####"
                            unmasked-value
                            :rules="[value => !!value?.trim() || 'Informe o telefone.']"
                            lazy-rules
                        />

                        <q-input
                            v-model="form.email"
                            outlined
                            label="E-mail"
                            type="email"
                        />

                        <q-input
                            v-model="form.birth_date"
                            outlined
                            label="Data de nascimento"
                            type="date"
                            stack-label
                        />

                        <q-input
                            v-model="form.notes"
                            outlined
                            label="Observações"
                            type="textarea"
                            rows="3"
                        />

                        <q-toggle
                            v-model="form.is_active"
                            label="Cliente ativo"
                            color="primary"
                        />
                    </q-card-section>

                    <q-separator />

                    <q-card-actions align="right" class="q-pa-md">
                        <q-btn
                            flat
                            label="Cancelar"
                            color="grey-7"
                            no-caps
                            v-close-popup
                            :disable="saving"
                        />

                        <q-btn
                            unelevated
                            color="primary"
                            text-color="dark"
                            :label="editingCustomer ? 'Salvar alterações' : 'Cadastrar cliente'"
                            type="submit"
                            no-caps
                            :loading="saving"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>

        <q-dialog v-model="deleteDialog">
            <q-card class="customer-delete-dialog">
                <q-card-section>
                    <div class="text-h6">Excluir cliente?</div>

                    <p class="text-grey-7 q-mb-none">
                        Deseja realmente excluir
                        <strong>{{ selectedCustomer?.name }}</strong>?
                        O cliente será removido da listagem, mas seus dados
                        permanecerão no banco de dados.
                    </p>
                </q-card-section>

                <q-card-actions align="right" class="q-pa-md">
                    <q-btn
                        flat
                        label="Cancelar"
                        color="grey-7"
                        no-caps
                        v-close-popup
                    />

                    <q-btn
                        unelevated
                        label="Excluir"
                        color="negative"
                        no-caps
                        :loading="loading"
                        @click="deleteCustomer"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped>
.customers-page {
    width: 100%;
}

.customers-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.customers-eyebrow {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.customers-heading h2 {
    margin: 7px 0;
    font-size: 25px;
    font-weight: 700;
}

.customers-heading p {
    margin: 0;
    color: #888;
    font-size: 13px;
}

.customers-card {
    border: 1px solid #ededed;
    border-radius: 12px;
    background: #fff;
}

.customers-filters {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.customer-search {
    flex: 1;
    min-width: 220px;
}

.customer-status-filter {
    width: 190px;
}

.customers-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #777;
    font-size: 12px;
    margin-bottom: 12px;
}

.customers-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.customers-table-wrapper table {
    min-width: 760px;
}

.customer-table-name {
    font-weight: 700;
    color: #292929;
}

.customers-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.customer-dialog {
    width: 100%;
    max-width: 520px;
    border-radius: 12px;
}

.customer-delete-dialog {
    width: 100%;
    max-width: 420px;
    border-radius: 12px;
}

@media (max-width: 600px) {
    .customers-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .customers-filters {
        align-items: stretch;
        flex-direction: column;
    }

    .customer-status-filter {
        width: 100%;
    }

    .customers-filters > .q-btn {
        align-self: flex-start;
    }
}
</style>
