<script setup>
import { ref, computed, onMounted } from 'vue';
import api from './services/api';

const tickets = ref([]);
const summary = ref({
    total: 0,
    open: 0,
    in_progress: 0,
    waiting: 0,
    resolved: 0,
    closed: 0,
});

const selected = ref(null);
const search = ref('');
const statusFilter = ref('');
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const replyText = ref('');
const internalReply = ref(false);
const showForm = ref(false);

const form = ref({
    requester_name: '',
    requester_email: '',
    subject: '',
    description: '',
    priority: 'normal',
});

const statusLabels = {
    open: 'Aberto',
    in_progress: 'Em atendimento',
    waiting: 'Aguardando resposta',
    resolved: 'Resolvido',
    closed: 'Fechado',
};

const priorityLabels = {
    low: 'Baixa',
    normal: 'Normal',
    high: 'Alta',
    urgent: 'Urgente',
};

const statusOptions = [
    { label: 'Todos os status', value: '' },
    { label: 'Aberto', value: 'open' },
    { label: 'Em atendimento', value: 'in_progress' },
    { label: 'Aguardando resposta', value: 'waiting' },
    { label: 'Resolvido', value: 'resolved' },
    { label: 'Fechado', value: 'closed' },
];

const filteredTickets = computed(() => tickets.value);

async function loadSummary() {
    const response = await api.get('/api/admin/support/summary');
    summary.value = response.data;
}

async function loadTickets() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/api/admin/support/tickets', {
            params: {
                search: search.value || undefined,
                status: statusFilter.value || undefined,
            },
        });

        tickets.value = response.data.data;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar os chamados.';
    } finally {
        loading.value = false;
    }
}

async function refresh() {
    try {
        await Promise.all([loadSummary(), loadTickets()]);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível atualizar o suporte.';
    }
}

async function openTicket(ticket) {
    try {
        const response = await api.get(
            `/api/admin/support/tickets/${ticket.id}`
        );
        selected.value = response.data;
    } catch (err) {
        error.value = 'Não foi possível abrir o chamado.';
    }
}

async function createTicket() {
    saving.value = true;

    try {
        const response = await api.post(
            '/api/admin/support/tickets',
            form.value
        );

        showForm.value = false;
        form.value = {
            requester_name: '',
            requester_email: '',
            subject: '',
            description: '',
            priority: 'normal',
        };

        await refresh();
        await openTicket(response.data);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível criar o chamado.';
    } finally {
        saving.value = false;
    }
}

async function sendReply() {
    if (!selected.value || !replyText.value.trim()) return;

    saving.value = true;

    try {
        await api.post(
            `/api/admin/support/tickets/${selected.value.id}/messages`,
            {
                message: replyText.value,
                is_internal: internalReply.value,
            }
        );

        replyText.value = '';
        internalReply.value = false;

        await openTicket(selected.value);
        await refresh();
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível enviar a mensagem.';
    } finally {
        saving.value = false;
    }
}

async function updateStatus() {
    if (!selected.value) return;

    try {
        await api.patch(
            `/api/admin/support/tickets/${selected.value.id}`,
            { status: selected.value.status }
        );

        await refresh();
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível atualizar o chamado.';
    }
}

function formatDate(value) {
    if (!value) return '—';

    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

onMounted(refresh);
</script>

<template>
    <div class="support-page">
        <div class="page-heading">
            <div>
                <span class="eyebrow">ATENDIMENTO DA PLATAFORMA</span>
                <h1>Suporte</h1>
                <p>Gerencie solicitações e acompanhe o atendimento aos clientes.</p>
            </div>

            <button class="primary-button" @click="showForm = true">
                + Novo chamado
            </button>
        </div>

        <div v-if="error" class="error-message">
            {{ error }}
            <button @click="error = ''">Fechar</button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <span>Total de chamados</span>
                <strong>{{ summary.total }}</strong>
            </div>
            <div class="stat-card">
                <span>Abertos</span>
                <strong>{{ summary.open }}</strong>
            </div>
            <div class="stat-card">
                <span>Em atendimento</span>
                <strong>{{ summary.in_progress }}</strong>
            </div>
            <div class="stat-card">
                <span>Aguardando resposta</span>
                <strong>{{ summary.waiting }}</strong>
            </div>
            <div class="stat-card">
                <span>Resolvidos</span>
                <strong>{{ summary.resolved }}</strong>
            </div>
        </div>

        <div class="integration-notice">
            <strong>Atendimento inteligente preparado</strong>
            <p>
                A integração com agente de IA e e-mail está reservada para
                ativação futura. Atualmente, os atendimentos são manuais.
            </p>
            <span>IA desativada · E-mail automático desativado</span>
        </div>

        <div class="support-layout">
            <section class="ticket-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Chamados</h2>
                        <p>Solicitações de suporte registradas.</p>
                    </div>
                    <button class="secondary-button" @click="refresh">
                        Atualizar
                    </button>
                </div>

                <div class="filters">
                    <input
                        v-model="search"
                        placeholder="Buscar chamado, cliente ou protocolo..."
                        @keyup.enter="loadTickets"
                    />

                    <select v-model="statusFilter" @change="loadTickets">
                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div v-if="loading" class="empty-state">
                    Carregando chamados...
                </div>

                <div v-else-if="tickets.length === 0" class="empty-state">
                    Nenhum chamado encontrado.
                </div>

                <button
                    v-for="ticket in filteredTickets"
                    :key="ticket.id"
                    class="ticket-item"
                    :class="{ selected: selected?.id === ticket.id }"
                    @click="openTicket(ticket)"
                >
                    <div class="ticket-top">
                        <strong>{{ ticket.subject }}</strong>
                        <span class="priority" :class="ticket.priority">
                            {{ priorityLabels[ticket.priority] }}
                        </span>
                    </div>

                    <span class="ticket-protocol">
                        {{ ticket.protocol }} · {{ ticket.requester_name }}
                    </span>

                    <div class="ticket-bottom">
                        <span>{{ statusLabels[ticket.status] }}</span>
                        <span>{{ ticket.messages_count }} mensagens</span>
                    </div>
                </button>
            </section>

            <section class="conversation-panel">
                <template v-if="selected">
                    <div class="conversation-heading">
                        <div>
                            <span class="ticket-protocol">
                                {{ selected.protocol }}
                            </span>
                            <h2>{{ selected.subject }}</h2>
                            <p>
                                {{ selected.requester_name }} ·
                                {{ selected.requester_email }}
                            </p>
                        </div>

                        <select
                            v-model="selected.status"
                            @change="updateStatus"
                        >
                            <option value="open">Aberto</option>
                            <option value="in_progress">Em atendimento</option>
                            <option value="waiting">Aguardando resposta</option>
                            <option value="resolved">Resolvido</option>
                            <option value="closed">Fechado</option>
                        </select>
                    </div>

                    <div class="messages">
                        <article
                            v-for="message in selected.messages"
                            :key="message.id"
                            class="message"
                            :class="{
                                internal: message.is_internal,
                                admin: message.sender_type === 'admin'
                            }"
                        >
                            <div class="message-meta">
                                <strong>{{ message.sender_name }}</strong>
                                <span>{{ formatDate(message.created_at) }}</span>
                            </div>
                            <p>{{ message.message }}</p>
                            <small v-if="message.is_internal">
                                Nota interna
                            </small>
                        </article>
                    </div>

                    <div class="reply-area">
                        <textarea
                            v-model="replyText"
                            rows="4"
                            placeholder="Escreva uma resposta..."
                        ></textarea>

                        <label class="internal-check">
                            <input type="checkbox" v-model="internalReply" />
                            Registrar como nota interna
                        </label>

                        <button
                            class="primary-button"
                            :disabled="saving || !replyText.trim()"
                            @click="sendReply"
                        >
                            Enviar mensagem
                        </button>
                    </div>
                </template>

                <div v-else class="empty-state conversation-empty">
                    <strong>Selecione um chamado</strong>
                    <p>O histórico de mensagens será exibido aqui.</p>
                </div>
            </section>
        </div>

        <div v-if="showForm" class="modal-overlay">
            <form class="modal" @submit.prevent="createTicket">
                <div class="panel-heading">
                    <h2>Novo chamado</h2>
                    <button type="button" class="close-button"
                        @click="showForm = false">×</button>
                </div>

                <label>Nome do solicitante</label>
                <input v-model="form.requester_name" required maxlength="255" />

                <label>E-mail do solicitante</label>
                <input v-model="form.requester_email" type="email" required />

                <label>Assunto</label>
                <input v-model="form.subject" required maxlength="255" />

                <label>Descrição da solicitação</label>
                <textarea v-model="form.description" rows="5" required></textarea>

                <label>Prioridade</label>
                <select v-model="form.priority">
                    <option value="low">Baixa</option>
                    <option value="normal">Normal</option>
                    <option value="high">Alta</option>
                    <option value="urgent">Urgente</option>
                </select>

                <div class="modal-actions">
                    <button type="button" class="secondary-button"
                        @click="showForm = false">
                        Cancelar
                    </button>
                    <button class="primary-button" :disabled="saving">
                        Criar chamado
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>
.support-page {
    color: #292929;
    font-size: 13px;
}

.page-heading,
.panel-heading,
.conversation-heading,
.ticket-top,
.ticket-bottom,
.message-meta,
.modal-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.page-heading {
    margin-bottom: 25px;
}

.eyebrow {
    color: #a17b43;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

h1 {
    margin: 7px 0 5px;
    font-size: 26px;
    font-weight: 600;
}

h2 {
    margin: 0 0 5px;
    font-size: 16px;
    font-weight: 600;
}

p {
    margin: 0;
    color: #858585;
    font-size: 12px;
    line-height: 1.6;
}

.primary-button,
.secondary-button {
    min-height: 36px;
    padding: 8px 14px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.primary-button {
    border: 1px solid #252525;
    background: #252525;
    color: #fff;
}

.primary-button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.secondary-button {
    border: 1px solid #e5e0d8;
    background: #fff;
    color: #555;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 17px;
}

.stat-card,
.ticket-panel,
.conversation-panel,
.integration-notice {
    border: 1px solid #eae4d9;
    border-radius: 9px;
    background: #fff;
}

.stat-card {
    padding: 15px;
}

.stat-card span {
    display: block;
    color: #858585;
    font-size: 11px;
}

.stat-card strong {
    display: block;
    margin-top: 9px;
    font-size: 23px;
    font-weight: 600;
}

.integration-notice {
    margin-bottom: 18px;
    padding: 15px 17px;
    background: #faf8f4;
}

.integration-notice strong {
    font-size: 13px;
}

.integration-notice p {
    margin-top: 5px;
}

.integration-notice span {
    display: inline-block;
    margin-top: 8px;
    color: #98713c;
    font-size: 11px;
    font-weight: 600;
}

.support-layout {
    display: grid;
    grid-template-columns: minmax(280px, .85fr) minmax(0, 1.4fr);
    gap: 15px;
    align-items: stretch;
}

.ticket-panel,
.conversation-panel {
    min-width: 0;
    padding: 17px;
}

.panel-heading {
    margin-bottom: 14px;
}

.filters {
    display: grid;
    gap: 8px;
    margin-bottom: 12px;
}

input,
select,
textarea {
    width: 100%;
    min-width: 0;
    padding: 9px 10px;
    border: 1px solid #e6e1d9;
    border-radius: 6px;
    background: #fff;
    color: #333;
    font: inherit;
    font-size: 12px;
}

textarea {
    resize: vertical;
}

.ticket-item {
    display: block;
    width: 100%;
    margin-bottom: 8px;
    padding: 12px;
    border: 1px solid #eee9e1;
    border-radius: 7px;
    background: #fff;
    text-align: left;
    cursor: pointer;
}

.ticket-item.selected {
    border-color: #c49a55;
    background: #fcfaf6;
}

.ticket-top strong {
    overflow: hidden;
    font-size: 12px;
    text-overflow: ellipsis;
}

.ticket-protocol {
    display: block;
    margin-top: 6px;
    color: #999;
    font-size: 10px;
}

.ticket-bottom {
    margin-top: 9px;
    color: #858585;
    font-size: 10px;
}

.priority {
    padding: 3px 6px;
    border-radius: 4px;
    background: #f1eee8;
    color: #6f604b;
    font-size: 9px;
    white-space: nowrap;
}

.priority.urgent,
.priority.high {
    background: #fbe9e6;
    color: #a33c2d;
}

.conversation-heading {
    align-items: flex-start;
    padding-bottom: 14px;
    border-bottom: 1px solid #eee9e1;
}

.conversation-heading select {
    max-width: 155px;
}

.messages {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 390px;
    min-height: 200px;
    overflow-y: auto;
    padding: 15px 0;
}

.message {
    padding: 12px;
    border: 1px solid #eee9e1;
    border-radius: 7px;
    background: #fafafa;
}

.message.admin {
    border-color: #e8dfcf;
    background: #faf7f1;
}

.message.internal {
    border-style: dashed;
    background: #fff9e9;
}

.message-meta strong {
    font-size: 11px;
}

.message-meta span {
    color: #999;
    font-size: 10px;
}

.message p {
    margin-top: 8px;
    color: #444;
    white-space: pre-wrap;
}

.message small {
    display: inline-block;
    margin-top: 8px;
    color: #98713c;
    font-size: 10px;
}

.reply-area {
    display: grid;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px solid #eee9e1;
}

.reply-area .primary-button {
    justify-self: end;
}

.internal-check {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #777;
    font-size: 11px;
}

.internal-check input {
    width: auto;
}

.empty-state {
    padding: 30px 12px;
    color: #999;
    text-align: center;
    font-size: 12px;
}

.conversation-empty {
    display: grid;
    min-height: 350px;
    align-content: center;
    gap: 8px;
}

.conversation-empty strong {
    color: #555;
    font-size: 14px;
}

.modal-overlay {
    position: fixed;
    z-index: 1000;
    inset: 0;
    display: grid;
    place-items: center;
    padding: 15px;
    background: #0007;
}

.modal {
    display: grid;
    gap: 10px;
    width: min(520px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    padding: 22px;
    border-radius: 10px;
    background: #fff;
}

.modal label {
    color: #666;
    font-size: 11px;
    font-weight: 600;
}

.close-button {
    border: 0;
    background: transparent;
    font-size: 23px;
    cursor: pointer;
}

.modal-actions {
    justify-content: flex-end;
    margin-top: 8px;
}

.error-message {
    margin-bottom: 15px;
    padding: 12px;
    border-radius: 7px;
    background: #fff0ed;
    color: #a33;
    font-size: 12px;
}

.error-message button {
    float: right;
    border: 0;
    background: transparent;
    cursor: pointer;
}

@media (max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .support-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .conversation-heading {
        flex-direction: column;
    }

    .conversation-heading select {
        max-width: none;
    }
}
</style>
