<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../services/api';

const services = ref([]);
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

const editingService = ref(null);
const selectedService = ref(null);

const successMessage = ref('');
const errorMessage = ref('');

const emptyForm = () => ({
    name: '',
    description: '',
    price: '',
    duration_minutes: 30,
    professional_ids: [],
    is_active: true,
});

const form = ref(emptyForm());

const professionalOptions = computed(() =>
    professionals.value.map((professional) => ({
        label: professional.name,
        value: professional.id,
    }))
);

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

async function loadProfessionals() {
    try {
        let page = 1;
        let last = 1;
        const results = [];

        do {
            const response = await api.get('/api/professionals', {
                params: {
                    is_active: true,
                    page,
                },
            });

            results.push(...(response.data.data || []));
            last = response.data.last_page || 1;
            page++;
        } while (page <= last);

        professionals.value = results;
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    }
}

async function loadServices(page = 1) {
    loading.value = true;

    try {
        const params = { page };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        if (activeFilter.value !== 'all') {
            params.is_active = activeFilter.value === 'active';
        }

        const response = await api.get('/api/services', { params });

        services.value = response.data.data || [];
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
    loadServices(1);
}

function openCreateDialog() {
    editingService.value = null;
    form.value = emptyForm();
    clearMessages();
    formDialog.value = true;
}

function openEditDialog(service) {
    editingService.value = service;

    form.value = {
        name: service.name || '',
        description: service.description || '',
        price: service.price ?? '',
        duration_minutes: service.duration_minutes || 30,
        professional_ids: (service.professionals || []).map(
            (professional) => professional.id
        ),
        is_active: Boolean(service.is_active),
    };

    clearMessages();
    formDialog.value = true;
}

async function saveService() {
    saving.value = true;
    clearMessages();

    const payload = {
        name: form.value.name.trim(),
        description: form.value.description.trim() || null,
        price: Number(form.value.price),
        duration_minutes: Number(form.value.duration_minutes),
        professional_ids: form.value.professional_ids,
        is_active: form.value.is_active,
    };

    try {
        if (editingService.value) {
            await api.put(
                `/api/services/${editingService.value.id}`,
                payload
            );

            successMessage.value = 'Serviço atualizado com sucesso.';
        } else {
            await api.post('/api/services', payload);

            successMessage.value = 'Serviço cadastrado com sucesso.';
        }

        formDialog.value = false;
        await loadServices(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

function openDeleteDialog(service) {
    selectedService.value = service;
    deleteDialog.value = true;
}

async function deleteService() {
    if (!selectedService.value) {
        return;
    }

    loading.value = true;
    clearMessages();

    try {
        await api.delete(`/api/services/${selectedService.value.id}`);

        deleteDialog.value = false;
        successMessage.value = 'Serviço excluído com sucesso.';

        const page = services.value.length === 1 && currentPage.value > 1
            ? currentPage.value - 1
            : currentPage.value;

        await loadServices(page);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

function formatPrice(price) {
    return Number(price || 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function formatDuration(minutes) {
    const value = Number(minutes);

    if (value < 60) {
        return `${value} min`;
    }

    const hours = Math.floor(value / 60);
    const remainingMinutes = value % 60;

    return remainingMinutes
        ? `${hours}h ${remainingMinutes}min`
        : `${hours}h`;
}

defineExpose({
    openCreateDialog,
});

onMounted(async () => {
    await Promise.all([
        loadServices(),
        loadProfessionals(),
    ]);
});
</script>

<template>
    <div class="services-page">
        <div class="services-heading">
            <div>
                <div class="services-eyebrow">CADASTROS</div>
                <h2>Serviços</h2>
                <p>Gerencie os serviços oferecidos pela barbearia.</p>
            </div>

            <q-btn
                unelevated
                color="primary"
                text-color="dark"
                icon="add"
                label="Novo serviço"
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

        <q-card flat class="services-card">
            <q-card-section class="services-filters">
                <q-input
                    v-model="search"
                    outlined
                    dense
                    clearable
                    placeholder="Pesquisar por nome ou descrição"
                    class="service-search"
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
                        { label: 'Todos os serviços', value: 'all' },
                        { label: 'Ativos', value: 'active' },
                        { label: 'Inativos', value: 'inactive' },
                    ]"
                    class="service-status-filter"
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

            <q-card-section class="services-table-section">
                <div class="services-summary">
                    <span>
                        {{ total }}
                        {{ total === 1 ? 'serviço cadastrado' : 'serviços cadastrados' }}
                    </span>

                    <q-btn
                        flat
                        round
                        dense
                        color="primary"
                        icon="refresh"
                        :loading="loading"
                        @click="loadServices(currentPage)"
                    >
                        <q-tooltip>Atualizar lista</q-tooltip>
                    </q-btn>
                </div>

                <div class="services-table-wrapper">
                    <q-markup-table flat separator="horizontal">
                        <thead>
                            <tr>
                                <th class="text-left">Serviço</th>
                                <th class="text-left">Profissionais</th>
                                <th class="text-right">Preço</th>
                                <th class="text-center">Duração</th>
                                <th class="text-center">Situação</th>
                                <th class="text-right">Ações</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-if="loading">
                                <td colspan="6" class="text-center q-pa-xl">
                                    <q-spinner color="primary" size="32px" />
                                    <div class="q-mt-sm text-grey">
                                        Carregando serviços...
                                    </div>
                                </td>
                            </tr>

                            <tr v-else-if="services.length === 0">
                                <td colspan="6" class="text-center q-pa-xl">
                                    <q-icon
                                        name="design_services"
                                        size="42px"
                                        color="grey-5"
                                    />

                                    <div class="text-weight-medium q-mt-sm">
                                        Nenhum serviço encontrado
                                    </div>

                                    <div class="text-grey text-caption">
                                        Cadastre um serviço ou altere os filtros.
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="service in services"
                                :key="service.id"
                            >
                                <td>
                                    <div class="service-table-name">
                                        {{ service.name }}
                                    </div>

                                    <div
                                        v-if="service.description"
                                        class="text-caption text-grey"
                                    >
                                        {{ service.description }}
                                    </div>
                                </td>

                                <td>
                                    <div
                                        v-if="service.professionals?.length"
                                        class="professional-list"
                                    >
                                        {{ service.professionals.map(item => item.name).join(', ') }}
                                    </div>

                                    <span v-else class="text-grey">
                                        Não definido
                                    </span>
                                </td>

                                <td class="text-right service-price">
                                    {{ formatPrice(service.price) }}
                                </td>

                                <td class="text-center">
                                    {{ formatDuration(service.duration_minutes) }}
                                </td>

                                <td class="text-center">
                                    <q-badge
                                        :color="service.is_active ? 'positive' : 'grey-6'"
                                        :label="service.is_active ? 'Ativo' : 'Inativo'"
                                    />
                                </td>

                                <td class="text-right">
                                    <q-btn
                                        flat
                                        round
                                        dense
                                        color="primary"
                                        icon="edit"
                                        @click="openEditDialog(service)"
                                    >
                                        <q-tooltip>Editar serviço</q-tooltip>
                                    </q-btn>

                                    <q-btn
                                        flat
                                        round
                                        dense
                                        color="negative"
                                        icon="delete_outline"
                                        @click="openDeleteDialog(service)"
                                    >
                                        <q-tooltip>Excluir serviço</q-tooltip>
                                    </q-btn>
                                </td>
                            </tr>
                        </tbody>
                    </q-markup-table>
                </div>

                <div
                    v-if="lastPage > 1"
                    class="services-pagination"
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
                        @update:model-value="loadServices"
                    />
                </div>
            </q-card-section>
        </q-card>

        <q-dialog v-model="formDialog" persistent>
            <q-card class="service-dialog">
                <q-card-section>
                    <div class="text-h6">
                        {{ editingService ? 'Editar serviço' : 'Novo serviço' }}
                    </div>

                    <div class="text-caption text-grey">
                        Preencha os dados do serviço.
                    </div>
                </q-card-section>

                <q-separator />

                <q-form @submit.prevent="saveService">
                    <q-card-section class="q-gutter-md">
                        <q-input
                            v-model="form.name"
                            outlined
                            label="Nome do serviço *"
                            maxlength="150"
                            :rules="[value => !!value?.trim() || 'Informe o nome do serviço.']"
                            lazy-rules
                        />

                        <q-input
                            v-model="form.description"
                            outlined
                            label="Descrição"
                            type="textarea"
                            rows="2"
                        />

                        <div class="row q-col-gutter-md">
                            <div class="col-6">
                                <q-input
                                    v-model="form.price"
                                    outlined
                                    label="Preço (R$) *"
                                    type="number"
                                    min="0"
                                    max="99999999.99"
                                    step="0.01"
                                    :rules="[
                                        value => value !== '' && value !== null && Number(value) >= 0
                                            || 'Informe um preço válido.'
                                    ]"
                                    lazy-rules
                                />
                            </div>

                            <div class="col-6">
                                <q-input
                                    v-model="form.duration_minutes"
                                    outlined
                                    label="Duração (min) *"
                                    type="number"
                                    min="1"
                                    max="65535"
                                    step="1"
                                    :rules="[
                                        value => Number.isInteger(Number(value)) && Number(value) >= 1
                                            || 'Informe uma duração válida.'
                                    ]"
                                    lazy-rules
                                />
                            </div>
                        </div>

                        <q-select
                            v-model="form.professional_ids"
                            outlined
                            multiple
                            use-chips
                            emit-value
                            map-options
                            :options="professionalOptions"
                            label="Profissionais que realizam o serviço"
                            hint="Você pode selecionar mais de um profissional."
                            clearable
                        />

                        <div
                            v-if="professionals.length === 0"
                            class="text-caption text-grey"
                        >
                            Nenhum profissional ativo cadastrado.
                        </div>

                        <q-toggle
                            v-model="form.is_active"
                            label="Serviço ativo"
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
                            :label="editingService ? 'Salvar alterações' : 'Cadastrar serviço'"
                            type="submit"
                            no-caps
                            :loading="saving"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>

        <q-dialog v-model="deleteDialog">
            <q-card class="service-delete-dialog">
                <q-card-section>
                    <div class="text-h6">Excluir serviço?</div>

                    <p class="text-grey-7 q-mb-none">
                        Deseja realmente excluir
                        <strong>{{ selectedService?.name }}</strong>?
                        O serviço será removido da listagem, mas seus dados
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
                        @click="deleteService"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped>
.services-page {
    width: 100%;
}

.services-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.services-eyebrow {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.services-heading h2 {
    margin: 7px 0;
    font-size: 25px;
    font-weight: 700;
}

.services-heading p {
    margin: 0;
    color: #888;
    font-size: 13px;
}

.services-card {
    border: 1px solid #ededed;
    border-radius: 12px;
    background: #fff;
}

.services-filters {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.service-search {
    flex: 1;
    min-width: 220px;
}

.service-status-filter {
    width: 190px;
}

.services-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #777;
    font-size: 12px;
    margin-bottom: 12px;
}

.services-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.services-table-wrapper table {
    min-width: 850px;
}

.service-table-name {
    font-weight: 700;
    color: #292929;
}

.professional-list {
    max-width: 220px;
    white-space: normal;
}

.service-price {
    font-weight: 700;
}

.services-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.service-dialog {
    width: 100%;
    max-width: 540px;
    border-radius: 12px;
}

.service-delete-dialog {
    width: 100%;
    max-width: 420px;
    border-radius: 12px;
}

@media (max-width: 600px) {
    .services-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .services-filters {
        align-items: stretch;
        flex-direction: column;
    }

    .service-status-filter {
        width: 100%;
    }

    .services-filters > .q-btn {
        align-self: flex-start;
    }
}
</style>
