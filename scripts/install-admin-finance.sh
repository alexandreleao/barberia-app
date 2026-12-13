#!/usr/bin/env bash

set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

echo
echo "=============================================="
echo " BARBERIA APP - INSTALADOR FINANCEIRO"
echo "=============================================="

# ------------------------------------------------
# 1. Verificações de segurança
# ------------------------------------------------

REQUIRED_FILES=(
    "routes/api.php"
    "resources/js/AdminApp.vue"
    "resources/js/AdminSubscriptions.vue"
    "app/Models/Subscription.php"
    "app/Models/Plan.php"
    "app/Http/Controllers/AdminSubscriptionController.php"
)

for file in "${REQUIRED_FILES[@]}"; do
    if [[ ! -f "$file" ]]; then
        echo "ERRO: arquivo necessário não encontrado: $file"
        exit 1
    fi
done

if [[ -f app/Models/PlatformFinancialTransaction.php ]] ||
   [[ -f app/Http/Controllers/AdminPlatformFinanceController.php ]] ||
   [[ -f resources/js/AdminPlatformFinance.vue ]]; then
    echo "ERRO: já existem arquivos do Financeiro."
    echo "Não vou sobrescrever nada. Verifique a instalação existente."
    exit 1
fi

if grep -q "AdminPlatformFinanceController" routes/api.php; then
    echo "ERRO: controller do Financeiro já aparece nas rotas."
    exit 1
fi

if grep -q "AdminPlatformFinance" resources/js/AdminApp.vue; then
    echo "ERRO: Financeiro já aparece no AdminApp."
    exit 1
fi

if ! grep -q "Route::apiResource('subscriptions', AdminSubscriptionController::class);" routes/api.php; then
    echo "ERRO: rota de Assinaturas não encontrada no formato esperado."
    exit 1
fi

if ! grep -q "import AdminSubscriptions from './AdminSubscriptions.vue';" resources/js/AdminApp.vue; then
    echo "ERRO: importação de AdminSubscriptions não encontrada."
    exit 1
fi

if ! grep -q "v-else-if=\"activeModule === 'Assinaturas'\"" resources/js/AdminApp.vue; then
    echo "ERRO: ponto de integração de Assinaturas não encontrado."
    exit 1
fi

# ------------------------------------------------
# 2. Backup dos arquivos que serão modificados
# ------------------------------------------------

BACKUP_DIR="storage/app/private/admin-finance-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"

cp routes/api.php "$BACKUP_DIR/api.php"
cp resources/js/AdminApp.vue "$BACKUP_DIR/AdminApp.vue"

echo
echo "Backup criado em: $BACKUP_DIR"

# ------------------------------------------------
# 3. Migration
# ------------------------------------------------

MIGRATION="database/migrations/$(date +%Y_%m_%d_%H%M%S)_create_platform_financial_transactions_table.php"

cat > "$MIGRATION" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_financial_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->nullable()
                ->constrained('subscriptions')
                ->nullOnDelete();

            $table->foreignId('barbershop_id')
                ->nullable()
                ->constrained('barbershops')
                ->nullOnDelete();

            $table->string('type', 30);
            $table->string('status', 30)->default('pending');

            $table->decimal('amount', 12, 2);
            $table->decimal('commission_rate', 5, 2)->nullable();

            $table->string('currency', 3)->default('BRL');
            $table->string('payment_method', 50)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('description', 180);

            $table->date('occurred_at')->nullable();
            $table->date('due_at')->nullable();
            $table->date('paid_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('occurred_at');
            $table->index('due_at');
            $table->index('barbershop_id');
            $table->index('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_financial_transactions');
    }
};
PHP

# ------------------------------------------------
# 4. Model
# ------------------------------------------------

cat > app/Models/PlatformFinancialTransaction.php <<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformFinancialTransaction extends Model
{
    protected $fillable = [
        'subscription_id',
        'barbershop_id',
        'type',
        'status',
        'amount',
        'commission_rate',
        'currency',
        'payment_method',
        'reference',
        'description',
        'occurred_at',
        'due_at',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'occurred_at' => 'date',
            'due_at' => 'date',
            'paid_at' => 'date',
            'subscription_id' => 'integer',
            'barbershop_id' => 'integer',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }
}
PHP

# ------------------------------------------------
# 5. Controller
# ------------------------------------------------

cat > app/Http/Controllers/AdminPlatformFinanceController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\PlatformFinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlatformFinanceController extends Controller
{
    public function summary()
    {
        $paid = PlatformFinancialTransaction::where('status', 'paid');

        $revenue = (clone $paid)->where('type', 'revenue')->sum('amount');
        $commission = (clone $paid)->where('type', 'commission')->sum('amount');
        $refunds = (clone $paid)->where('type', 'refund')->sum('amount');
        $expenses = (clone $paid)->where('type', 'expense')->sum('amount');

        $pending = PlatformFinancialTransaction::where('status', 'pending')
            ->sum('amount');

        return response()->json([
            'revenue' => (float) $revenue,
            'commissions' => (float) $commission,
            'refunds' => (float) $refunds,
            'expenses' => (float) $expenses,
            'net' => (float) ($revenue + $commission - $refunds - $expenses),
            'pending' => (float) $pending,
            'total_transactions' => PlatformFinancialTransaction::count(),
        ]);
    }

    public function index(Request $request)
    {
        $query = PlatformFinancialTransaction::with([
            'barbershop:id,name',
            'subscription:id,barbershop_id,plan_id,status',
        ]);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('barbershop', function ($shop) use ($search) {
                        $shop->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('occurred_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('occurred_at', '<=', $request->end_date);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json(
            $query->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate($perPage)
        );
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $transaction = PlatformFinancialTransaction::create($data);

        return response()->json([
            'message' => 'Lançamento financeiro criado com sucesso.',
            'transaction' => $transaction->load('barbershop', 'subscription'),
        ], 201);
    }

    public function show(PlatformFinancialTransaction $transaction)
    {
        return response()->json(
            $transaction->load('barbershop', 'subscription')
        );
    }

    public function update(
        Request $request,
        PlatformFinancialTransaction $transaction
    ) {
        $transaction->update($this->validatedData($request));

        return response()->json([
            'message' => 'Lançamento atualizado com sucesso.',
            'transaction' => $transaction->fresh()->load('barbershop', 'subscription'),
        ]);
    }

    public function destroy(PlatformFinancialTransaction $transaction)
    {
        $transaction->delete();

        return response()->json([
            'message' => 'Lançamento excluído com sucesso.',
        ]);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'subscription_id' => [
                'nullable',
                'integer',
                'exists:subscriptions,id',
            ],
            'barbershop_id' => [
                'nullable',
                'integer',
                'exists:barbershops,id',
            ],
            'type' => [
                'required',
                Rule::in(['revenue', 'commission', 'refund', 'expense']),
            ],
            'status' => [
                'required',
                Rule::in(['pending', 'paid', 'failed', 'canceled']),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['required', 'string', 'size:3'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:180'],
            'occurred_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }
}
PHP

# ------------------------------------------------
# 6. Tela Vue
# ------------------------------------------------

cat > resources/js/AdminPlatformFinance.vue <<'VUE'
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
</style>
VUE

# ------------------------------------------------
# 7. Registrar controller e rotas
# ------------------------------------------------

python3 <<'PY'
from pathlib import Path

path = Path("routes/api.php")
content = path.read_text()

anchor = "use App\\Http\\Controllers\\AdminSubscriptionController;"
if content.count(anchor) != 1:
    raise SystemExit("ERRO: import de AdminSubscriptionController não é único.")

content = content.replace(
    anchor,
    anchor + "\nuse App\\Http\\Controllers\\AdminPlatformFinanceController;"
)

route_anchor = "        Route::apiResource('subscriptions', AdminSubscriptionController::class);"
if content.count(route_anchor) != 1:
    raise SystemExit("ERRO: rota de Assinaturas não é única.")

finance_routes = """
        Route::get(
            '/finance/summary',
            [AdminPlatformFinanceController::class, 'summary']
        );

        Route::apiResource(
            'finance/transactions',
            AdminPlatformFinanceController::class
        );
"""

content = content.replace(route_anchor, route_anchor + "\n" + finance_routes)
path.write_text(content)
PY

# ------------------------------------------------
# 8. Integrar Financeiro no AdminApp
# ------------------------------------------------

python3 <<'PY'
from pathlib import Path

path = Path("resources/js/AdminApp.vue")
content = path.read_text()

import_anchor = "import AdminSubscriptions from './AdminSubscriptions.vue';"
if content.count(import_anchor) != 1:
    raise SystemExit("ERRO: import de AdminSubscriptions não é único.")

content = content.replace(
    import_anchor,
    import_anchor + "\nimport AdminPlatformFinance from './AdminPlatformFinance.vue';"
)

component_anchor = """                    <AdminSubscriptions
                        v-else-if="activeModule === 'Assinaturas'"
                    />"""

if content.count(component_anchor) != 1:
    raise SystemExit("ERRO: bloco de Assinaturas não encontrado exatamente uma vez.")

finance_component = component_anchor + """

                    <AdminPlatformFinance
                        v-else-if="activeModule === 'Financeiro'"
                    />"""

content = content.replace(component_anchor, finance_component)
path.write_text(content)
PY

# ------------------------------------------------
# 9. Validações e instalação
# ------------------------------------------------

echo
echo "========== VALIDANDO PHP =========="

php -l app/Models/PlatformFinancialTransaction.php
php -l app/Http/Controllers/AdminPlatformFinanceController.php
php -l "$MIGRATION"
php -l routes/api.php

echo
echo "========== EXECUTANDO MIGRATION =========="

php artisan migrate --force

echo
echo "========== ROTAS DO FINANCEIRO =========="

php artisan route:list --path=admin/finance

echo
echo "========== BUILD VUE =========="

npm run build

echo
echo "=============================================="
echo " FINANCEIRO INSTALADO E VALIDADO"
echo "=============================================="
echo "Backup: $BACKUP_DIR"
echo "Tabela: platform_financial_transactions"
echo "Tela: resources/js/AdminPlatformFinance.vue"
echo
