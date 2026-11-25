<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';

const professionals = ref([]);

const loading = ref(false);
const saving = ref(false);

const search = ref('');
const activeFilter = ref('all');

const currentPage = ref(1);
const lastPage = ref(1);
const total = ref(0);

const formDialog = ref(false);
const deleteDialog = ref(false);

const editingProfessional = ref(null);
const selectedProfessional = ref(null);

const successMessage = ref('');
const errorMessage = ref('');

const filterOptions = [
    { label: 'Todos', value: 'all' },
    { label: 'Ativos', value: 'active' },
    { label: 'Inativos', value: 'inactive' },
];

const columns = [
    {
        name: 'name',
        label: 'Profissional',
        field: 'name',
        align: 'left',
        sortable: true,
    },
    {
        name: 'phone',
        label: 'Telefone',
        field: 'phone',
        align: 'left',
    },
    {
        name: 'email',
        label: 'E-mail',
        field: 'email',
        align: 'left',
    },
    {
        name: 'status',
        label: 'Status',
        field: 'is_active',
        align: 'center',
    },
    {
        name: 'actions',
        label: 'Ações',
        field: 'actions',
        align: 'center',
    },
];

function emptyForm() {
    return {
        name: '',
        phone: '',
        email: '',
        bio: '',
        is_active: true,
    };
}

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

async function loadProfessionals(page = 1) {
    loading.value = true;
    errorMessage.value = '';

    try {
        const params = { page };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        if (activeFilter.value !== 'all') {
            params.is_active = activeFilter.value === 'active';
        }

        const response = await api.get('/api/professionals', { params });

        professionals.value = response.data.data || [];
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
    clearMessages();
    loadProfessionals(1);
}

function openCreateDialog() {
    editingProfessional.value = null;
    form.value = emptyForm();
    clearMessages();
    formDialog.value = true;
}

function openEditDialog(professional) {
    editingProfessional.value = professional;

    form.value = {
        name: professional.name || '',
        phone: professional.phone || '',
        email: professional.email || '',
        bio: professional.bio || '',
        is_active: Boolean(professional.is_active),
    };

    clearMessages();
    formDialog.value = true;
}

async function saveProfessional() {
    saving.value = true;
    clearMessages();

    const payload = {
        name: form.value.name.trim(),
        phone: form.value.phone.trim() || null,
        email: form.value.email.trim() || null,
        bio: form.value.bio.trim() || null,
        is_active: form.value.is_active,
    };

    try {
        if (editingProfessional.value) {
            await api.put(
                `/api/professionals/${editingProfessional.value.id}`,
                payload
            );

            successMessage.value = 'Profissional atualizado com sucesso.';
        } else {
            await api.post('/api/professionals', payload);

            successMessage.value = 'Profissional cadastrado com sucesso.';
        }

        formDialog.value = false;

        await loadProfessionals(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

function openDeleteDialog(professional) {
    selectedProfessional.value = professional;
    deleteDialog.value = true;
}

async function deleteProfessional() {
    if (!selectedProfessional.value) {
        return;
    }

    loading.value = true;
    clearMessages();

    try {
        await api.delete(
            `/api/professionals/${selectedProfessional.value.id}`
        );

        deleteDialog.value = false;
        successMessage.value = 'Profissional excluído com sucesso.';

        const page = professionals.value.length === 1 && currentPage.value > 1
            ? currentPage.value - 1
            : currentPage.value;

        await loadProfessionals(page);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
        selectedProfessional.value = null;
    }
}

function closeFormDialog() {
    formDialog.value = false;
    editingProfessional.value = null;
    form.value = emptyForm();
    clearMessages();
}

function changePage(page) {
    loadProfessionals(page);
}

defineExpose({
    openCreateDialog,
});

onMounted(() => {
    loadProfessionals();
});
</script>

<template>
    <div class="professionals-page">

        <div class="page-header">
            <div>
                <h1>Profissionais</h1>
                <p>Gerencie os profissionais da sua barbearia.</p>
            </div>

            <q-btn
                unelevated
                no-caps
                icon="person_add"
                label="Novo profissional"
                class="primary-button"
                @click="openCreateDialog"
            />
        </div>

        <q-banner
            v-if="successMessage"
            rounded
            class="bg-green-1 text-green-9 q-mb-md"
        >
            <template #avatar>
                <q-icon name="check_circle" color="positive" />
            </template>

            {{ successMessage }}

            <template #action>
                <q-btn
                    flat
                    round
                    dense
                    icon="close"
                    @click="successMessage = ''"
                />
            </template>
        </q-banner>

        <q-banner
            v-if="errorMessage"
            rounded
            class="bg-red-1 text-negative q-mb-md"
        >
            <template #avatar>
                <q-icon name="error" color="negative" />
            </template>

            {{ errorMessage }}

            <template #action>
                <q-btn
                    flat
                    round
                    dense
                    icon="close"
                    @click="errorMessage = ''"
                />
            </template>
        </q-banner>

        <q-card flat bordered class="content-card">

            <div class="filters-area">
                <q-input
                    v-model="search"
                    outlined
                    dense
                    clearable
                    placeholder="Buscar profissional..."
                    class="search-input"
                    @keyup.enter="applyFilters"
                    @clear="applyFilters"
                >
                    <template #prepend>
                        <q-icon name="search" />
                    </template>
                </q-input>

                <q-select
                    v-model="activeFilter"
                    outlined
                    dense
                    emit-value
                    map-options
                    :options="filterOptions"
                    label="Situação"
                    class="filter-select"
                    @update:model-value="applyFilters"
                />

                <q-btn
                    flat
                    round
                    color="primary"
                    icon="search"
                    @click="applyFilters"
                >
                    <q-tooltip>Pesquisar</q-tooltip>
                </q-btn>
            </div>

            <q-separator />

            <q-table
                flat
                :rows="professionals"
                :columns="columns"
                row-key="id"
                :loading="loading"
                :pagination="{ rowsPerPage: 0 }"
                hide-pagination
                no-data-label="Nenhum profissional encontrado."
                class="professionals-table"
            >
                <template #body-cell-name="props">
                    <q-td :props="props">
                        <div class="professional-name">
                            <q-avatar
                                color="grey-3"
                                text-color="dark"
                                size="36px"
                            >
                                <q-icon name="person" />
                            </q-avatar>

                            <div>
                                <strong>{{ props.row.name }}</strong>

                                <div
                                    v-if="props.row.bio"
                                    class="professional-bio"
                                >
                                    {{ props.row.bio }}
                                </div>
                            </div>
                        </div>
                    </q-td>
                </template>

                <template #body-cell-phone="props">
                    <q-td :props="props">
                        {{ props.row.phone || 'Não informado' }}
                    </q-td>
                </template>

                <template #body-cell-email="props">
                    <q-td :props="props">
                        {{ props.row.email || 'Não informado' }}
                    </q-td>
                </template>

                <template #body-cell-status="props">
                    <q-td :props="props">
                        <q-badge
                            :color="props.row.is_active ? 'positive' : 'grey-6'"
                            :label="props.row.is_active ? 'Ativo' : 'Inativo'"
                            rounded
                        />
                    </q-td>
                </template>

                <template #body-cell-actions="props">
                    <q-td :props="props">
                        <div class="row justify-center no-wrap">
                            <q-btn
                                flat
                                round
                                dense
                                color="primary"
                                icon="edit"
                                @click="openEditDialog(props.row)"
                            >
                                <q-tooltip>Editar profissional</q-tooltip>
                            </q-btn>

                            <q-btn
                                flat
                                round
                                dense
                                color="negative"
                                icon="delete"
                                @click="openDeleteDialog(props.row)"
                            >
                                <q-tooltip>Excluir profissional</q-tooltip>
                            </q-btn>
                        </div>
                    </q-td>
                </template>

                <template #loading>
                    <q-inner-loading showing color="primary" />
                </template>
            </q-table>

            <q-separator />

            <div class="pagination-area">
                <span>
                    {{ total }} profissional(is) cadastrado(s)
                </span>

                <q-pagination
                    v-if="lastPage > 1"
                    :model-value="currentPage"
                    :max="lastPage"
                    :max-pages="5"
                    direction-links
                    boundary-links
                    color="primary"
                    @update:model-value="changePage"
                />
            </div>

        </q-card>

        <!-- Cadastro e edição -->
        <q-dialog
            v-model="formDialog"
            persistent
            @hide="closeFormDialog"
        >
            <q-card class="professional-dialog">

                <q-card-section>
                    <div class="dialog-title">
                        {{ editingProfessional ? 'Editar profissional' : 'Novo profissional' }}
                    </div>

                    <div class="dialog-subtitle">
                        Preencha os dados do profissional.
                    </div>
                </q-card-section>

                <q-separator />

                <q-form @submit.prevent="saveProfessional">

                    <q-card-section class="q-gutter-md">

                        <q-input
                            v-model="form.name"
                            outlined
                            autofocus
                            label="Nome completo *"
                            maxlength="150"
                            :rules="[
                                val => !!val?.trim() || 'Informe o nome do profissional.'
                            ]"
                        />

                        <q-input
                            v-model="form.phone"
                            outlined
                            label="Telefone"
                            maxlength="20"
                            placeholder="(71) 99999-9999"
                        />

                        <q-input
                            v-model="form.email"
                            outlined
                            type="email"
                            label="E-mail"
                            maxlength="255"
                        />

                        <q-input
                            v-model="form.bio"
                            outlined
                            type="textarea"
                            label="Descrição"
                            rows="3"
                            maxlength="2000"
                            placeholder="Informações adicionais sobre o profissional..."
                        />

                        <q-toggle
                            v-model="form.is_active"
                            label="Profissional ativo"
                            color="positive"
                        />

                    </q-card-section>

                    <q-separator />

                    <q-card-actions align="right" class="q-pa-md">

                        <q-btn
                            flat
                            no-caps
                            label="Cancelar"
                            color="grey-7"
                            :disable="saving"
                            v-close-popup
                        />

                        <q-btn
                            unelevated
                            no-caps
                            type="submit"
                            :label="editingProfessional ? 'Salvar alterações' : 'Cadastrar profissional'"
                            class="primary-button"
                            :loading="saving"
                        />

                    </q-card-actions>

                </q-form>
            </q-card>
        </q-dialog>

        <!-- Confirmação de exclusão -->
        <q-dialog v-model="deleteDialog">
            <q-card class="delete-dialog">

                <q-card-section class="row items-center q-pb-none">
                    <q-avatar
                        icon="warning"
                        color="red-1"
                        text-color="negative"
                        size="48px"
                    />

                    <div class="q-ml-md">
                        <div class="dialog-title">Excluir profissional</div>
                        <div class="dialog-subtitle">
                            Confirme a exclusão deste cadastro.
                        </div>
                    </div>
                </q-card-section>

                <q-card-section>
                    Tem certeza de que deseja excluir
                    <strong>{{ selectedProfessional?.name }}</strong>?
                </q-card-section>

                <q-card-actions align="right" class="q-pa-md">
                    <q-btn
                        flat
                        no-caps
                        label="Cancelar"
                        color="grey-7"
                        v-close-popup
                    />

                    <q-btn
                        unelevated
                        no-caps
                        label="Excluir"
                        color="negative"
                        :loading="loading"
                        @click="deleteProfessional"
                    />
                </q-card-actions>

            </q-card>
        </q-dialog>

    </div>
</template>

<style scoped>
.professionals-page {
    width: 100%;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}

.page-header h1 {
    margin: 0;
    font-size: 25px;
    font-weight: 700;
    color: #252525;
}

.page-header p {
    margin: 6px 0 0;
    color: #777;
    font-size: 14px;
}

.primary-button {
    background: #c49a55;
    color: #fff;
    font-weight: 600;
    border-radius: 8px;
}

.content-card {
    border-radius: 12px;
    border-color: #e9e9e9;
    overflow: hidden;
}

.filters-area {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px;
}

.search-input {
    flex: 1;
    max-width: 420px;
}

.filter-select {
    width: 160px;
}

.professionals-table {
    min-height: 180px;
}

.professional-name {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 180px;
}

.professional-name strong {
    color: #252525;
    font-weight: 600;
}

.professional-bio {
    color: #888;
    font-size: 12px;
    margin-top: 3px;
    max-width: 260px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pagination-area {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 20px;
    color: #777;
    font-size: 13px;
}

.professional-dialog {
    width: 100%;
    max-width: 500px;
    border-radius: 12px;
}

.delete-dialog {
    width: 100%;
    max-width: 420px;
    border-radius: 12px;
}

.dialog-title {
    font-size: 19px;
    font-weight: 700;
    color: #252525;
}

.dialog-subtitle {
    margin-top: 4px;
    font-size: 13px;
    color: #888;
}

@media (max-width: 600px) {
    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .filters-area {
        flex-wrap: wrap;
    }

    .search-input {
        max-width: 100%;
        width: 100%;
    }

    .filter-select {
        flex: 1;
    }

    .pagination-area {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
