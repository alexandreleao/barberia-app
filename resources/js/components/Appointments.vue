<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../services/api';

const appointments = ref([]);
const customers = ref([]);
const professionals = ref([]);
const services = ref([]);

const loading = ref(false);
const saving = ref(false);
const actionLoading = ref(false);

const searchCustomer = ref(null);
const professionalFilter = ref(null);
const statusFilter = ref('all');
const dateFilter = ref('');

const currentPage = ref(1);
const lastPage = ref(1);
const total = ref(0);

const formDialog = ref(false);
const detailsDialog = ref(false);
const cancelDialog = ref(false);

const editingAppointment = ref(null);
const selectedAppointment = ref(null);
const cancellationReason = ref('');

const successMessage = ref('');
const errorMessage = ref('');

const emptyForm = () => ({
    customer_id: null,
    professional_id: null,
    service_ids: [],
    date: getToday(),
    time: '09:00',
    notes: '',
});

const form = ref(emptyForm());

const customerOptions = computed(() =>
    customers.value.map((customer) => ({
        label: `${customer.name}${customer.phone ? ` · ${customer.phone}` : ''}`,
        value: customer.id,
    }))
);

const professionalOptions = computed(() =>
    professionals.value.map((professional) => ({
        label: professional.name,
        value: professional.id,
    }))
);

const serviceOptions = computed(() =>
    services.value.map((service) => ({
        label: `${service.name} · ${formatCurrency(service.price)} · ${service.duration_minutes} min`,
        value: service.id,
    }))
);

const statusOptions = [
    { label: 'Todas as situações', value: 'all' },
    { label: 'Agendado', value: 'scheduled' },
    { label: 'Confirmado', value: 'confirmed' },
    { label: 'Cancelado', value: 'cancelled' },
];

function getToday() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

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

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const parts = String(value).substring(0, 10).split('-');

    if (parts.length !== 3) {
        return '—';
    }

    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function formatTime(value) {
    if (!value) {
        return '—';
    }

    return String(value).substring(11, 16);
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function statusLabel(status) {
    const labels = {
        scheduled: 'Agendado',
        confirmed: 'Confirmado',
        cancelled: 'Cancelado',
    };

    return labels[status] || status || '—';
}

function statusColor(status) {
    const colors = {
        scheduled: 'warning',
        confirmed: 'positive',
        cancelled: 'negative',
    };

    return colors[status] || 'grey';
}

function appointmentServices(appointment) {
    return appointment.appointment_services || appointment.appointmentServices || [];
}

function appointmentServiceNames(appointment) {
    const items = appointmentServices(appointment);

    if (!items.length) {
        return '—';
    }

    return items.map((item) =>
        item.service?.name || item.service_name || 'Serviço'
    ).join(', ');
}

function appointmentTotal(appointment) {
    return appointmentServices(appointment).reduce((totalValue, item) => {
        return totalValue +
            Number(item.unit_price || 0) * Number(item.quantity || 1);
    }, 0);
}

async function loadResources() {
    try {
        const [customerResponse, professionalResponse, serviceResponse] =
            await Promise.all([
                api.get('/api/customers', { params: { is_active: true, per_page: 100 } }),
                api.get('/api/professionals', { params: { is_active: true, per_page: 100 } }),
                api.get('/api/services', { params: { is_active: true, per_page: 100 } }),
            ]);

        customers.value = customerResponse.data.data || [];
        professionals.value = professionalResponse.data.data || [];
        services.value = serviceResponse.data.data || [];
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    }
}

async function loadAppointments(page = 1) {
    loading.value = true;
    clearMessages();

    try {
        const params = { page };

        if (searchCustomer.value) {
            params.customer_id = searchCustomer.value;
        }

        if (professionalFilter.value) {
            params.professional_id = professionalFilter.value;
        }

        if (statusFilter.value !== 'all') {
            params.status = statusFilter.value;
        }

        if (dateFilter.value) {
            params.date = dateFilter.value;
        }

        const response = await api.get('/api/appointments', { params });

        appointments.value = response.data.data || [];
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
    loadAppointments(1);
}

function clearFilters() {
    searchCustomer.value = null;
    professionalFilter.value = null;
    statusFilter.value = 'all';
    dateFilter.value = '';
    loadAppointments(1);
}

function openCreateDialog() {
    editingAppointment.value = null;
    form.value = emptyForm();
    clearMessages();
    formDialog.value = true;
}

function openEditDialog(appointment) {
    if (appointment.status === 'cancelled') {
        errorMessage.value = 'Agendamentos cancelados não podem ser editados.';
        detailsDialog.value = false;
        return;
    }

    editingAppointment.value = appointment;

    const items = appointmentServices(appointment);

    form.value = {
        customer_id: appointment.customer_id || appointment.customer?.id || null,
        professional_id: appointment.professional_id || appointment.professional?.id || null,
        service_ids: items.map((item) => item.service_id || item.service?.id).filter(Boolean),
        date: appointment.start_at ? String(appointment.start_at).substring(0, 10) : getToday(),
        time: formatTime(appointment.start_at) === '—' ? '09:00' : formatTime(appointment.start_at),
        notes: appointment.notes || '',
    };

    detailsDialog.value = false;
    clearMessages();
    formDialog.value = true;
}

async function saveAppointment() {
    saving.value = true;
    clearMessages();

    const payload = {
        customer_id: form.value.customer_id,
        professional_id: form.value.professional_id,
        start_at: `${form.value.date} ${form.value.time}:00`,
        notes: form.value.notes.trim() || null,
        services: form.value.service_ids.map((serviceId) => ({
            service_id: serviceId,
            quantity: 1,
        })),
    };

    try {
        if (editingAppointment.value) {
            await api.put(
                `/api/appointments/${editingAppointment.value.id}`,
                payload
            );
            successMessage.value = 'Agendamento atualizado com sucesso.';
        } else {
            await api.post('/api/appointments', payload);
            successMessage.value = 'Agendamento cadastrado com sucesso.';
        }

        formDialog.value = false;
        await loadAppointments(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

async function openDetails(appointment) {
    loading.value = true;
    clearMessages();

    try {
        const response = await api.get(`/api/appointments/${appointment.id}`);
        selectedAppointment.value = response.data.appointment || response.data;
        detailsDialog.value = true;
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

async function confirmAppointment(appointment) {
    actionLoading.value = true;
    clearMessages();

    try {
        await api.post(`/api/appointments/${appointment.id}/confirm`);
        detailsDialog.value = false;
        successMessage.value = 'Agendamento confirmado com sucesso.';
        await loadAppointments(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        actionLoading.value = false;
    }
}

function openCancelDialog(appointment) {
    selectedAppointment.value = appointment;
    cancellationReason.value = '';
    cancelDialog.value = true;
}

async function cancelAppointment() {
    if (!selectedAppointment.value) {
        return;
    }

    actionLoading.value = true;
    clearMessages();

    try {
        await api.post(
            `/api/appointments/${selectedAppointment.value.id}/cancel`,
            {
                cancellation_reason: cancellationReason.value.trim() || null,
            }
        );

        cancelDialog.value = false;
        detailsDialog.value = false;
        successMessage.value = 'Agendamento cancelado com sucesso.';
        await loadAppointments(currentPage.value);
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        actionLoading.value = false;
    }
}

defineExpose({
    openCreateDialog,
});

onMounted(async () => {
    await loadResources();
    await loadAppointments();
});
</script>

<template>
    <div class="appointments-page">
        <div class="appointments-heading">
            <div>
                <div class="appointments-eyebrow">ATENDIMENTO</div>
                <h2>Agendamentos</h2>
                <p>Consulte e gerencie os agendamentos da sua barbearia.</p>
            </div>

            <q-btn
                unelevated
                color="primary"
                text-color="dark"
                icon="add"
                label="Novo agendamento"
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

        <q-card flat class="appointments-card">
            <q-card-section class="appointments-filters">
                <q-select
                    v-model="searchCustomer"
                    outlined
                    dense
                    clearable
                    emit-value
                    map-options
                    use-input
                    input-debounce="250"
                    label="Cliente"
                    :options="customerOptions"
                    class="filter-customer"
                    @update:model-value="applyFilters"
                />

                <q-select
                    v-model="professionalFilter"
                    outlined
                    dense
                    clearable
                    emit-value
                    map-options
                    label="Profissional"
                    :options="professionalOptions"
                    class="filter-professional"
                    @update:model-value="applyFilters"
                />

                <q-select
                    v-model="statusFilter"
                    outlined
                    dense
                    emit-value
                    map-options
                    label="Situação"
                    :options="statusOptions"
                    class="filter-status"
                    @update:model-value="applyFilters"
                />

                <q-input
                    v-model="dateFilter"
                    outlined
                    dense
                    clearable
                    type="date"
                    stack-label
                    label="Data"
                    class="filter-date"
                    @update:model-value="applyFilters"
                    @clear="applyFilters"
                />

                <div class="filter-actions">
                    <q-btn
                        outline
                        color="primary"
                        icon="filter_alt_off"
                        label="Limpar"
                        no-caps
                        @click="clearFilters"
                    />
                    <q-btn
                        flat
                        round
                        dense
                        color="primary"
                        icon="refresh"
                        :loading="loading"
                        @click="loadAppointments(currentPage)"
                    >
                        <q-tooltip>Atualizar lista</q-tooltip>
                    </q-btn>
                </div>
            </q-card-section>

            <q-separator />

            <q-card-section class="appointments-table-section">
                <div class="appointments-summary">
                    <span>
                        {{ total }}
                        {{ total === 1 ? 'agendamento encontrado' : 'agendamentos encontrados' }}
                    </span>
                </div>

                <div class="appointments-table-wrapper">
                    <q-markup-table flat separator="horizontal">
                        <thead>
                            <tr>
                                <th class="text-left">Data e horário</th>
                                <th class="text-left">Cliente</th>
                                <th class="text-left">Profissional</th>
                                <th class="text-left">Serviços</th>
                                <th class="text-right">Valor</th>
                                <th class="text-center">Situação</th>
                                <th class="text-right">Ações</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-if="loading">
                                <td colspan="7" class="text-center q-pa-xl">
                                    <q-spinner color="primary" size="32px" />
                                    <div class="q-mt-sm text-grey">
                                        Carregando agendamentos...
                                    </div>
                                </td>
                            </tr>

                            <tr v-else-if="appointments.length === 0">
                                <td colspan="7" class="text-center q-pa-xl">
                                    <q-icon
                                        name="event_busy"
                                        size="42px"
                                        color="grey-5"
                                    />
                                    <div class="text-weight-medium q-mt-sm">
                                        Nenhum agendamento encontrado
                                    </div>
                                    <div class="text-grey text-caption">
                                        Altere os filtros ou cadastre um novo agendamento.
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="appointment in appointments"
                                :key="appointment.id"
                            >
                                <td>
                                    <div class="appointment-date">
                                        {{ formatDate(appointment.start_at) }}
                                    </div>
                                    <div class="text-caption text-grey">
                                        {{ formatTime(appointment.start_at) }}
                                        <span v-if="appointment.end_at">
                                            – {{ formatTime(appointment.end_at) }}
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <div class="appointment-primary">
                                        {{ appointment.customer?.name || 'Cliente não informado' }}
                                    </div>
                                    <div class="text-caption text-grey">
                                        {{ appointment.customer?.phone || '' }}
                                    </div>
                                </td>

                                <td>{{ appointment.professional?.name || '—' }}</td>

                                <td class="services-cell">
                                    {{ appointmentServiceNames(appointment) }}
                                </td>

                                <td class="text-right text-weight-medium">
                                    {{ formatCurrency(appointmentTotal(appointment)) }}
                                </td>

                                <td class="text-center">
                                    <q-badge
                                        :color="statusColor(appointment.status)"
                                        :label="statusLabel(appointment.status)"
                                    />
                                </td>

                                <td class="text-right">
                                    <q-btn
                                        flat
                                        round
                                        dense
                                        color="primary"
                                        icon="visibility"
                                        @click="openDetails(appointment)"
                                    >
                                        <q-tooltip>Ver detalhes</q-tooltip>
                                    </q-btn>

                                    <q-btn
                                        v-if="appointment.status !== 'cancelled'"
                                        flat
                                        round
                                        dense
                                        color="primary"
                                        icon="edit"
                                        @click="openEditDialog(appointment)"
                                    >
                                        <q-tooltip>Editar agendamento</q-tooltip>
                                    </q-btn>

                                    <q-btn
                                        v-if="appointment.status !== 'cancelled'"
                                        flat
                                        round
                                        dense
                                        color="negative"
                                        icon="event_busy"
                                        @click="openCancelDialog(appointment)"
                                    >
                                        <q-tooltip>Cancelar agendamento</q-tooltip>
                                    </q-btn>
                                </td>
                            </tr>
                        </tbody>
                    </q-markup-table>
                </div>

                <div
                    v-if="lastPage > 1"
                    class="appointments-pagination"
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
                        @update:model-value="loadAppointments"
                    />
                </div>
            </q-card-section>
        </q-card>

        <q-dialog v-model="formDialog" persistent>
            <q-card class="appointment-dialog">
                <q-card-section>
                    <div class="text-h6">
                        {{ editingAppointment ? 'Editar agendamento' : 'Novo agendamento' }}
                    </div>
                    <div class="text-caption text-grey">
                        Informe o cliente, profissional, serviço, data e horário.
                    </div>
                </q-card-section>

                <q-separator />

                <q-form @submit.prevent="saveAppointment">
                    <q-card-section class="q-gutter-md">
                        <q-select
                            v-model="form.customer_id"
                            outlined
                            emit-value
                            map-options
                            use-input
                            input-debounce="250"
                            label="Cliente *"
                            :options="customerOptions"
                            :rules="[value => !!value || 'Selecione um cliente.']"
                            lazy-rules
                        />

                        <q-select
                            v-model="form.professional_id"
                            outlined
                            emit-value
                            map-options
                            label="Profissional *"
                            :options="professionalOptions"
                            :rules="[value => !!value || 'Selecione um profissional.']"
                            lazy-rules
                        />

                        <q-select
                            v-model="form.service_ids"
                            outlined
                            emit-value
                            map-options
                            multiple
                            use-chips
                            label="Serviços *"
                            :options="serviceOptions"
                            :rules="[value => value?.length > 0 || 'Selecione pelo menos um serviço.']"
                            lazy-rules
                        />

                        <div class="row q-col-gutter-md">
                            <div class="col-12 col-sm-6">
                                <q-input
                                    v-model="form.date"
                                    outlined
                                    type="date"
                                    stack-label
                                    label="Data *"
                                    :rules="[value => !!value || 'Informe a data.']"
                                    lazy-rules
                                />
                            </div>

                            <div class="col-12 col-sm-6">
                                <q-input
                                    v-model="form.time"
                                    outlined
                                    type="time"
                                    stack-label
                                    label="Horário *"
                                    :rules="[value => !!value || 'Informe o horário.']"
                                    lazy-rules
                                />
                            </div>
                        </div>

                        <q-input
                            v-model="form.notes"
                            outlined
                            type="textarea"
                            rows="3"
                            label="Observações"
                        />

                        <q-banner rounded class="bg-blue-1 text-primary">
                            A disponibilidade e os conflitos de horário serão validados pelo sistema ao salvar.
                        </q-banner>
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
                            :label="editingAppointment ? 'Salvar alterações' : 'Cadastrar agendamento'"
                            type="submit"
                            no-caps
                            :loading="saving"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>

        <q-dialog v-model="detailsDialog">
            <q-card class="appointment-details-dialog">
                <q-card-section>
                    <div class="row items-center justify-between">
                        <div>
                            <div class="text-h6">Detalhes do agendamento</div>
                            <div class="text-caption text-grey">
                                Agendamento #{{ selectedAppointment?.id }}
                            </div>
                        </div>
                        <q-badge
                            v-if="selectedAppointment"
                            :color="statusColor(selectedAppointment.status)"
                            :label="statusLabel(selectedAppointment.status)"
                        />
                    </div>
                </q-card-section>

                <q-separator />

                <q-card-section
                    v-if="selectedAppointment"
                    class="q-gutter-md"
                >
                    <div>
                        <div class="detail-label">Cliente</div>
                        <div class="detail-value">
                            {{ selectedAppointment.customer?.name || '—' }}
                        </div>
                        <div class="text-caption text-grey">
                            {{ selectedAppointment.customer?.phone || '' }}
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">Profissional</div>
                        <div class="detail-value">
                            {{ selectedAppointment.professional?.name || '—' }}
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">Data e horário</div>
                        <div class="detail-value">
                            {{ formatDate(selectedAppointment.start_at) }}
                            · {{ formatTime(selectedAppointment.start_at) }}
                            <span v-if="selectedAppointment.end_at">
                                até {{ formatTime(selectedAppointment.end_at) }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">Serviços</div>
                        <div
                            v-for="item in appointmentServices(selectedAppointment)"
                            :key="item.id || item.service_id"
                            class="detail-service"
                        >
                            <span>{{ item.service?.name || item.service_name || 'Serviço' }}</span>
                            <span>{{ formatCurrency(Number(item.unit_price || 0) * Number(item.quantity || 1)) }}</span>
                        </div>
                    </div>

                    <q-separator />

                    <div class="row justify-between items-center">
                        <span class="text-weight-bold">Total</span>
                        <span class="text-weight-bold text-primary">
                            {{ formatCurrency(appointmentTotal(selectedAppointment)) }}
                        </span>
                    </div>

                    <div v-if="selectedAppointment.notes">
                        <div class="detail-label">Observações</div>
                        <div class="detail-value">{{ selectedAppointment.notes }}</div>
                    </div>

                    <div v-if="selectedAppointment.cancellation_reason">
                        <div class="detail-label">Motivo do cancelamento</div>
                        <div class="detail-value">{{ selectedAppointment.cancellation_reason }}</div>
                    </div>
                </q-card-section>

                <q-separator />

                <q-card-actions align="right" class="q-pa-md">
                    <q-btn
                        flat
                        label="Fechar"
                        color="grey-7"
                        no-caps
                        v-close-popup
                    />
                    <q-btn
                        v-if="selectedAppointment?.status === 'scheduled'"
                        outline
                        color="positive"
                        icon="check"
                        label="Confirmar"
                        no-caps
                        :loading="actionLoading"
                        @click="confirmAppointment(selectedAppointment)"
                    />
                    <q-btn
                        v-if="selectedAppointment && selectedAppointment.status !== 'cancelled'"
                        outline
                        color="primary"
                        icon="edit"
                        label="Editar"
                        no-caps
                        @click="openEditDialog(selectedAppointment)"
                    />
                    <q-btn
                        v-if="selectedAppointment && selectedAppointment.status !== 'cancelled'"
                        flat
                        color="negative"
                        icon="event_busy"
                        label="Cancelar agendamento"
                        no-caps
                        @click="openCancelDialog(selectedAppointment)"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>

        <q-dialog v-model="cancelDialog">
            <q-card class="appointment-cancel-dialog">
                <q-card-section>
                    <div class="text-h6">Cancelar agendamento?</div>
                    <p class="text-grey-7 q-mb-none">
                        O agendamento será marcado como cancelado. Essa ação não o exclui do histórico.
                    </p>
                </q-card-section>

                <q-card-section>
                    <q-input
                        v-model="cancellationReason"
                        outlined
                        type="textarea"
                        rows="3"
                        label="Motivo do cancelamento"
                        hint="Opcional"
                    />
                </q-card-section>

                <q-card-actions align="right" class="q-pa-md">
                    <q-btn
                        flat
                        label="Voltar"
                        color="grey-7"
                        no-caps
                        v-close-popup
                    />
                    <q-btn
                        unelevated
                        label="Confirmar cancelamento"
                        color="negative"
                        no-caps
                        :loading="actionLoading"
                        @click="cancelAppointment"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped>
.appointments-page {
    width: 100%;
}

.appointments-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.appointments-eyebrow {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.appointments-heading h2 {
    margin: 7px 0;
    font-size: 25px;
    font-weight: 700;
}

.appointments-heading p {
    margin: 0;
    color: #888;
    font-size: 13px;
}

.appointments-card {
    border: 1px solid #ededed;
    border-radius: 12px;
    background: #fff;
}

.appointments-filters {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.filter-customer {
    flex: 1.4;
    min-width: 210px;
}

.filter-professional {
    flex: 1;
    min-width: 170px;
}

.filter-status {
    width: 180px;
}

.filter-date {
    width: 160px;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 4px;
}

.appointments-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #777;
    font-size: 12px;
    margin-bottom: 12px;
}

.appointments-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.appointments-table-wrapper table {
    min-width: 1050px;
}

.appointment-date,
.appointment-primary {
    color: #292929;
    font-weight: 700;
}

.services-cell {
    max-width: 220px;
    white-space: normal;
    line-height: 1.4;
}

.appointments-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.appointment-dialog,
.appointment-details-dialog {
    width: 100%;
    max-width: 560px;
    border-radius: 12px;
}

.appointment-details-dialog {
    max-width: 520px;
}

.appointment-cancel-dialog {
    width: 100%;
    max-width: 440px;
    border-radius: 12px;
}

.detail-label {
    color: #888;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .5px;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.detail-value {
    color: #292929;
    font-weight: 600;
}

.detail-service {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 5px 0;
    color: #444;
}

@media (max-width: 700px) {
    .appointments-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .appointments-filters {
        align-items: stretch;
        flex-direction: column;
    }

    .filter-customer,
    .filter-professional,
    .filter-status,
    .filter-date {
        width: 100%;
        min-width: 0;
    }

    .filter-actions {
        justify-content: space-between;
    }
}
</style>
