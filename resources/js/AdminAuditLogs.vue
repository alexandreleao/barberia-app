<script setup>
import { onMounted, ref } from 'vue';
import api from './services/api';

const logs = ref([]);
const loading = ref(false);
const error = ref('');
const pagination = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
});

const summary = ref({
    total: 0,
    today: 0,
    creations: 0,
    updates: 0,
    deletions: 0,
});

const filters = ref({
    search: '',
    action: '',
    date_from: '',
    date_to: '',
});

const selectedLog = ref(null);

async function loadSummary() {
    try {
        const response = await api.get('/api/admin/audit-logs/summary');
        summary.value = response.data;
    } catch (err) {
        error.value = 'Não foi possível carregar o resumo.';
    }
}

async function loadLogs(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/api/admin/audit-logs', {
            params: {
                ...filters.value,
                page,
                per_page: 15,
            },
        });

        logs.value = response.data.data;
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total,
        };
    } catch (err) {
        error.value = 'Não foi possível carregar os registros de auditoria.';
    } finally {
        loading.value = false;
    }
}

function search() {
    loadLogs(1);
}

function clearFilters() {
    filters.value = {
        search: '',
        action: '',
        date_from: '',
        date_to: '',
    };

    loadLogs(1);
}

function formatDate(value) {
    if (!value) return '-';

    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

function actionLabel(method) {
    return {
        POST: 'Criação',
        PUT: 'Atualização',
        PATCH: 'Atualização',
        DELETE: 'Exclusão',
    }[method] || method;
}

function statusClass(status) {
    return status >= 200 && status < 400
        ? 'status-success'
        : 'status-error';
}

onMounted(() => {
    loadSummary();
    loadLogs();
});
</script>

<template>
    <section class="audit-page">
        <header class="page-header">
            <div>
                <h1>Logs e auditoria</h1>
                <p>Histórico de operações administrativas da plataforma.</p>
            </div>

            <button class="btn-refresh" @click="loadLogs(pagination.current_page)">
                Atualizar
            </button>
        </header>

        <div class="summary-grid">
            <article class="summary-card">
                <span>Total de registros</span>
                <strong>{{ summary.total }}</strong>
            </article>

            <article class="summary-card">
                <span>Registros hoje</span>
                <strong>{{ summary.today }}</strong>
            </article>

            <article class="summary-card">
                <span>Criações</span>
                <strong>{{ summary.creations }}</strong>
            </article>

            <article class="summary-card">
                <span>Atualizações</span>
                <strong>{{ summary.updates }}</strong>
            </article>

            <article class="summary-card">
                <span>Exclusões</span>
                <strong>{{ summary.deletions }}</strong>
            </article>
        </div>

        <section class="panel">
            <div class="panel-heading">
                <h2>Histórico de atividades</h2>
                <span>{{ pagination.total }} registros</span>
            </div>

            <div class="filters">
                <input
                    v-model="filters.search"
                    placeholder="Buscar operação, rota ou IP"
                    @keyup.enter="search"
                >

                <select v-model="filters.action">
                    <option value="">Todas as operações</option>
                    <option value="POST">Criações</option>
                    <option value="PUT">Atualizações (PUT)</option>
                    <option value="PATCH">Atualizações (PATCH)</option>
                    <option value="DELETE">Exclusões</option>
                </select>

                <input type="date" v-model="filters.date_from">
                <input type="date" v-model="filters.date_to">

                <button class="btn-primary" @click="search">Filtrar</button>
                <button class="btn-secondary" @click="clearFilters">Limpar</button>
            </div>

            <p v-if="error" class="error-message">{{ error }}</p>

            <div v-if="loading" class="empty-state">
                Carregando registros...
            </div>

            <div v-else-if="logs.length === 0" class="empty-state">
                Nenhum registro de auditoria encontrado.
            </div>

            <div v-else class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Administrador</th>
                            <th>Operação</th>
                            <th>Recurso</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="log in logs" :key="log.id">
                            <td>{{ formatDate(log.created_at) }}</td>
                            <td>
                                <strong>{{ log.user?.name || 'Usuário removido' }}</strong>
                                <small>{{ log.user?.email || '-' }}</small>
                            </td>
                            <td>{{ actionLabel(log.method) }}</td>
                            <td class="path-cell">{{ log.path }}</td>
                            <td>
                                <span :class="['status-tag', statusClass(log.status_code)]">
                                    {{ log.status_code || '-' }}
                                </span>
                            </td>
                            <td>
                                <button class="btn-details" @click="selectedLog = log">
                                    Detalhes
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer v-if="pagination.last_page > 1" class="pagination">
                <button
                    :disabled="pagination.current_page <= 1"
                    @click="loadLogs(pagination.current_page - 1)"
                >
                    Anterior
                </button>

                <span>
                    Página {{ pagination.current_page }} de {{ pagination.last_page }}
                </span>

                <button
                    :disabled="pagination.current_page >= pagination.last_page"
                    @click="loadLogs(pagination.current_page + 1)"
                >
                    Próxima
                </button>
            </footer>
        </section>

        <div v-if="selectedLog" class="modal-overlay" @click.self="selectedLog = null">
            <section class="details-modal">
                <header>
                    <h2>Detalhes do registro</h2>
                    <button @click="selectedLog = null">×</button>
                </header>

                <dl>
                    <dt>Data</dt>
                    <dd>{{ formatDate(selectedLog.created_at) }}</dd>

                    <dt>Administrador</dt>
                    <dd>{{ selectedLog.user?.name || 'Usuário removido' }}</dd>

                    <dt>Operação</dt>
                    <dd>{{ selectedLog.method }}</dd>

                    <dt>Descrição</dt>
                    <dd>{{ selectedLog.description }}</dd>

                    <dt>Rota</dt>
                    <dd>{{ selectedLog.path }}</dd>

                    <dt>Status HTTP</dt>
                    <dd>{{ selectedLog.status_code }}</dd>

                    <dt>Endereço IP</dt>
                    <dd>{{ selectedLog.ip_address || '-' }}</dd>

                    <dt>Dados registrados</dt>
                    <dd>
                        <pre>{{ JSON.stringify(selectedLog.metadata || {}, null, 2) }}</pre>
                    </dd>

                    <dt>Navegador</dt>
                    <dd>{{ selectedLog.user_agent || '-' }}</dd>
                </dl>
            </section>
        </div>
    </section>
</template>

<style scoped>
.audit-page {
    color: #eeeeee;
    font-family: inherit;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.page-header h1 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
}

.page-header p {
    margin: 5px 0 0;
    color: #999;
    font-size: 12px;
}

button {
    cursor: pointer;
    border: 1px solid #3a3a3a;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 600;
}

button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.btn-refresh,
.btn-primary {
    background: #c49a55;
    border-color: #c49a55;
    color: #171717;
}

.btn-secondary,
.btn-details,
.pagination button {
    background: #252525;
    color: #ddd;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
    margin-bottom: 18px;
}

.summary-card,
.panel {
    background: #1d1d1d;
    border: 1px solid #303030;
    border-radius: 8px;
}

.summary-card {
    padding: 14px;
}

.summary-card span {
    display: block;
    color: #999;
    font-size: 11px;
}

.summary-card strong {
    display: block;
    margin-top: 7px;
    font-size: 22px;
}

.panel {
    padding: 16px;
}

.panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.panel-heading h2 {
    margin: 0;
    font-size: 16px;
}

.panel-heading span {
    color: #999;
    font-size: 11px;
}

.filters {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1fr 1fr auto auto;
    gap: 8px;
    margin-bottom: 15px;
}

.filters input,
.filters select {
    min-width: 0;
    width: 100%;
    box-sizing: border-box;
    background: #171717;
    border: 1px solid #393939;
    border-radius: 6px;
    padding: 9px;
    color: #eee;
    font-size: 12px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    text-align: left;
}

th {
    color: #aaa;
    font-weight: 600;
    white-space: nowrap;
}

th,
td {
    padding: 11px 9px;
    border-bottom: 1px solid #303030;
}

td small {
    display: block;
    margin-top: 3px;
    color: #999;
}

.path-cell {
    max-width: 250px;
    overflow-wrap: anywhere;
    color: #c9ad78;
}

.status-tag {
    display: inline-block;
    border-radius: 4px;
    padding: 4px 7px;
    font-size: 10px;
}

.status-success {
    background: #173b2a;
    color: #8cdbab;
}

.status-error {
    background: #482323;
    color: #ffaaaa;
}

.empty-state {
    padding: 28px;
    color: #999;
    text-align: center;
    font-size: 12px;
}

.error-message {
    color: #ffaaaa;
    font-size: 12px;
}

.pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    margin-top: 15px;
    color: #aaa;
    font-size: 11px;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: #000b;
}

.details-modal {
    width: min(650px, 100%);
    max-height: 85vh;
    overflow-y: auto;
    padding: 18px;
    background: #202020;
    border: 1px solid #444;
    border-radius: 9px;
}

.details-modal header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.details-modal h2 {
    margin: 0;
    font-size: 17px;
}

.details-modal header button {
    color: #fff;
    background: transparent;
    font-size: 22px;
}

.details-modal dl {
    display: grid;
    grid-template-columns: 130px 1fr;
    gap: 9px;
    font-size: 12px;
}

.details-modal dt {
    color: #999;
}

.details-modal dd {
    margin: 0;
    overflow-wrap: anywhere;
}

.details-modal pre {
    max-height: 220px;
    overflow: auto;
    padding: 10px;
    background: #151515;
    border-radius: 5px;
    white-space: pre-wrap;
}

@media (max-width: 900px) {
    .filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .page-header {
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 22px;
    }

    .panel {
        padding: 10px;
    }

    .filters {
        grid-template-columns: 1fr;
    }

    .details-modal dl {
        grid-template-columns: 1fr;
        gap: 4px;
    }

    .details-modal dd {
        margin-bottom: 9px;
    }
}
</style>
