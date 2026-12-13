#!/bin/bash

set -euo pipefail

cd "$HOME/projetos/barberia-app"

echo
echo "======================================"
echo " BARBERIA APP - MÓDULO PLANOS"
echo "======================================"
echo

# --------------------------------------------------
# 1. Verificações iniciais
# --------------------------------------------------

if [ ! -f routes/api.php ]; then
    echo "ERRO: routes/api.php não encontrado."
    exit 1
fi

if [ ! -f resources/js/AdminApp.vue ]; then
    echo "ERRO: AdminApp.vue não encontrado."
    exit 1
fi

if [ ! -f app/Models/Barbershop.php ]; then
    echo "ERRO: Model Barbershop não encontrado."
    exit 1
fi

if [ ! -f app/Http/Controllers/AdminAdministratorController.php ]; then
    echo "ERRO: módulo Administradores não foi encontrado."
    echo "Conclua o módulo anterior antes de continuar."
    exit 1
fi

if grep -q "AdminPlanController" routes/api.php; then
    echo "ERRO: rotas do módulo Planos já existem."
    echo "Não execute novamente sem verificar o estado atual."
    exit 1
fi

if [ -f app/Models/Plan.php ] || \
   [ -f app/Http/Controllers/AdminPlanController.php ] || \
   [ -f resources/js/AdminPlans.vue ]; then
    echo "ERRO: algum arquivo do módulo Planos já existe."
    echo "Verifique os arquivos antes de continuar."
    exit 1
fi

# --------------------------------------------------
# 2. Backup
# --------------------------------------------------

BACKUP_DIR="storage/app/private/admin-plans-backup-$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"

cp routes/api.php "$BACKUP_DIR/"
cp resources/js/AdminApp.vue "$BACKUP_DIR/"

echo "Backup criado em:"
echo "$BACKUP_DIR"
echo

# --------------------------------------------------
# 3. Migration
# --------------------------------------------------

MIGRATION_FILE="database/migrations/$(date +%Y_%m_%d_%H%M%S)_create_plans_table.php"

cat > "$MIGRATION_FILE" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->nullable();

            $table->unsignedInteger('trial_days')->default(7);

            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_professionals')->nullable();
            $table->unsignedInteger('max_appointments_month')->nullable();

            $table->json('features')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
PHP

# --------------------------------------------------
# 4. Model Plan
# --------------------------------------------------

cat > app/Models/Plan.php <<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'trial_days',
        'max_users',
        'max_professionals',
        'max_appointments_month',
        'features',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'trial_days' => 'integer',
            'max_users' => 'integer',
            'max_professionals' => 'integer',
            'max_appointments_month' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
PHP

# --------------------------------------------------
# 5. Controller AdminPlanController
# --------------------------------------------------

cat > app/Http/Controllers/AdminPlanController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        $plans = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($plans);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:plans,slug'],
            'description' => ['nullable', 'string'],

            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['nullable', 'numeric', 'min:0'],

            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],

            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_professionals' => ['nullable', 'integer', 'min:1'],
            'max_appointments_month' => ['nullable', 'integer', 'min:1'],

            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],

            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $plan = Plan::create($validated);

        return response()->json([
            'message' => 'Plano cadastrado com sucesso.',
            'plan' => $plan,
        ], 201);
    }

    public function show(Plan $plan): JsonResponse
    {
        return response()->json($plan);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('plans', 'slug')->ignore($plan->id),
            ],
            'description' => ['nullable', 'string'],

            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['nullable', 'numeric', 'min:0'],

            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],

            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_professionals' => ['nullable', 'integer', 'min:1'],
            'max_appointments_month' => ['nullable', 'integer', 'min:1'],

            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],

            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $plan->update($validated);

        return response()->json([
            'message' => 'Plano atualizado com sucesso.',
            'plan' => $plan->fresh(),
        ]);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $plan->delete();

        return response()->json([
            'message' => 'Plano excluído com sucesso.',
        ]);
    }
}
PHP

# --------------------------------------------------
# 6. Frontend AdminPlans.vue
# --------------------------------------------------

cat > resources/js/AdminPlans.vue <<'VUE'
<template>
    <div class="q-pa-md">
        <div class="row items-center justify-between q-mb-md">
            <div>
                <div class="text-h5 text-weight-bold">Planos</div>
                <div class="text-grey-6">
                    Gerencie os planos comerciais da plataforma.
                </div>
            </div>

            <q-btn
                color="primary"
                icon="add"
                label="Novo plano"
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
                            label="Buscar plano"
                            @update:model-value="loadPlans"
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
                            @update:model-value="loadPlans"
                        />
                    </div>

                    <div class="col-12 col-md-3">
                        <q-btn
                            outline
                            color="primary"
                            icon="refresh"
                            label="Atualizar"
                            class="full-width"
                            @click="loadPlans"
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
                :rows="plans"
                :columns="columns"
                row-key="id"
                :loading="loading"
                :pagination="pagination"
                hide-pagination
                flat
            >
                <template #body-cell-price_monthly="props">
                    <q-td :props="props">
                        {{ formatCurrency(props.row.price_monthly) }}
                    </q-td>
                </template>

                <template #body-cell-is_active="props">
                    <q-td :props="props">
                        <q-badge
                            :color="props.row.is_active ? 'positive' : 'grey'"
                            :label="props.row.is_active ? 'Ativo' : 'Inativo'"
                        />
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
                            <q-tooltip>Editar plano</q-tooltip>
                        </q-btn>

                        <q-btn
                            flat
                            round
                            dense
                            color="negative"
                            icon="delete"
                            @click="confirmDelete(props.row)"
                        >
                            <q-tooltip>Excluir plano</q-tooltip>
                        </q-btn>
                    </q-td>
                </template>

                <template #no-data>
                    <div class="full-width text-center q-pa-lg text-grey-6">
                        Nenhum plano cadastrado.
                    </div>
                </template>
            </q-table>

            <q-separator />

            <div class="row items-center justify-between q-pa-md">
                <div class="text-caption text-grey-6">
                    {{ pagination.rowsNumber }} plano(s)
                </div>

                <q-pagination
                    v-model="currentPage"
                    :max="lastPage"
                    direction-links
                    boundary-links
                    color="primary"
                    @update:model-value="loadPlans"
                />
            </div>
        </q-card>

        <q-dialog v-model="dialog" persistent>
            <q-card style="width: 760px; max-width: 95vw">
                <q-card-section class="row items-center">
                    <div class="text-h6">
                        {{ editing ? 'Editar plano' : 'Novo plano' }}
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
                    <q-form @submit.prevent="savePlan">
                        <div class="row q-col-gutter-md">
                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.name"
                                    label="Nome do plano"
                                    outlined
                                    required
                                    maxlength="255"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model="form.slug"
                                    label="Identificador (slug)"
                                    outlined
                                    required
                                    maxlength="255"
                                    hint="Ex.: basico, profissional, premium"
                                />
                            </div>

                            <div class="col-12">
                                <q-input
                                    v-model="form.description"
                                    label="Descrição"
                                    outlined
                                    type="textarea"
                                    autogrow
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model.number="form.price_monthly"
                                    label="Preço mensal (R$)"
                                    outlined
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model.number="form.price_yearly"
                                    label="Preço anual (R$)"
                                    outlined
                                    type="number"
                                    min="0"
                                    step="0.01"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model.number="form.trial_days"
                                    label="Dias de teste"
                                    outlined
                                    type="number"
                                    min="0"
                                    max="365"
                                    required
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <q-input
                                    v-model.number="form.sort_order"
                                    label="Ordem de exibição"
                                    outlined
                                    type="number"
                                    min="0"
                                    required
                                />
                            </div>

                            <div class="col-12">
                                <div class="text-subtitle1 q-mb-sm">
                                    Limites do plano
                                </div>
                                <div class="text-caption text-grey-6 q-mb-md">
                                    Deixe vazio para permitir uso ilimitado.
                                </div>
                            </div>

                            <div class="col-12 col-md-4">
                                <q-input
                                    v-model.number="form.max_users"
                                    label="Usuários"
                                    outlined
                                    type="number"
                                    min="1"
                                    clearable
                                />
                            </div>

                            <div class="col-12 col-md-4">
                                <q-input
                                    v-model.number="form.max_professionals"
                                    label="Profissionais"
                                    outlined
                                    type="number"
                                    min="1"
                                    clearable
                                />
                            </div>

                            <div class="col-12 col-md-4">
                                <q-input
                                    v-model.number="form.max_appointments_month"
                                    label="Agendamentos/mês"
                                    outlined
                                    type="number"
                                    min="1"
                                    clearable
                                />
                            </div>

                            <div class="col-12">
                                <q-input
                                    v-model="featuresText"
                                    label="Recursos (um por linha)"
                                    outlined
                                    type="textarea"
                                    autogrow
                                    hint="Ex.: Agenda online, Relatórios, Gestão financeira"
                                />
                            </div>

                            <div class="col-12">
                                <q-toggle
                                    v-model="form.is_active"
                                    label="Plano ativo"
                                    color="positive"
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
                                label="Salvar plano"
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
import { computed, onMounted, reactive, ref } from 'vue'
import api from './services/api'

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
    { label: 'Ativos', value: 'active' },
    { label: 'Inativos', value: 'inactive' },
]

const columns = [
    {
        name: 'name',
        label: 'Plano',
        field: 'name',
        align: 'left',
        sortable: true,
    },
    {
        name: 'slug',
        label: 'Slug',
        field: 'slug',
        align: 'left',
    },
    {
        name: 'price_monthly',
        label: 'Mensalidade',
        field: 'price_monthly',
        align: 'left',
    },
    {
        name: 'trial_days',
        label: 'Teste',
        field: 'trial_days',
        align: 'left',
        format: value => `${value} dias`,
    },
    {
        name: 'is_active',
        label: 'Status',
        field: 'is_active',
        align: 'left',
    },
    {
        name: 'actions',
        label: 'Ações',
        field: 'actions',
        align: 'right',
    },
]

const emptyForm = () => ({
    name: '',
    slug: '',
    description: '',
    price_monthly: 0,
    price_yearly: null,
    trial_days: 7,
    max_users: null,
    max_professionals: null,
    max_appointments_month: null,
    is_active: true,
    sort_order: 0,
})

const form = reactive(emptyForm())
const featuresText = ref('')

const queryParams = computed(() => ({
    page: currentPage.value,
    per_page: 15,
    search: search.value || undefined,
    status: statusFilter.value === 'all'
        ? undefined
        : statusFilter.value,
}))

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    })
}

function resetForm() {
    Object.assign(form, emptyForm())
    featuresText.value = ''
    formError.value = ''
}

function openCreate() {
    editing.value = false
    editingId.value = null
    resetForm()
    dialog.value = true
}

function openEdit(plan) {
    editing.value = true
    editingId.value = plan.id
    resetForm()

    Object.assign(form, {
        name: plan.name || '',
        slug: plan.slug || '',
        description: plan.description || '',
        price_monthly: Number(plan.price_monthly || 0),
        price_yearly: plan.price_yearly === null
            ? null
            : Number(plan.price_yearly),
        trial_days: Number(plan.trial_days || 0),
        max_users: plan.max_users ?? null,
        max_professionals: plan.max_professionals ?? null,
        max_appointments_month: plan.max_appointments_month ?? null,
        is_active: Boolean(plan.is_active),
        sort_order: Number(plan.sort_order || 0),
    })

    featuresText.value = Array.isArray(plan.features)
        ? plan.features.join('\n')
        : ''

    dialog.value = true
}

async function loadPlans() {
    loading.value = true
    error.value = ''

    try {
        const response = await api.get('/admin/plans', {
            params: queryParams.value,
        })

        plans.value = response.data.data || []
        pagination.rowsNumber = response.data.total || 0
        lastPage.value = response.data.last_page || 1
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os planos.'
    } finally {
        loading.value = false
    }
}

function buildPayload() {
    const features = featuresText.value
        .split('\n')
        .map(item => item.trim())
        .filter(Boolean)

    return {
        ...form,
        price_yearly: form.price_yearly === ''
            ? null
            : form.price_yearly,
        max_users: form.max_users || null,
        max_professionals: form.max_professionals || null,
        max_appointments_month: form.max_appointments_month || null,
        features,
    }
}

async function savePlan() {
    saving.value = true
    formError.value = ''

    try {
        const payload = buildPayload()

        if (editing.value) {
            await api.put(`/admin/plans/${editingId.value}`, payload)
        } else {
            await api.post('/admin/plans', payload)
        }

        dialog.value = false
        await loadPlans()
    } catch (err) {
        const errors = err.response?.data?.errors

        if (errors) {
            formError.value = Object.values(errors).flat().join(' ')
        } else {
            formError.value = err.response?.data?.message
                || 'Não foi possível salvar o plano.'
        }
    } finally {
        saving.value = false
    }
}

function confirmDelete(plan) {
    if (!window.confirm(
        `Deseja realmente excluir o plano "${plan.name}"?`
    )) {
        return
    }

    deletePlan(plan)
}

async function deletePlan(plan) {
    error.value = ''

    try {
        await api.delete(`/admin/plans/${plan.id}`)
        await loadPlans()
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível excluir o plano.'
    }
}

onMounted(loadPlans)
</script>
VUE

# --------------------------------------------------
# 7. Registrar Controller nas rotas
# --------------------------------------------------

python3 <<'PY'
from pathlib import Path

path = Path("routes/api.php")
content = path.read_text()

import_anchor = "use App\\Http\\Controllers\\AdminAdministratorController;"

if import_anchor not in content:
    raise SystemExit(
        "ERRO: import de AdminAdministratorController não encontrado."
    )

content = content.replace(
    import_anchor,
    import_anchor + "\nuse App\\Http\\Controllers\\AdminPlanController;",
    1
)

route_anchor = "Route::get('/dashboard', [AdminDashboardController::class, 'index']);"

if route_anchor not in content:
    raise SystemExit(
        "ERRO: rota do dashboard não encontrada para inserir Planos."
    )

content = content.replace(
    route_anchor,
    "Route::apiResource('plans', AdminPlanController::class);\n        " + route_anchor,
    1
)

path.write_text(content)
PY

# --------------------------------------------------
# 8. Integrar Planos no AdminApp.vue
# --------------------------------------------------

python3 <<'PY'
from pathlib import Path
import re

path = Path("resources/js/AdminApp.vue")
content = path.read_text()

import_anchor = "import AdminAdministrators from './AdminAdministrators.vue';"

if import_anchor not in content:
    raise SystemExit(
        "ERRO: import de AdminAdministrators não encontrado no AdminApp.vue."
    )

content = content.replace(
    import_anchor,
    import_anchor + "\nimport AdminPlans from './AdminPlans.vue';",
    1
)

pattern = re.compile(
    r"(<AdminAdministrators\b[\s\S]*?\/>)"
)

match = pattern.search(content)

if not match:
    raise SystemExit(
        "ERRO: componente AdminAdministrators não encontrado no template."
    )

plans_component = """
                    <AdminPlans
                        v-else-if="activeModule === 'Planos'"
                    />
"""

content = (
    content[:match.end()]
    + plans_component
    + content[match.end():]
)

path.write_text(content)
PY

# --------------------------------------------------
# 9. Verificar sintaxe PHP
# --------------------------------------------------

echo
echo "========== SINTAXE PHP =========="

php -l app/Models/Plan.php
php -l app/Http/Controllers/AdminPlanController.php
php -l "$MIGRATION_FILE"
php -l routes/api.php

# --------------------------------------------------
# 10. Executar migration
# --------------------------------------------------

echo
echo "========== MIGRATION =========="

php artisan migrate --force

# --------------------------------------------------
# 11. Verificar rotas
# --------------------------------------------------

echo
echo "========== ROTAS DO MÓDULO PLANOS =========="

php artisan route:list --path=admin/plans

# --------------------------------------------------
# 12. Build frontend
# --------------------------------------------------

echo
echo "========== BUILD FRONTEND =========="

npm run build

echo
echo "======================================"
echo " MÓDULO PLANOS INSTALADO"
echo "======================================"
echo
echo "Próximos passos:"
echo "1. Acesse o painel Super Admin."
echo "2. Abra o menu Planos."
echo "3. Cadastre um plano de teste."
echo "4. Edite e teste a exclusão."
echo
