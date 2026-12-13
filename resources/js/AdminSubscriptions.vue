<template>
    <div class="q-pa-md">
        <div class="row items-center justify-between q-mb-md">
            <div>
                <div class="text-h5 text-weight-bold">Assinaturas</div>
                <div class="text-grey-6">
                    Gerencie planos e períodos das barbearias.
                </div>
            </div>

            <q-btn
                color="primary"
                icon="add"
                label="Nova assinatura"
                @click="openCreate"
            />
        </div>

        <q-card flat bordered class="q-mb-md">
            <q-card-section>
                <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                        <q-input
                            v-model="search"
                            outlined
                            dense
                            clearable
                            label="Buscar barbearia ou plano"
                            @update:model-value="loadSubscriptions"
                        />
                    </div>

                    <div class="col-12 col-md-3">
                        <q-select
                            v-model="statusFilter"
                            outlined
                            dense
                            emit-value
                            map-options
                            label="Status"
                            :options="statusOptions"
                            @update:model-value="loadSubscriptions"
                        />
                    </div>

                    <div class="col-12 col-md-3">
                        <q-btn
                            outline
                            color="primary"
                            icon="refresh"
                            label="Atualizar"
                            class="full-width"
                            @click="loadSubscriptions"
                        />
                    </div>
                </div>
            </q-card-section>
        </q-card>

        <q-banner
            v-if="error"
            rounded
            class="bg-red-1 text-negative q-mb-md"
        >
            {{ error }}
        </q-banner>

        <q-card flat bordered>
            <q-table
                :rows="subscriptions"
                :columns="columns"
                row-key="id"
                :loading="loading"
                :pagination="pagination"
                hide-pagination
                flat
            >
                <template #body-cell-status="props">
                    <q-td :props="props">
                        <q-badge
                            :color="statusColor(props.row.status)"
                            :label="statusLabel(props.row.status)"
                        />
                    </q-td>
                </template>

                <template #body-cell-period="props">
                    <q-td :props="props">
                        <div>
                            {{ formatDate(props.row.current_period_starts_at) }}
                        </div>
                        <div class="text-caption text-grey-6">
                            até {{ formatDate(props.row.current_period_ends_at) }}
                        </div>
                    </q-td>
                </template>

                <template #body-cell-actions="props">
                    <q-td :props="props" class="text-right">
                        <q-btn
                            flat
                            round
                            dense
                            color="primary"
                            icon="edit"
                            @click="openEdit(props.row)"
                        >
                            <q-tooltip>Editar assinatura</q-tooltip>
                        </q-btn>

                        <q-btn
                            flat
                            round
                            dense
                            color="negative"
                            icon="delete"
                            @click="confirmDelete(props.row)"
                        >
                            <q-tooltip>Excluir registro</q-tooltip>
                        </q-btn>
                    </q-td>
                </template>

                <template #no-data>
                    <div class="full-width text-center q-pa-lg text-grey-6">
                        Nenhuma assinatura cadastrada.
                    </div>
                </template>
            </q-table>

            <q-separator />

            <div class="row items-center justify-between q-pa-md">
                <div class="text-caption text-grey-6">
                    {{ pagination.rowsNumber }} assinatura(s)
                </div>

                <q-pagination
                    v-model="currentPage"
                    :max="lastPage"
                    direction-links
                    boundary-links
                    color="primary"
                    @update:model-value="loadSubscriptions"
                />
            </div>
        </q-card>

        <q-dialog v-model="dialog" persistent>
            <q-card style="width: 800px; max-width: 95vw">
                <q-card-section class="row items-center">
                    <div class="text-h6">
                        {{ editing ? 'Editar assinatura' : 'Nova assinatura' }}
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
                    <q-form @submit.prevent="saveSubscription">
                        <div class="row q-col-gutter-md">
                            <div class="col-12">
                                <q-select
                                    v-model="form.barbershop_id"
                                    :options="barbershopOptions"
                                    option-label="label"
                                    option-value="value"
                                    emit-value
                                    map-options
                                    outlined
                                    searchable
                                    label="Barbearia"
                                    required
                                />
                            </div>

                            <div class="col-12">
                                <q-select
                                    v-model="form.plan_id"
                                    :options="planOptions"
                                    option-label="label"
                                    option-value="value"
                                    emit-value
                                    map-options
                                    outlined
                                    label="Plano"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-select
                                    v-model="form.status"
                                    :options="statusFormOptions"
                                    option-label="label"
                                    option-value="value"
                                    emit-value
                                    map-options
                                    outlined
                                    label="Status"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-select
                                    v-model="form.billing_cycle"
                                    :options="cycleOptions"
                                    option-label="label"
                                    option-value="value"
                                    emit-value
                                    map-options
                                    outlined
                                    label="Ciclo de cobrança"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.starts_at"
                                    type="date"
                                    outlined
                                    label="Data de início"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.trial_ends_at"
                                    type="date"
                                    outlined
                                    label="Fim do período de teste"
                                    clearable
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.current_period_starts_at"
                                    type="date"
                                    outlined
                                    label="Início do período atual"
                                    clearable
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.current_period_ends_at"
                                    type="date"
                                    outlined
                                    label="Fim do período atual"
                                    clearable
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.canceled_at"
                                    type="date"
                                    outlined
                                    label="Data de cancelamento"
                                    clearable
                                />
                            </div>

                            <div class="col-12">
                                <q-input
                                    v-model="form.notes"
                                    type="textarea"
                                    outlined
                                    label="Observações administrativas"
                                    maxlength="5000"
                                    autogrow
                                />
                            </div>
                        </div>

                        <q-banner
                            v-if="formError"
                            rounded
                            class="bg-red-1 text-negative q-mt-md"
                        >
                            {{ formError }}
                        </q-banner>

                        <div class="row justify-end q-gutter-sm q-mt-lg">
                            <q-btn
                                flat
                                label="Cancelar"
                                v-close-popup
                            />

                            <q-btn
                                color="primary"
                                label="Salvar assinatura"
                                type="submit"
                                :loading="saving"
                            />
                        </div>
                    </q-form>
                </q-card-section>
            </q-card>
        </q-dialog>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from './services/api'

const subscriptions = ref([])
const barbershops = ref([])
const plans = ref([])

const loading = ref(false)
const saving = ref(false)
const dialog = ref(false)
const editing = ref(false)
const editingId = ref(null)

const error = ref('')
const formError = ref('')
const search = ref('')
const statusFilter = ref('all')

const currentPage = ref(1)
const lastPage = ref(1)

const pagination = reactive({
    rowsNumber: 0,
})

const statusOptions = [
    { label: 'Todos', value: 'all' },
    { label: 'Em teste', value: 'trialing' },
    { label: 'Ativas', value: 'active' },
    { label: 'Em atraso', value: 'past_due' },
    { label: 'Canceladas', value: 'canceled' },
    { label: 'Expiradas', value: 'expired' },
]

const statusFormOptions = statusOptions.filter(
    option => option.value !== 'all'
)

const cycleOptions = [
    { label: 'Mensal', value: 'monthly' },
    { label: 'Anual', value: 'yearly' },
]

const columns = [
    {
        name: 'barbershop',
        label: 'Barbearia',
        field: row => row.barbershop?.name || '—',
        align: 'left',
    },
    {
        name: 'plan',
        label: 'Plano',
        field: row => row.plan?.name || '—',
        align: 'left',
    },
    {
        name: 'status',
        label: 'Status',
        field: 'status',
        align: 'left',
    },
    {
        name: 'billing_cycle',
        label: 'Ciclo',
        field: row => row.billing_cycle === 'yearly'
            ? 'Anual'
            : 'Mensal',
        align: 'left',
    },
    {
        name: 'period',
        label: 'Período atual',
        field: 'current_period_ends_at',
        align: 'left',
    },
    {
        name: 'actions',
        label: 'Ações',
        field: 'actions',
        align: 'right',
    },
]

function today() {
    const date = new Date()
    const localDate = new Date(
        date.getTime() - date.getTimezoneOffset() * 60000
    )

    return localDate.toISOString().slice(0, 10)
}

function emptyForm() {
    return {
        barbershop_id: null,
        plan_id: null,
        status: 'trialing',
        billing_cycle: 'monthly',
        starts_at: today(),
        trial_ends_at: null,
        current_period_starts_at: null,
        current_period_ends_at: null,
        canceled_at: null,
        notes: '',
    }
}

const form = reactive(emptyForm())

const barbershopOptions = ref([])
const planOptions = ref([])

function statusLabel(status) {
    const labels = {
        trialing: 'Em teste',
        active: 'Ativa',
        past_due: 'Em atraso',
        canceled: 'Cancelada',
        expired: 'Expirada',
    }

    return labels[status] || status
}

function statusColor(status) {
    const colors = {
        trialing: 'warning',
        active: 'positive',
        past_due: 'negative',
        canceled: 'grey',
        expired: 'dark',
    }

    return colors[status] || 'grey'
}

function formatDate(value) {
    if (!value) {
        return '—'
    }

    const date = String(value).slice(0, 10)
    const [year, month, day] = date.split('-')

    if (!year || !month || !day) {
        return '—'
    }

    return `${day}/${month}/${year}`
}

function resetForm() {
    Object.assign(form, emptyForm())
    formError.value = ''
}

function openCreate() {
    editing.value = false
    editingId.value = null
    resetForm()
    dialog.value = true
}

function openEdit(subscription) {
    editing.value = true
    editingId.value = subscription.id
    resetForm()

    Object.assign(form, {
        barbershop_id: subscription.barbershop_id,
        plan_id: subscription.plan_id,
        status: subscription.status,
        billing_cycle: subscription.billing_cycle,
        starts_at: subscription.starts_at || today(),
        trial_ends_at: subscription.trial_ends_at || null,
        current_period_starts_at:
            subscription.current_period_starts_at || null,
        current_period_ends_at:
            subscription.current_period_ends_at || null,
        canceled_at: subscription.canceled_at || null,
        notes: subscription.notes || '',
    })

    dialog.value = true
}

async function loadSubscriptions() {
    loading.value = true
    error.value = ''

    try {
        const params = {
            page: currentPage.value,
            per_page: 15,
            search: search.value || undefined,
            status: statusFilter.value === 'all'
                ? undefined
                : statusFilter.value,
        }

        const response = await api.get('/api/admin/subscriptions', {
            params,
        })

        subscriptions.value = response.data.data || []
        pagination.rowsNumber = response.data.total || 0
        lastPage.value = response.data.last_page || 1
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar as assinaturas.'
    } finally {
        loading.value = false
    }
}

async function loadBarbershops() {
    const all = []
    let page = 1
    let last = 1

    do {
        const response = await api.get('/api/admin/barbershops', {
            params: {
                page,
                per_page: 100,
            },
        })

        const data = response.data

        all.push(...(data.data || []))
        last = Number(data.last_page || 1)
        page++
    } while (page <= last)

    barbershops.value = all

    barbershopOptions.value = all.map(barbershop => ({
        label: barbershop.name,
        value: barbershop.id,
    }))
}

async function loadPlans() {
    const response = await api.get('/api/admin/plans', {
        params: {
            per_page: 100,
            status: 'active',
        },
    })

    plans.value = response.data.data || []

    planOptions.value = plans.value.map(plan => ({
        label: `${plan.name} — R$ ${Number(
            plan.price_monthly || 0
        ).toFixed(2)}/mês`,
        value: plan.id,
    }))
}

function buildPayload() {
    return {
        ...form,
        trial_ends_at: form.trial_ends_at || null,
        current_period_starts_at:
            form.current_period_starts_at || null,
        current_period_ends_at:
            form.current_period_ends_at || null,
        canceled_at: form.canceled_at || null,
        notes: form.notes || null,
    }
}

async function saveSubscription() {
    saving.value = true
    formError.value = ''

    try {
        const payload = buildPayload()

        if (editing.value) {
            await api.put(
                `/api/admin/subscriptions/${editingId.value}`,
                payload
            )
        } else {
            await api.post(
                '/api/admin/subscriptions',
                payload
            )
        }

        dialog.value = false
        await loadSubscriptions()
    } catch (err) {
        const errors = err.response?.data?.errors

        if (errors) {
            formError.value = Object.values(errors).flat().join(' ')
        } else {
            formError.value = err.response?.data?.message
                || 'Não foi possível salvar a assinatura.'
        }
    } finally {
        saving.value = false
    }
}

function confirmDelete(subscription) {
    const name = subscription.barbershop?.name || 'esta barbearia'

    if (!window.confirm(
        `Deseja excluir o registro de assinatura de "${name}"?`
    )) {
        return
    }

    deleteSubscription(subscription)
}

async function deleteSubscription(subscription) {
    error.value = ''

    try {
        await api.delete(
            `/api/admin/subscriptions/${subscription.id}`
        )

        await loadSubscriptions()
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível excluir a assinatura.'
    }
}

onMounted(async () => {
    try {
        await Promise.all([
            loadBarbershops(),
            loadPlans(),
        ])

        await loadSubscriptions()
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os dados iniciais.'
    }
})
</script>
