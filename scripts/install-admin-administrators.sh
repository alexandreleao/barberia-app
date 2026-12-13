#!/bin/bash

set -euo pipefail

cd "$HOME/projetos/barberia-app"

echo "=========================================="
echo " BARBERIA APP - MÓDULO ADMINISTRADORES"
echo "=========================================="

# --------------------------------------------------
# 1. Verificações iniciais
# --------------------------------------------------

if [ ! -f resources/js/AdminApp.vue ]; then
    echo "ERRO: AdminApp.vue não encontrado."
    exit 1
fi

if [ ! -f routes/api.php ]; then
    echo "ERRO: routes/api.php não encontrado."
    exit 1
fi

if [ -f app/Http/Controllers/AdminAdministratorController.php ]; then
    echo "ERRO: O controller já existe."
    echo "Não será sobrescrito para preservar alterações."
    exit 1
fi

if [ -f resources/js/AdminAdministrators.vue ]; then
    echo "ERRO: O componente Vue já existe."
    echo "Não será sobrescrito para preservar alterações."
    exit 1
fi

if grep -q "AdminAdministratorController" routes/api.php; then
    echo "ERRO: Controller já registrado nas rotas."
    exit 1
fi

if grep -q "AdminAdministrators" resources/js/AdminApp.vue; then
    echo "ERRO: Componente já integrado ao AdminApp."
    exit 1
fi

# --------------------------------------------------
# 2. Backup dos arquivos que serão modificados
# --------------------------------------------------

BACKUP_DIR="storage/app/private/admin-administrators-backup-$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"

cp routes/api.php "$BACKUP_DIR/api.php"
cp resources/js/AdminApp.vue "$BACKUP_DIR/AdminApp.vue"

echo
echo "Backup criado em:"
echo "$BACKUP_DIR"

# --------------------------------------------------
# 3. Controller
# --------------------------------------------------

cat > app/Http/Controllers/AdminAdministratorController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminAdministratorController extends Controller
{
    /**
     * Listar proprietários e gerentes dos estabelecimentos.
     */
    public function index(Request $request)
    {
        $administrators = DB::table('barbershop_user')
            ->join('users', 'users.id', '=', 'barbershop_user.user_id')
            ->join(
                'barbershops',
                'barbershops.id',
                '=',
                'barbershop_user.barbershop_id'
            )
            ->whereIn('barbershop_user.role', ['owner', 'manager'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('barbershops.name', 'like', "%{$search}%");
                });
            })
            ->select([
                'barbershop_user.id as membership_id',
                'barbershop_user.user_id',
                'barbershop_user.barbershop_id',
                'barbershop_user.role',
                'barbershop_user.is_active',
                'barbershop_user.created_at',
                'users.name',
                'users.email',
                'barbershops.name as barbershop_name',
            ])
            ->orderBy('users.name')
            ->paginate(15);

        return response()->json($administrators);
    }

    /**
     * Criar conta de proprietário/gerente e vinculá-la ao estabelecimento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'barbershop_id' => [
                'required',
                'integer',
                'exists:barbershops,id',
            ],
            'role' => [
                'required',
                Rule::in(['owner', 'manager']),
            ],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'platform_role' => 'user',
            ]);

            $barbershop = Barbershop::findOrFail(
                $validated['barbershop_id']
            );

            $barbershop->users()->attach($user->id, [
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            return [
                'user' => $user,
                'barbershop' => $barbershop,
            ];
        });

        return response()->json([
            'message' => 'Administrador cadastrado e vinculado com sucesso.',
            'data' => [
                'user_id' => $result['user']->id,
                'name' => $result['user']->name,
                'email' => $result['user']->email,
                'barbershop_id' => $result['barbershop']->id,
                'barbershop_name' => $result['barbershop']->name,
                'role' => $validated['role'],
                'is_active' => true,
            ],
        ], 201);
    }

    /**
     * Atualizar papel ou situação do vínculo.
     */
    public function update(Request $request, int $membership)
    {
        $validated = $request->validate([
            'role' => [
                'sometimes',
                'required',
                Rule::in(['owner', 'manager']),
            ],
            'is_active' => [
                'sometimes',
                'required',
                'boolean',
            ],
        ]);

        $query = DB::table('barbershop_user')
            ->where('id', $membership)
            ->whereIn('role', ['owner', 'manager']);

        if (!$query->exists()) {
            return response()->json([
                'message' => 'Administrador não encontrado.',
            ], 404);
        }

        $query->update([
            ...$validated,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Administrador atualizado com sucesso.',
        ]);
    }
}
PHP

# --------------------------------------------------
# 4. Componente Vue
# --------------------------------------------------

cat > resources/js/AdminAdministrators.vue <<'VUE'
<script setup>
import { ref, onMounted } from 'vue';
import api from './services/api';

const administrators = ref([]);
const barbershops = ref([]);
const pagination = ref(null);

const search = ref('');
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const success = ref('');

const modalOpen = ref(false);
const selectedAdministrator = ref(null);

const form = ref({
    name: '',
    email: '',
    password: '',
    barbershop_id: '',
    role: 'owner',
});

function clearMessages() {
    error.value = '';
    success.value = '';
}

function formatRole(role) {
    return role === 'owner' ? 'Proprietário' : 'Gerente';
}

async function loadAdministrators(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const params = { page };

        if (search.value.trim()) {
            params.search = search.value.trim();
        }

        const response = await api.get(
            '/api/admin/administrators',
            { params }
        );

        administrators.value = response.data.data;
        pagination.value = response.data;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os administradores.';
    } finally {
        loading.value = false;
    }
}

async function loadBarbershops() {
    try {
        const response = await api.get('/api/admin/barbershops', {
            params: { per_page: 100 },
        });

        barbershops.value = response.data.data || [];
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os estabelecimentos.';
    }
}

function openCreateModal() {
    clearMessages();

    selectedAdministrator.value = null;

    form.value = {
        name: '',
        email: '',
        password: '',
        barbershop_id: '',
        role: 'owner',
    };

    modalOpen.value = true;
}

function openEditModal(administrator) {
    clearMessages();

    selectedAdministrator.value = administrator;

    form.value = {
        name: administrator.name,
        email: administrator.email,
        password: '',
        barbershop_id: administrator.barbershop_id,
        role: administrator.role,
    };

    modalOpen.value = true;
}

function closeModal() {
    if (saving.value) return;

    modalOpen.value = false;
    selectedAdministrator.value = null;
}

async function saveAdministrator() {
    clearMessages();
    saving.value = true;

    try {
        if (!selectedAdministrator.value) {
            await api.post('/api/admin/administrators', {
                name: form.value.name,
                email: form.value.email,
                password: form.value.password,
                barbershop_id: Number(form.value.barbershop_id),
                role: form.value.role,
            });

            success.value = 'Administrador cadastrado com sucesso.';
        } else {
            await api.patch(
                `/api/admin/administrators/${selectedAdministrator.value.membership_id}`,
                {
                    role: form.value.role,
                }
            );

            success.value = 'Papel do administrador atualizado.';
        }

        modalOpen.value = false;
        await loadAdministrators(1);
    } catch (err) {
        const validationErrors = err.response?.data?.errors;

        error.value = validationErrors
            ? Object.values(validationErrors).flat().join(' ')
            : err.response?.data?.message
                || 'Não foi possível salvar o administrador.';
    } finally {
        saving.value = false;
    }
}

async function toggleStatus(administrator) {
    clearMessages();

    const newStatus = !Boolean(administrator.is_active);

    const action = newStatus ? 'ativar' : 'desativar';

    if (!window.confirm(
        `Deseja realmente ${action} o vínculo deste administrador?`
    )) {
        return;
    }

    try {
        await api.patch(
            `/api/admin/administrators/${administrator.membership_id}`,
            { is_active: newStatus }
        );

        success.value = `Vínculo ${newStatus ? 'ativado' : 'desativado'} com sucesso.`;

        await loadAdministrators(
            pagination.value?.current_page || 1
        );
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível alterar o vínculo.';
    }
}

onMounted(async () => {
    await Promise.all([
        loadAdministrators(),
        loadBarbershops(),
    ]);
});
</script>

<template>
    <section class="admin-administrators-module">
        <div class="module-header">
            <div>
                <div class="module-eyebrow">GESTÃO DA PLATAFORMA</div>
                <h1>Administradores</h1>
                <p>
                    Gerencie proprietários e gerentes dos estabelecimentos.
                </p>
            </div>

            <button
                class="primary-button"
                type="button"
                @click="openCreateModal"
            >
                <span class="material-icons">person_add</span>
                Novo administrador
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
            <form class="search-form" @submit.prevent="loadAdministrators(1)">
                <span class="material-icons">search</span>

                <input
                    v-model="search"
                    type="search"
                    placeholder="Pesquisar nome, e-mail ou estabelecimento"
                >

                <button type="submit">Pesquisar</button>
            </form>
        </div>

        <div class="users-table-card">
            <div class="table-heading">
                <div>
                    <h2>Administradores cadastrados</h2>
                    <p>
                        {{ pagination?.total ?? 0 }}
                        {{ pagination?.total === 1 ? 'vínculo' : 'vínculos' }}
                    </p>
                </div>

                <button
                    class="icon-button"
                    type="button"
                    title="Atualizar"
                    :disabled="loading"
                    @click="loadAdministrators(pagination?.current_page || 1)"
                >
                    <span class="material-icons">refresh</span>
                </button>
            </div>

            <div v-if="loading" class="table-state">
                Carregando administradores...
            </div>

            <div v-else-if="administrators.length" class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Administrador</th>
                            <th>Estabelecimento</th>
                            <th>Função</th>
                            <th>Situação</th>
                            <th class="actions-column">Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="administrator in administrators"
                            :key="administrator.membership_id"
                        >
                            <td>
                                <div class="user-identity">
                                    <div class="user-avatar">
                                        <span class="material-icons">person</span>
                                    </div>

                                    <div>
                                        <strong>{{ administrator.name }}</strong>
                                        <span>{{ administrator.email }}</span>
                                    </div>
                                </div>
                            </td>

                            <td>{{ administrator.barbershop_name }}</td>

                            <td>{{ formatRole(administrator.role) }}</td>

                            <td>
                                <span
                                    class="status-badge"
                                    :class="administrator.is_active ? 'status-active' : 'status-inactive'"
                                >
                                    {{ administrator.is_active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>

                            <td>
                                <div class="row-actions">
                                    <button
                                        type="button"
                                        title="Editar função"
                                        @click="openEditModal(administrator)"
                                    >
                                        <span class="material-icons">edit</span>
                                    </button>

                                    <button
                                        type="button"
                                        :title="administrator.is_active ? 'Desativar vínculo' : 'Ativar vínculo'"
                                        @click="toggleStatus(administrator)"
                                    >
                                        <span class="material-icons">
                                            {{ administrator.is_active ? 'person_off' : 'person' }}
                                        </span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="table-state">
                Nenhum administrador encontrado.
            </div>

            <div v-if="pagination && pagination.last_page > 1" class="pagination">
                <button
                    type="button"
                    :disabled="pagination.current_page <= 1"
                    @click="loadAdministrators(pagination.current_page - 1)"
                >
                    Anterior
                </button>

                <span>
                    Página {{ pagination.current_page }} de {{ pagination.last_page }}
                </span>

                <button
                    type="button"
                    :disabled="pagination.current_page >= pagination.last_page"
                    @click="loadAdministrators(pagination.current_page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>

        <div v-if="modalOpen" class="modal-overlay" @click.self="closeModal">
            <div class="admin-modal">
                <div class="modal-header">
                    <div>
                        <h2>
                            {{ selectedAdministrator ? 'Editar administrador' : 'Novo administrador' }}
                        </h2>
                        <p>
                            {{ selectedAdministrator
                                ? 'Altere a função deste vínculo.'
                                : 'Crie uma conta e vincule-a a um estabelecimento.' }}
                        </p>
                    </div>

                    <button type="button" class="modal-close" @click="closeModal">
                        ×
                    </button>
                </div>

                <form @submit.prevent="saveAdministrator">
                    <template v-if="!selectedAdministrator">
                        <label>
                            Nome completo
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                maxlength="255"
                            >
                        </label>

                        <label>
                            E-mail de acesso
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                maxlength="255"
                            >
                        </label>

                        <label>
                            Senha inicial
                            <input
                                v-model="form.password"
                                type="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                        </label>

                        <label>
                            Estabelecimento
                            <select v-model="form.barbershop_id" required>
                                <option value="" disabled>
                                    Selecione um estabelecimento
                                </option>

                                <option
                                    v-for="barbershop in barbershops"
                                    :key="barbershop.id"
                                    :value="String(barbershop.id)"
                                >
                                    {{ barbershop.name }}
                                </option>
                            </select>
                        </label>
                    </template>

                    <label>
                        Função
                        <select v-model="form.role" required>
                            <option value="owner">Proprietário</option>
                            <option value="manager">Gerente</option>
                        </select>
                    </label>

                    <div class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            :disabled="saving"
                            @click="closeModal"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            class="primary-button"
                            :disabled="saving"
                        >
                            {{ saving ? 'Salvando...' : 'Salvar administrador' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>

<style>
.admin-administrators-module {
    width: 100%;
}

.admin-administrators-module .module-header,
.admin-administrators-module .table-heading,
.admin-administrators-module .modal-header,
.admin-administrators-module .modal-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.admin-administrators-module .module-header {
    margin-bottom: 28px;
}

.admin-administrators-module .module-eyebrow {
    color: #a17b3e;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.admin-administrators-module h1 {
    margin: 8px 0;
    font-size: 28px;
}

.admin-administrators-module .module-header p,
.admin-administrators-module .table-heading p {
    margin: 0;
    color: #777;
    font-size: 13px;
}

.admin-administrators-module .primary-button,
.admin-administrators-module .secondary-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 42px;
    padding: 0 16px;
    border: 0;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
}

.admin-administrators-module .primary-button {
    background: #c49a55;
    color: #202020;
}

.admin-administrators-module .secondary-button {
    background: #eee;
    color: #333;
}

.admin-administrators-module button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.admin-administrators-module .module-alert {
    display: flex;
    justify-content: space-between;
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 7px;
    font-size: 13px;
}

.admin-administrators-module .success-alert {
    background: #e8f5ec;
    color: #27663d;
}

.admin-administrators-module .error-alert {
    background: #fdebea;
    color: #9a302b;
}

.admin-administrators-module .module-alert button {
    border: 0;
    background: transparent;
    cursor: pointer;
}

.admin-administrators-module .users-toolbar {
    margin-bottom: 18px;
}

.admin-administrators-module .search-form {
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 650px;
    min-height: 46px;
    padding: 5px 8px 5px 14px;
    border: 1px solid #e5e5e5;
    border-radius: 8px;
    background: #fff;
}

.admin-administrators-module .search-form .material-icons {
    color: #888;
}

.admin-administrators-module .search-form input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
}

.admin-administrators-module .search-form button {
    min-height: 34px;
    padding: 0 14px;
    border: 0;
    border-radius: 6px;
    background: #252525;
    color: #fff;
    cursor: pointer;
}

.admin-administrators-module .users-table-card {
    overflow: hidden;
    border: 1px solid #e8e8e8;
    border-radius: 10px;
    background: #fff;
}

.admin-administrators-module .table-heading {
    padding: 20px 22px;
    border-bottom: 1px solid #eee;
}

.admin-administrators-module .table-heading h2 {
    margin: 0 0 6px;
    font-size: 16px;
}

.admin-administrators-module .icon-button {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border: 1px solid #eee;
    border-radius: 7px;
    background: #fff;
    cursor: pointer;
}

.admin-administrators-module .table-responsive {
    overflow-x: auto;
}

.admin-administrators-module table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13px;
}

.admin-administrators-module th {
    padding: 14px 18px;
    background: #fafafa;
    color: #777;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.admin-administrators-module td {
    padding: 16px 18px;
    border-top: 1px solid #eee;
}

.admin-administrators-module .user-identity {
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-administrators-module .user-avatar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #f2e7d4;
    color: #9c7437;
}

.admin-administrators-module .user-identity strong,
.admin-administrators-module .user-identity span {
    display: block;
}

.admin-administrators-module .user-identity span {
    margin-top: 4px;
    color: #777;
    font-size: 12px;
}

.admin-administrators-module .status-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.admin-administrators-module .status-active {
    background: #e7f4eb;
    color: #287244;
}

.admin-administrators-module .status-inactive {
    background: #eee;
    color: #666;
}

.admin-administrators-module .row-actions {
    display: flex;
    gap: 6px;
}

.admin-administrators-module .row-actions button {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 1px solid #eee;
    border-radius: 6px;
    background: #fff;
    color: #555;
    cursor: pointer;
}

.admin-administrators-module .table-state {
    padding: 35px 20px;
    color: #777;
    text-align: center;
    font-size: 13px;
}

.admin-administrators-module .pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    padding: 18px;
    border-top: 1px solid #eee;
    font-size: 12px;
}

.admin-administrators-module .pagination button {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: #fff;
    cursor: pointer;
}

.admin-administrators-module .modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(0, 0, 0, .55);
}

.admin-administrators-module .admin-modal {
    width: min(100%, 520px);
    max-height: 90vh;
    overflow-y: auto;
    padding: 25px;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 20px 60px rgba(0, 0, 0, .2);
}

.admin-administrators-module .modal-header {
    margin-bottom: 22px;
}

.admin-administrators-module .modal-header h2 {
    margin: 0 0 7px;
    font-size: 20px;
}

.admin-administrators-module .modal-header p {
    margin: 0;
    color: #777;
    font-size: 12px;
}

.admin-administrators-module .modal-close {
    border: 0;
    background: transparent;
    color: #777;
    font-size: 28px;
    cursor: pointer;
}

.admin-administrators-module .admin-modal form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.admin-administrators-module .admin-modal label {
    display: flex;
    flex-direction: column;
    gap: 7px;
    color: #444;
    font-size: 12px;
    font-weight: 600;
}

.admin-administrators-module .admin-modal input,
.admin-administrators-module .admin-modal select {
    width: 100%;
    min-height: 43px;
    padding: 0 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    background: #fff;
    color: #222;
    font: inherit;
    font-weight: 400;
}

.admin-administrators-module .modal-actions {
    justify-content: flex-end;
    margin-top: 10px;
}

@media (max-width: 700px) {
    .admin-administrators-module .module-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-administrators-module .module-header .primary-button {
        width: 100%;
    }

    .admin-administrators-module .table-heading {
        padding: 16px;
    }
}
</style>
VUE

# --------------------------------------------------
# 5. Registrar controller e rotas
# --------------------------------------------------

python3 <<'PY'
from pathlib import Path

path = Path("routes/api.php")
content = path.read_text()

import_anchor = "use App\\Http\\Controllers\\AdminUserController;"
if import_anchor not in content:
    raise SystemExit("ERRO: import AdminUserController não encontrado.")

content = content.replace(
    import_anchor,
    import_anchor + "\nuse App\\Http\\Controllers\\AdminAdministratorController;",
    1
)

route_anchor = """        Route::apiResource(
            'users',
            AdminUserController::class
        )->only(['index', 'store', 'show', 'update']);"""

if route_anchor not in content:
    raise SystemExit("ERRO: bloco de rotas de usuários não encontrado.")

administrator_routes = route_anchor + """

        Route::get(
            '/administrators',
            [AdminAdministratorController::class, 'index']
        );

        Route::post(
            '/administrators',
            [AdminAdministratorController::class, 'store']
        );

        Route::patch(
            '/administrators/{membership}',
            [AdminAdministratorController::class, 'update']
        );"""

content = content.replace(route_anchor, administrator_routes, 1)
path.write_text(content)
PY

# --------------------------------------------------
# 6. Integrar componente no menu administrativo
# --------------------------------------------------

python3 <<'PY'
from pathlib import Path

path = Path("resources/js/AdminApp.vue")
content = path.read_text()

import_anchor = "import AdminUsers from './AdminUsers.vue';"
if import_anchor not in content:
    raise SystemExit("ERRO: import AdminUsers não encontrado.")

content = content.replace(
    import_anchor,
    import_anchor + "\nimport AdminAdministrators from './AdminAdministrators.vue';",
    1
)

component_anchor = """                    <AdminUsers
                        v-else-if="activeModule === 'Usuários'"
                    />"""

if component_anchor not in content:
    raise SystemExit("ERRO: bloco AdminUsers não encontrado.")

component_replacement = component_anchor + """

                    <AdminAdministrators
                        v-else-if="activeModule === 'Administradores'"
                    />"""

content = content.replace(component_anchor, component_replacement, 1)
path.write_text(content)
PY

# --------------------------------------------------
# 7. Verificações
# --------------------------------------------------

echo
echo "========== PHP - SINTAXE =========="
php -l app/Http/Controllers/AdminAdministratorController.php
php -l routes/api.php

echo
echo "========== ROTAS DO MÓDULO =========="
php artisan route:list --path=api/admin/administrators

echo
echo "========== BUILD VITE =========="
npm run build

echo
echo "=========================================="
echo " MÓDULO ADMINISTRADORES INSTALADO"
echo "=========================================="
echo
echo "Acesse o painel Super Admin e abra:"
echo "Plataforma > Administradores"
echo
echo "Backup dos arquivos originais:"
echo "$BACKUP_DIR"
