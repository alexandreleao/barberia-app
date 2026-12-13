<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from './services/api';

const loading = ref(false);
const saving = ref(false);
const error = ref('');
const success = ref('');

const summary = ref({
    revenue: 0,
    commissions: 0,
    refunds: 0,
    expenses: 0,
    net: 0,
    pending: 0,
    total_transactions: 0,
});

const transactions = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });

const filters = reactive({
    search: '',
    type: '',
    status: '',
    start_date: '',
    end_date: '',
});

const showForm = ref(false);
const editingId = ref(null);

const emptyForm = () => ({
    subscription_id: null,
    barbershop_id: null,
    type: 'revenue',
    status: 'pending',
    amount: '',
    commission_rate: '',
    currency: 'BRL',
    payment_method: '',
    reference: '',
    description: '',
    occurred_at: new Date().toISOString().slice(0, 10),
    due_at: '',
    paid_at: '',
    notes: '',
});

const form = reactive(emptyForm());

const types = [
    { label: 'Receita', value: 'revenue' },
    { label: 'Comissão', value: 'commission' },
    { label: 'Estorno', value: 'refund' },
    { label: 'Despesa', value: 'expense' },
];

const statuses = [
    { label: 'Pendente', value: 'pending' },
    { label: 'Pago', value: 'paid' },
    { label: 'Falhou', value: 'failed' },
    { label: 'Cancelado', value: 'canceled' },
];

function money(value) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format(Number(value || 0));
}

function typeLabel(value) {
    return types.find(item => item.value === value)?.label || value;
}

function statusLabel(value) {
    return statuses.find(item => item.value === value)?.label || value;
}

function dateLabel(value) {
    if (!value) return '—';
    const date = new Date(`${value}T00:00:00`);
    return date.toLocaleDateString('pt-BR');
}

async function loadSummary() {
    const response = await api.get('/api/admin/finance/summary');
    summary.value = response.data;
}

async function loadTransactions(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const params = { ...filters, page, per_page: 15 };

        Object.keys(params).forEach(key => {
            if (params[key] === '') delete params[key];
        });

        const response = await api.get('/api/admin/finance/transactions', { params });

        transactions.value = response.data.data;
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total,
        };
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os lançamentos.';
    } finally {
        loading.value = false;
    }
}

async function refresh() {
    try {
        await Promise.all([loadSummary(), loadTransactions()]);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar o resumo financeiro.';
    }
}

function openCreate() {
    editingId.value = null;
    Object.assign(form, emptyForm());
    showForm.value = true;
    error.value = '';
    success.value = '';
}

function openEdit(item) {
    editingId.value = item.id;

    Object.assign(form, {
        ...emptyForm(),
        ...item,
        amount: item.amount,
        commission_rate: item.commission_rate ?? '',
        occurred_at: item.occurred_at?.slice(0, 10) || '',
        due_at: item.due_at?.slice(0, 10) || '',
        paid_at: item.paid_at?.slice(0, 10) || '',
    });

    showForm.value = true;
    error.value = '';
    success.value = '';
}

async function save() {
    saving.value = true;
    error.value = '';

    try {
        const payload = {
            ...form,
            subscription_id: form.subscription_id || null,
            barbershop_id: form.barbershop_id || null,
            commission_rate: form.commission_rate === '' ? null : form.commission_rate,
            due_at: form.due_at || null,
            paid_at: form.paid_at || null,
            occurred_at: form.occurred_at || null,
        };

        if (editingId.value) {
            await api.put(
                `/api/admin/finance/transactions/${editingId.value}`,
                payload
            );
            success.value = 'Lançamento atualizado.';
        } else {
            await api.post('/api/admin/finance/transactions', payload);
            success.value = 'Lançamento cadastrado.';
        }

        showForm.value = false;
        await refresh();
    } catch (err) {
        error.value = err.response?.data?.message
            || Object.values(err.response?.data?.errors || {}).flat().join(' ')
            || 'Não foi possível salvar o lançamento.';
    } finally {
        saving.value = false;
    }
}

async function remove(item) {
    if (!confirm(`Excluir o lançamento "${item.description}"?`)) return;

    error.value = '';

    try {
        await api.delete(`/api/admin/finance/transactions/${item.id}`);
        success.value = 'Lançamento excluído.';
        await refresh();
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível excluir o lançamento.';
    }
}

async function applyFilters() {
    await loadTransactions(1);
}

onMounted(refresh);
</script>

<template>
    <section class="finance-module">
        <header class="finance-header">
            <div>
                <h1>Financeiro da plataforma</h1>
                <p>Controle financeiro geral do marketplace.</p>
            </div>

            <button class="primary-button" @click="openCreate">
                + Novo lançamento
            </button>
        </header>

        <div v-if="error" class="message error-message">{{ error }}</div>
        <div v-if="success" class="message success-message">{{ success }}</div>

        <div class="finance-cards">
            <article class="finance-card">
                <span>Receitas pagas</span>
                <strong>{{ money(summary.revenue) }}</strong>
            </article>

            <article class="finance-card">
                <span>Comissões</span>
                <strong>{{ money(summary.commissions) }}</strong>
            </article>

            <article class="finance-card">
                <span>Estornos</span>
                <strong>{{ money(summary.refunds) }}</strong>
            </article>

            <article class="finance-card">
                <span>Despesas</span>
                <strong>{{ money(summary.expenses) }}</strong>
            </article>

            <article class="finance-card highlight-card">
                <span>Resultado líquido</span>
                <strong>{{ money(summary.net) }}</strong>
            </article>

            <article class="finance-card">
                <span>Valores pendentes</span>
                <strong>{{ money(summary.pending) }}</strong>
            </article>
        </div>

        <div class="finance-panel">
            <div class="panel-heading">
                <div>
                    <h2>Movimentações</h2>
                    <p>{{ pagination.total }} lançamento(s) encontrado(s)</p>
                </div>
            </div>

            <form class="finance-filters" @submit.prevent="applyFilters">
                <input
                    v-model="filters.search"
                    placeholder="Pesquisar descrição, referência ou barbearia"
                />

                <select v-model="filters.type">
                    <option value="">Todos os tipos</option>
                    <option v-for="item in types" :key="item.value" :value="item.value">
                        {{ item.label }}
                    </option>
                </select>

                <select v-model="filters.status">
                    <option value="">Todos os status</option>
                    <option v-for="item in statuses" :key="item.value" :value="item.value">
                        {{ item.label }}
                    </option>
                </select>

                <input v-model="filters.start_date" type="date" title="Data inicial" />
                <input v-model="filters.end_date" type="date" title="Data final" />

                <button type="submit" class="primary-button">Filtrar</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Tipo</th>
                            <th>Barbearia</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Valor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="loading">
                            <td colspan="7">Carregando movimentações...</td>
                        </tr>

                        <tr v-else-if="transactions.length === 0">
                            <td colspan="7">Nenhum lançamento encontrado.</td>
                        </tr>

                        <tr v-for="item in transactions" :key="item.id">
                            <td>
                                <strong>{{ item.description }}</strong>
                                <small v-if="item.reference">{{ item.reference }}</small>
                            </td>
                            <td>{{ typeLabel(item.type) }}</td>
                            <td>{{ item.barbershop?.name || 'Plataforma' }}</td>
                            <td>{{ dateLabel(item.occurred_at) }}</td>
                            <td>
                                <span class="status-label" :class="`status-${item.status}`">
                                    {{ statusLabel(item.status) }}
                                </span>
                            </td>
                            <td class="amount-cell">{{ money(item.amount) }}</td>
                            <td class="actions-cell">
                                <button @click="openEdit(item)">Editar</button>
                                <button class="delete-action" @click="remove(item)">Excluir</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <button
                    :disabled="pagination.current_page <= 1 || loading"
                    @click="loadTransactions(pagination.current_page - 1)"
                >
                    Anterior
                </button>

                <span>
                    Página {{ pagination.current_page }} de {{ pagination.last_page }}
                </span>

                <button
                    :disabled="pagination.current_page >= pagination.last_page || loading"
                    @click="loadTransactions(pagination.current_page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>

        <div v-if="showForm" class="modal-overlay" @click.self="showForm = false">
            <form class="finance-modal" @submit.prevent="save">
                <header>
                    <h2>{{ editingId ? 'Editar lançamento' : 'Novo lançamento' }}</h2>
                    <button type="button" class="close-button" @click="showForm = false">
                        ×
                    </button>
                </header>

                <label>
                    Descrição *
                    <input v-model="form.description" required maxlength="180" />
                </label>

                <div class="form-grid">
                    <label>
                        Tipo *
                        <select v-model="form.type" required>
                            <option v-for="item in types" :key="item.value" :value="item.value">
                                {{ item.label }}
                            </option>
                        </select>
                    </label>

                    <label>
                        Status *
                        <select v-model="form.status" required>
                            <option v-for="item in statuses" :key="item.value" :value="item.value">
                                {{ item.label }}
                            </option>
                        </select>
                    </label>

                    <label>
                        Valor (R$) *
                        <input v-model="form.amount" type="number" min="0.01" step="0.01" required />
                    </label>

                    <label>
                        Comissão (%)
                        <input v-model="form.commission_rate" type="number" min="0" max="100" step="0.01" />
                    </label>

                    <label>
                        Data do lançamento
                        <input v-model="form.occurred_at" type="date" />
                    </label>

                    <label>
                        Vencimento
                        <input v-model="form.due_at" type="date" />
                    </label>

                    <label>
                        Data do pagamento
                        <input v-model="form.paid_at" type="date" />
                    </label>

                    <label>
                        Forma de pagamento
                        <input v-model="form.payment_method" maxlength="50" placeholder="Pix, cartão, boleto..." />
                    </label>

                    <label>
                        ID da barbearia (opcional)
                        <input v-model="form.barbershop_id" type="number" min="1" />
                    </label>

                    <label>
                        ID da assinatura (opcional)
                        <input v-model="form.subscription_id" type="number" min="1" />
                    </label>
                </div>

                <label>
                    Referência
                    <input v-model="form.reference" maxlength="120" />
                </label>

                <label>
                    Observações
                    <textarea v-model="form.notes" rows="3"></textarea>
                </label>

                <footer>
                    <button type="button" class="secondary-button" @click="showForm = false">
                        Cancelar
                    </button>
                    <button type="submit" class="primary-button" :disabled="saving">
                        {{ saving ? 'Salvando...' : 'Salvar lançamento' }}
                    </button>
                </footer>
            </form>
        </div>

        <p class="finance-notice">
            Este módulo controla as movimentações financeiras da plataforma.
            Não representa o caixa, os pagamentos ou as despesas internas de cada barbearia.
            Os lançamentos são manuais nesta etapa; não há integração automática com gateway.
        </p>
    </section>
</template>

<style scoped>
.finance-module {
    color: #252525;
    width: 100%;
}
.finance-header, .panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 22px;
}
.finance-header h1, .panel-heading h2 {
    margin: 0 0 5px;
}
.finance-header p, .panel-heading p {
    margin: 0;
    color: #777;
}
.finance-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
.finance-card, .finance-panel {
    background: #fff;
    border: 1px solid #e8e5df;
    border-radius: 12px;
    padding: 18px;
}
.finance-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.finance-card span {
    color: #777;
    font-size: 13px;
}
.finance-card strong {
    font-size: 21px;
    overflow-wrap: anywhere;
}
.highlight-card {
    border-color: #c49a55;
    background: #fbf8f1;
}
.primary-button {
    background: #252525;
    color: #fff;
    border: 0;
    border-radius: 7px;
    padding: 11px 16px;
    cursor: pointer;
}
.primary-button:disabled {
    opacity: .6;
    cursor: wait;
}
.secondary-button {
    background: #eee;
    border: 0;
    border-radius: 7px;
    padding: 11px 16px;
    cursor: pointer;
}
.finance-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}
.finance-filters input, .finance-filters select,
.finance-modal input, .finance-modal select, .finance-modal textarea {
    min-width: 0;
    border: 1px solid #ddd;
    border-radius: 7px;
    padding: 10px;
    background: #fff;
    color: #252525;
}
.finance-filters input:first-child {
    flex: 1;
    min-width: 220px;
}
.table-wrap {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
th, td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #eee;
    white-space: nowrap;
}
th {
    color: #777;
    font-weight: 600;
}
td small {
    display: block;
    color: #888;
    margin-top: 4px;
}
.amount-cell {
    font-weight: 700;
}
.actions-cell button {
    border: 0;
    background: transparent;
    cursor: pointer;
    margin-right: 8px;
    color: #333;
}
.actions-cell .delete-action {
    color: #b42318;
}
.status-label {
    display: inline-block;
    border-radius: 20px;
    padding: 4px 9px;
    background: #eee;
}
.status-paid { background: #e4f3e8; color: #236b38; }
.status-pending { background: #fff2d8; color: #8a5a00; }
.status-failed, .status-canceled { background: #fce8e6; color: #a12b22; }
.pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    padding-top: 18px;
}
.pagination button {
    border: 1px solid #ddd;
    border-radius: 6px;
    background: white;
    padding: 8px 12px;
    cursor: pointer;
}
.pagination button:disabled {
    opacity: .45;
    cursor: not-allowed;
}
.message {
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}
.error-message { background: #fce8e6; color: #a12b22; }
.success-message { background: #e4f3e8; color: #236b38; }
.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    background: #0008;
    display: grid;
    place-items: center;
    padding: 18px;
    overflow-y: auto;
}
.finance-modal {
    width: min(680px, 100%);
    max-height: 92vh;
    overflow-y: auto;
    background: #fff;
    border-radius: 12px;
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.finance-modal header, .finance-modal footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}
.finance-modal h2 { margin: 0; }
.close-button {
    border: 0;
    background: transparent;
    font-size: 25px;
    cursor: pointer;
}
.finance-modal label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.finance-notice {
    margin-top: 18px;
    color: #777;
    font-size: 12px;
    line-height: 1.5;
}
@media (max-width: 600px) {
    .finance-header {
        align-items: flex-start;
        flex-direction: column;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
    .finance-modal {
        padding: 16px;
    }
}

/* FINANCEIRO_UI_CORRECTION_V1 */

/* Título principal */
h1 {
    font-size: 1.8rem !important;
    line-height: 1.2 !important;
    font-weight: 600 !important;
    margin-top: 0 !important;
    margin-bottom: 0.4rem !important;
}

/* Cabeçalho e organização */
h1 + p {
    font-size: 0.9rem !important;
    line-height: 1.5 !important;
}

/* Botões compactos e proporcionais */
button,
:deep(.q-btn) {
    font-size: 0.875rem !important;
    line-height: 1.25 !important;
    min-height: 38px !important;
    height: auto !important;
    padding: 8px 16px !important;
    white-space: nowrap !important;
    width: auto !important;
    min-width: 0 !important;
    border-radius: 8px !important;
}

/* Evita quebra do texto dos botões */
button *,
:deep(.q-btn__content) {
    white-space: nowrap !important;
}

/* Melhor aproveitamento do cabeçalho em telas menores */
@media (max-width: 700px) {
    h1 {
        font-size: 1.5rem !important;
    }
}

</style>

<style scoped>

/* FINANCEIRO_MOVEMENTS_TITLE_V1 */

/* Título da seção de movimentações */
h2,
h2[class*="text-"],
h3[class*="text-"],
.text-4xl,
.text-5xl,
.text-6xl,
.text-7xl {
    font-size: 1.5rem !important;
    line-height: 1.3 !important;
    font-weight: 600 !important;
}

/* Ajuste para telas menores */
@media (max-width: 700px) {
    h2,
    h2[class*="text-"],
    h3[class*="text-"],
    .text-4xl,
    .text-5xl,
    .text-6xl,
    .text-7xl {
        font-size: 1.3rem !important;
    }
}

</style>
