<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../services/api';

const appointments = ref([]);
const customers = ref([]);
const professionals = ref([]);
const services = ref([]);

const loading = ref(false);
const saving = ref(false);

const successMessage = ref('');
const errorMessage = ref('');

const viewMode = ref('week');
const selectedDate = ref(getToday());
const professionalFilter = ref(null);

const formDialog = ref(false);
const detailsDialog = ref(false);
const cancelDialog = ref(false);

const editingAppointment = ref(null);
const selectedAppointment = ref(null);
const cancellationReason = ref('');

function getToday() {
    const date = new Date();

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function parseLocalDate(value) {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day, 12);
}

function formatLocalDate(date) {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function addDays(value, amount) {
    const date = parseLocalDate(value);
    date.setDate(date.getDate() + amount);

    return formatLocalDate(date);
}

function formatDate(value) {
    if (!value) return '—';

    const [year, month, day] = value.substring(0, 10).split('-');

    return `${day}/${month}/${year}`;
}

function formatTime(value) {
    if (!value) return '--:--';

    // Preserva o horário gravado no banco, sem conversão de fuso.
    const time = String(value).substring(11, 16);

    return time.includes(':') ? time : '--:--';
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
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

async function loadAllPages(endpoint, params = {}) {
    let page = 1;
    let lastPage = 1;
    const results = [];

    do {
        const response = await api.get(endpoint, {
            params: { ...params, page },
        });

        results.push(...(response.data.data || []));
        lastPage = response.data.last_page || 1;
        page++;
    } while (page <= lastPage);

    return results;
}

async function loadResources() {
    try {
        const [customerData, professionalData, serviceData] =
            await Promise.all([
                loadAllPages('/api/customers', { is_active: true }),
                loadAllPages('/api/professionals', { is_active: true }),
                loadAllPages('/api/services', { is_active: true }),
            ]);

        customers.value = customerData;
        professionals.value = professionalData;
        services.value = serviceData;
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    }
}

const weekDates = computed(() => {
    const selected = parseLocalDate(selectedDate.value);
    const weekday = selected.getDay();
    const mondayOffset = weekday === 0 ? -6 : 1 - weekday;

    const monday = addDays(
        formatLocalDate(selected),
        mondayOffset
    );

    return Array.from({ length: 7 }, (_, index) => {
        const date = addDays(monday, index);

        return {
            date,
            number: date.substring(8, 10),
            label: parseLocalDate(date).toLocaleDateString('pt-BR', {
                weekday: 'short',
            }),
            isToday: date === getToday(),
            isSelected: date === selectedDate.value,
        };
    });
});

const periodLabel = computed(() => {
    if (viewMode.value === 'day') {
        return parseLocalDate(selectedDate.value).toLocaleDateString(
            'pt-BR',
            {
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric',
            }
        );
    }

    const first = weekDates.value[0];
    const last = weekDates.value[6];

    return `${formatDate(first.date)} até ${formatDate(last.date)}`;
});

const visibleDates = computed(() =>
    viewMode.value === 'day'
        ? weekDates.value.filter(
            (item) => item.date === selectedDate.value
        )
        : weekDates.value
);

function appointmentsForDate(date) {
    return appointments.value
        .filter((appointment) => {
            const appointmentDate = String(
                appointment.start_at || ''
            ).substring(0, 10);

            const matchesDate = appointmentDate === date;
            const matchesProfessional =
                !professionalFilter.value ||
                Number(appointment.professional_id) ===
                    Number(professionalFilter.value);

            return matchesDate && matchesProfessional;
        })
        .sort((a, b) =>
            String(a.start_at).localeCompare(String(b.start_at))
        );
}

const totalAppointments = computed(() =>
    appointments.value.filter((appointment) => {
        const date = String(appointment.start_at || '').substring(0, 10);

        const matchesDate = visibleDates.value.some(
            (item) => item.date === date
        );

        const matchesProfessional =
            !professionalFilter.value ||
            Number(appointment.professional_id) ===
                Number(professionalFilter.value);

        return matchesDate && matchesProfessional;
    }).length
);

async function loadAppointments() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const dates = visibleDates.value.map((item) => item.date);

        const results = await Promise.all(
            dates.map((date) =>
                loadAllPages('/api/appointments', { date })
            )
        );

        appointments.value = results.flat();
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

async function refreshAgenda() {
    clearMessages();
    await loadAppointments();
}

function navigatePeriod(direction) {
    const amount = viewMode.value === 'day' ? 1 : 7;

    selectedDate.value = addDays(
        selectedDate.value,
        direction * amount
    );

    loadAppointments();
}

function goToToday() {
    selectedDate.value = getToday();
    loadAppointments();
}

function changeView(value) {
    viewMode.value = value;
    loadAppointments();
}

function selectCalendarDate(date) {
    selectedDate.value = date;
    viewMode.value = 'day';
    loadAppointments();
}

function emptyForm() {
    return {
        customer_id: null,
        professional_id: null,
        date: selectedDate.value,
        time: '09:00',
        service_ids: [],
        notes: '',
    };
}

const form = ref(emptyForm());

const customerOptions = computed(() =>
    customers.value.map((customer) => ({
        label: customer.name,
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

function openCreateDialog() {
    editingAppointment.value = null;
    form.value = emptyForm();
    clearMessages();
    formDialog.value = true;
}

function openEditDialog(appointment) {
    editingAppointment.value = appointment;

    form.value = {
        customer_id: appointment.customer_id,
        professional_id: appointment.professional_id,
        date: String(appointment.start_at).substring(0, 10),
        time: formatTime(appointment.start_at),
        service_ids: (appointment.appointment_services || []).map(
            (item) => item.service_id
        ),
        notes: appointment.notes || '',
    };

    detailsDialog.value = false;
    clearMessages();
    formDialog.value = true;
}

async function saveAppointment() {
    if (!form.value.date || !form.value.time) {
        errorMessage.value = 'Informe a data e o horário.';
        return;
    }

    if (!form.value.service_ids.length) {
        errorMessage.value = 'Selecione pelo menos um serviço.';
        return;
    }

    saving.value = true;
    clearMessages();

    const payload = {
        customer_id: form.value.customer_id,
        professional_id: form.value.professional_id,

        // Envia a data e hora local sem acrescentar offset ou Z.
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
        await loadAppointments();
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

function openDetails(appointment) {
    selectedAppointment.value = appointment;
    detailsDialog.value = true;
}

function openCancelDialog(appointment) {
    selectedAppointment.value = appointment;
    cancellationReason.value = '';
    detailsDialog.value = false;
    cancelDialog.value = true;
}

async function confirmAppointment(appointment) {
    saving.value = true;
    clearMessages();

    try {
        await api.post(
            `/api/appointments/${appointment.id}/confirm`
        );

        successMessage.value = 'Agendamento confirmado com sucesso.';
        detailsDialog.value = false;

        await loadAppointments();
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

async function cancelAppointment() {
    if (!selectedAppointment.value) return;

    saving.value = true;
    clearMessages();

    try {
        await api.post(
            `/api/appointments/${selectedAppointment.value.id}/cancel`,
            {
                cancellation_reason:
                    cancellationReason.value.trim() || null,
            }
        );

        cancelDialog.value = false;
        successMessage.value = 'Agendamento cancelado com sucesso.';

        await loadAppointments();
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        saving.value = false;
    }
}

function statusLabel(status) {
    const labels = {
        scheduled: 'Agendado',
        confirmed: 'Confirmado',
        cancelled: 'Cancelado',
    };

    return labels[status] || status || 'Não informado';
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
    const items = appointment.appointment_services || [];

    return items.map((item) =>
        `${item.service_name || item.service?.name || 'Serviço'}${Number(item.quantity) > 1 ? ` (${item.quantity}x)` : ''}`
    ).join(' + ') || 'Serviço não informado';
}

function appointmentTotal(appointment) {
    return (appointment.appointment_services || []).reduce(
        (total, item) =>
            total + Number(item.unit_price || 0) * Number(item.quantity || 1),
        0
    );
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
    <div class="agenda-page">
        <div class="agenda-heading">
            <div>
                <div class="agenda-eyebrow">GERENCIAMENTO</div>
                <h2>Agenda</h2>
                <p>Visualize e organize os atendimentos da barbearia.</p>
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

        <q-card flat class="agenda-toolbar">
            <q-card-section class="agenda-toolbar-content">
                <div class="agenda-navigation">
                    <q-btn
                        flat
                        round
                        dense
                        icon="chevron_left"
                        aria-label="Período anterior"
                        @click="navigatePeriod(-1)"
                    />

                    <q-btn
                        outline
                        color="primary"
                        label="Hoje"
                        no-caps
                        @click="goToToday"
                    />

                    <q-btn
                        flat
                        round
                        dense
                        icon="chevron_right"
                        aria-label="Próximo período"
                        @click="navigatePeriod(1)"
                    />

                    <div class="period-label">
                        {{ periodLabel }}
                    </div>
                </div>

                <div class="agenda-filters">
                    <q-select
                        v-model="professionalFilter"
                        outlined
                        dense
                        clearable
                        emit-value
                        map-options
                        label="Profissional"
                        :options="professionalOptions"
                        style="min-width: 190px"
                        @update:model-value="loadAppointments"
                    />

                    <q-btn-toggle
                        v-model="viewMode"
                        unelevated
                        toggle-color="primary"
                        color="grey-2"
                        text-color="dark"
                        :options="[
                            { label: 'Semana', value: 'week' },
                            { label: 'Dia', value: 'day' }
                        ]"
                        @update:model-value="changeView"
                    />

                    <q-btn
                        flat
                        round
                        dense
                        icon="refresh"
                        :loading="loading"
                        aria-label="Atualizar agenda"
                        @click="refreshAgenda"
                    />
                </div>
            </q-card-section>
        </q-card>

        <div class="agenda-summary">
            <div>
                <strong>{{ totalAppointments }}</strong>
                <span>
                    {{ totalAppointments === 1 ? 'agendamento' : 'agendamentos' }}
                    no período
                </span>
            </div>

            <q-spinner
                v-if="loading"
                color="primary"
                size="24px"
            />
        </div>

        <div
            v-if="viewMode === 'week'"
            class="week-calendar"
        >
            <q-card
                v-for="day in visibleDates"
                :key="day.date"
                flat
                class="day-column"
                :class="{
                    'day-column-today': day.isToday,
                    'day-column-selected': day.isSelected
                }"
            >
                <button
                    type="button"
                    class="day-column-heading"
                    @click="selectCalendarDate(day.date)"
                >
                    <span>{{ day.label }}</span>
                    <strong>{{ day.number }}</strong>
                </button>

                <q-separator />

                <div class="day-appointments">
                    <button
                        v-for="appointment in appointmentsForDate(day.date)"
                        :key="appointment.id"
                        type="button"
                        class="appointment-card"
                        :class="`appointment-${appointment.status}`"
                        @click="openDetails(appointment)"
                    >
                        <strong class="appointment-card-time">
                            {{ formatTime(appointment.start_at) }}
                        </strong>

                        <span class="appointment-card-customer">
                            {{ appointment.customer?.name || 'Cliente' }}
                        </span>

                        <span class="appointment-card-service">
                            {{ appointmentServices(appointment) }}
                        </span>

                        <span class="appointment-card-professional">
                            {{ appointment.professional?.name || 'Profissional' }}
                        </span>

                        <q-badge
                            :color="statusColor(appointment.status)"
                            :label="statusLabel(appointment.status)"
                        />
                    </button>

                    <div
                        v-if="appointmentsForDate(day.date).length === 0"
                        class="empty-day"
                    >
                        Sem agendamentos
                    </div>
                </div>
            </q-card>
        </div>

        <div
            v-else
            class="day-calendar"
        >
            <q-card
                v-for="day in visibleDates"
                :key="day.date"
                flat
                class="day-list-card"
            >
                <q-card-section>
                    <div class="day-list-heading">
                        <div>
                            <div class="agenda-eyebrow">ATENDIMENTOS DO DIA</div>
                            <h3>
                                {{ parseLocalDate(day.date).toLocaleDateString('pt-BR', {
                                    weekday: 'long',
                                    day: '2-digit',
                                    month: 'long'
                                }) }}
                            </h3>
                        </div>

                        <q-badge
                            color="primary"
                            text-color="dark"
                            :label="`${appointmentsForDate(day.date).length} agendamentos`"
                        />
                    </div>
                </q-card-section>

                <q-separator />

                <q-list separator>
                    <q-item
                        v-for="appointment in appointmentsForDate(day.date)"
                        :key="appointment.id"
                        clickable
                        class="day-list-appointment"
                        @click="openDetails(appointment)"
                    >
                        <q-item-section avatar>
                            <div class="day-list-time">
                                {{ formatTime(appointment.start_at) }}
                            </div>
                        </q-item-section>

                        <q-item-section>
                            <q-item-label class="day-list-customer">
                                {{ appointment.customer?.name || 'Cliente não informado' }}
                            </q-item-label>

                            <q-item-label caption>
                                {{ appointmentServices(appointment) }}
                            </q-item-label>

                            <q-item-label caption>
                                Profissional:
                                {{ appointment.professional?.name || 'Não informado' }}
                            </q-item-label>
                        </q-item-section>

                        <q-item-section side>
                            <q-badge
                                :color="statusColor(appointment.status)"
                                :label="statusLabel(appointment.status)"
                            />
                        </q-item-section>
                    </q-item>

                    <q-item v-if="appointmentsForDate(day.date).length === 0">
                        <q-item-section class="text-grey-7">
                            Nenhum agendamento para esta data.
                        </q-item-section>
                    </q-item>
                </q-list>
            </q-card>
        </div>

        <!-- Cadastro e edição -->
        <q-dialog v-model="formDialog" persistent>
            <q-card class="agenda-dialog">
                <q-card-section class="row items-center">
                    <div>
                        <div class="agenda-eyebrow">AGENDA</div>
                        <div class="text-h6">
                            {{ editingAppointment ? 'Editar agendamento' : 'Novo agendamento' }}
                        </div>
                    </div>

                    <q-space />

                    <q-btn
                        flat
                        round
                        dense
                        icon="close"
                        v-close-popup
                    />
                </q-card-section>

                <q-separator />

                <q-card-section>
                    <q-form @submit.prevent="saveAppointment">
                        <q-select
                            v-model="form.customer_id"
                            outlined
                            emit-value
                            map-options
                            label="Cliente"
                            :options="customerOptions"
                            :disable="saving"
                            :rules="[value => !!value || 'Selecione um cliente']"
                            class="q-mb-md"
                        />

                        <q-select
                            v-model="form.professional_id"
                            outlined
                            emit-value
                            map-options
                            label="Profissional"
                            :options="professionalOptions"
                            :disable="saving"
                            :rules="[value => !!value || 'Selecione um profissional']"
                            class="q-mb-md"
                        />

                        <q-select
                            v-model="form.service_ids"
                            outlined
                            multiple
                            emit-value
                            map-options
                            label="Serviços"
                            :options="serviceOptions"
                            :disable="saving"
                            :rules="[value => value.length > 0 || 'Selecione pelo menos um serviço']"
                            class="q-mb-md"
                        />

                        <div class="row q-col-gutter-md">
                            <div class="col-7">
                                <q-input
                                    v-model="form.date"
                                    outlined
                                    type="date"
                                    label="Data"
                                    :disable="saving"
                                    class="q-mb-md"
                                />
                            </div>

                            <div class="col-5">
                                <q-input
                                    v-model="form.time"
                                    outlined
                                    type="time"
                                    label="Horário"
                                    :disable="saving"
                                    class="q-mb-md"
                                />
                            </div>
                        </div>

                        <q-input
                            v-model="form.notes"
                            outlined
                            type="textarea"
                            label="Observações"
                            rows="3"
                            :disable="saving"
                            class="q-mb-md"
                        />

                        <q-banner rounded class="bg-blue-1 text-primary q-mb-md">
                            O horário será validado pelo sistema. A gravação depende
                            da disponibilidade do profissional e da ausência de conflitos.
                        </q-banner>

                        <div class="row justify-end q-gutter-sm">
                            <q-btn
                                flat
                                label="Cancelar"
                                color="grey-8"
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
                        </div>
                    </q-form>
                </q-card-section>
            </q-card>
        </q-dialog>

        <!-- Detalhes -->
        <q-dialog v-model="detailsDialog">
            <q-card
                v-if="selectedAppointment"
                class="agenda-dialog"
            >
                <q-card-section class="row items-center">
                    <div>
                        <div class="agenda-eyebrow">DETALHES</div>
                        <div class="text-h6">Agendamento #{{ selectedAppointment.id }}</div>
                    </div>

                    <q-space />

                    <q-badge
                        :color="statusColor(selectedAppointment.status)"
                        :label="statusLabel(selectedAppointment.status)"
                    />
                </q-card-section>

                <q-separator />

                <q-card-section class="appointment-details">
                    <div>
                        <span>Cliente</span>
                        <strong>
                            {{ selectedAppointment.customer?.name || 'Não informado' }}
                        </strong>
                    </div>

                    <div>
                        <span>Profissional</span>
                        <strong>
                            {{ selectedAppointment.professional?.name || 'Não informado' }}
                        </strong>
                    </div>

                    <div>
                        <span>Data</span>
                        <strong>
                            {{ formatDate(selectedAppointment.start_at) }}
                        </strong>
                    </div>

                    <div>
                        <span>Horário</span>
                        <strong>
                            {{ formatTime(selectedAppointment.start_at) }}
                            –
                            {{ formatTime(selectedAppointment.end_at) }}
                        </strong>
                    </div>

                    <div>
                        <span>Serviços</span>
                        <strong>
                            {{ appointmentServices(selectedAppointment) }}
                        </strong>
                    </div>

                    <div>
                        <span>Valor dos serviços</span>
                        <strong>
                            {{ formatCurrency(appointmentTotal(selectedAppointment)) }}
                        </strong>
                    </div>

                    <div v-if="selectedAppointment.notes">
                        <span>Observações</span>
                        <strong>{{ selectedAppointment.notes }}</strong>
                    </div>
                </q-card-section>

                <q-separator />

                <q-card-actions align="between">
                    <q-btn
                        flat
                        color="grey-8"
                        label="Fechar"
                        no-caps
                        v-close-popup
                    />

                    <div class="row q-gutter-sm">
                        <q-btn
                            v-if="selectedAppointment.status !== 'cancelled'"
                            flat
                            color="negative"
                            label="Cancelar"
                            no-caps
                            @click="openCancelDialog(selectedAppointment)"
                        />

                        <q-btn
                            v-if="selectedAppointment.status === 'scheduled'"
                            outline
                            color="positive"
                            label="Confirmar"
                            no-caps
                            :loading="saving"
                            @click="confirmAppointment(selectedAppointment)"
                        />

                        <q-btn
                            v-if="selectedAppointment.status !== 'cancelled'"
                            unelevated
                            color="primary"
                            text-color="dark"
                            label="Editar"
                            no-caps
                            @click="openEditDialog(selectedAppointment)"
                        />
                    </div>
                </q-card-actions>
            </q-card>
        </q-dialog>

        <!-- Cancelamento -->
        <q-dialog v-model="cancelDialog">
            <q-card class="agenda-dialog">
                <q-card-section>
                    <div class="text-h6">Cancelar agendamento</div>
                    <p class="text-grey-7 q-mb-none">
                        Informe o motivo, se desejar.
                    </p>
                </q-card-section>

                <q-card-section>
                    <q-input
                        v-model="cancellationReason"
                        outlined
                        type="textarea"
                        label="Motivo do cancelamento"
                        rows="3"
                    />
                </q-card-section>

                <q-card-actions align="right">
                    <q-btn
                        flat
                        label="Voltar"
                        color="grey-8"
                        no-caps
                        v-close-popup
                    />

                    <q-btn
                        unelevated
                        color="negative"
                        label="Confirmar cancelamento"
                        no-caps
                        :loading="saving"
                        @click="cancelAppointment"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped>
.agenda-page {
    width: 100%;
}

.agenda-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.agenda-eyebrow {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.3px;
    margin-bottom: 6px;
}

.agenda-heading h2 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #252525;
}

.agenda-heading p {
    color: #777;
    margin: 5px 0 0;
}

.agenda-toolbar {
    border-radius: 12px;
    margin-bottom: 18px;
}

.agenda-toolbar-content,
.agenda-navigation,
.agenda-filters {
    display: flex;
    align-items: center;
    gap: 12px;
}

.agenda-toolbar-content {
    justify-content: space-between;
    flex-wrap: wrap;
}

.period-label {
    color: #333;
    font-weight: 600;
    text-transform: capitalize;
    margin-left: 8px;
}

.agenda-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 16px 2px;
    color: #777;
    font-size: 13px;
}

.agenda-summary strong {
    color: #252525;
    font-size: 19px;
    margin-right: 6px;
}

.week-calendar {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 10px;
    align-items: stretch;
}

.day-column {
    min-width: 0;
    min-height: 250px;
    border-radius: 10px;
    overflow: hidden;
}

.day-column-today {
    border: 1px solid #c49a55;
}

.day-column-heading {
    width: 100%;
    min-height: 76px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    border: 0;
    background: #fff;
    cursor: pointer;
    color: #555;
    text-transform: capitalize;
}

.day-column-heading strong {
    font-size: 23px;
    color: #252525;
}

.day-column-today .day-column-heading {
    background: #fbf6ed;
}

.day-appointments {
    padding: 8px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.appointment-card {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    padding: 9px;
    border: 0;
    border-left: 3px solid #c49a55;
    border-radius: 5px;
    background: #fbf6ed;
    color: #333;
    text-align: left;
    cursor: pointer;
}

.appointment-card:hover {
    filter: brightness(.97);
}

.appointment-card-time {
    font-size: 13px;
    color: #8a672f;
}

.appointment-card-customer {
    font-size: 12px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.appointment-card-service,
.appointment-card-professional {
    font-size: 10px;
    color: #666;
    overflow-wrap: anywhere;
}

.appointment-confirmed {
    border-left-color: #21a179;
    background: #eff8f3;
}

.appointment-cancelled {
    border-left-color: #c45b5b;
    background: #fff1f1;
    opacity: .75;
}

.empty-day {
    padding: 20px 4px;
    text-align: center;
    color: #aaa;
    font-size: 11px;
}

.day-list-card {
    border-radius: 12px;
}

.day-list-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.day-list-heading h3 {
    margin: 0;
    font-size: 19px;
    text-transform: capitalize;
}

.day-list-time {
    min-width: 54px;
    color: #9b753b;
    font-weight: 700;
}

.day-list-customer {
    font-weight: 700;
}

.agenda-dialog {
    width: 560px;
    max-width: 95vw;
    border-radius: 12px;
}

.appointment-details {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.appointment-details div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.appointment-details span {
    color: #888;
    font-size: 12px;
}

.appointment-details strong {
    color: #292929;
    font-weight: 600;
}

@media (max-width: 1100px) {
    .week-calendar {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .agenda-heading,
    .agenda-toolbar-content,
    .agenda-navigation,
    .agenda-filters {
        align-items: stretch;
        flex-direction: column;
    }

    .agenda-filters {
        width: 100%;
    }

    .agenda-filters > * {
        width: 100%;
    }

    .period-label {
        text-align: center;
        margin: 4px 0;
    }

    .week-calendar {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 420px) {
    .week-calendar {
        grid-template-columns: 1fr;
    }
}
</style>
