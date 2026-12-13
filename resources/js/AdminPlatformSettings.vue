<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from './services/api';

const loading = ref(false);
const saving = ref(false);
const error = ref('');
const success = ref('');

const form = reactive({
    platform_name: 'Barberia App',
    description: 'Marketplace de serviços',
    locale: 'pt_BR',
    currency: 'BRL',
    timezone: 'America/Bahia',
    registrations_enabled: true,
    barbershop_approval_required: true,
    maintenance_mode: false,
});

async function loadSettings() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/api/admin/settings');
        Object.assign(form, response.data);
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível carregar as configurações.';
    } finally {
        loading.value = false;
    }
}

async function saveSettings() {
    saving.value = true;
    error.value = '';
    success.value = '';

    try {
        const response = await api.put('/api/admin/settings', form);
        Object.assign(form, response.data.settings);
        success.value = response.data.message;
    } catch (err) {
        error.value = err.response?.data?.message
            || 'Não foi possível salvar as configurações.';
    } finally {
        saving.value = false;
    }
}

onMounted(loadSettings);
</script>

<template>
    <div class="settings-page">
        <header class="settings-header">
            <div>
                <span class="eyebrow">ADMINISTRAÇÃO DA PLATAFORMA</span>
                <h1>Configurações</h1>
                <p>Gerencie as configurações gerais do marketplace.</p>
            </div>

            <button
                class="save-button"
                :disabled="saving || loading"
                @click="saveSettings"
            >
                {{ saving ? 'Salvando...' : 'Salvar alterações' }}
            </button>
        </header>

        <div v-if="error" class="feedback error">{{ error }}</div>
        <div v-if="success" class="feedback success">{{ success }}</div>

        <div v-if="loading" class="loading">
            Carregando configurações...
        </div>

        <template v-else>
            <section class="settings-card">
                <div class="section-heading">
                    <span class="material-icons">store</span>
                    <div>
                        <h2>Identidade da plataforma</h2>
                        <p>Informações institucionais do marketplace.</p>
                    </div>
                </div>

                <div class="form-grid">
                    <label>
                        Nome da plataforma
                        <input v-model="form.platform_name" maxlength="120">
                    </label>

                    <label>
                        Descrição
                        <input v-model="form.description" maxlength="500">
                    </label>
                </div>
            </section>

            <section class="settings-card">
                <div class="section-heading">
                    <span class="material-icons">public</span>
                    <div>
                        <h2>Configurações gerais</h2>
                        <p>Idioma, moeda e fuso horário.</p>
                    </div>
                </div>

                <div class="form-grid three-columns">
                    <label>
                        Idioma
                        <select v-model="form.locale">
                            <option value="pt_BR">Português (Brasil)</option>
                        </select>
                    </label>

                    <label>
                        Moeda
                        <select v-model="form.currency">
                            <option value="BRL">Real brasileiro (BRL)</option>
                        </select>
                    </label>

                    <label>
                        Fuso horário
                        <select v-model="form.timezone">
                            <option value="America/Bahia">Salvador / Bahia</option>
                            <option value="America/Sao_Paulo">São Paulo</option>
                            <option value="America/Manaus">Manaus</option>
                            <option value="America/Belem">Belém</option>
                            <option value="America/Fortaleza">Fortaleza</option>
                            <option value="America/Recife">Recife</option>
                        </select>
                    </label>
                </div>
            </section>

            <section class="settings-card">
                <div class="section-heading">
                    <span class="material-icons">group_add</span>
                    <div>
                        <h2>Cadastros e acesso</h2>
                        <p>Controle de entrada de novos estabelecimentos.</p>
                    </div>
                </div>

                <label class="toggle-row">
                    <span>
                        <strong>Permitir novos cadastros</strong>
                        <small>Permite iniciar novos cadastros na plataforma.</small>
                    </span>
                    <input type="checkbox" v-model="form.registrations_enabled">
                </label>

                <label class="toggle-row">
                    <span>
                        <strong>Exigir aprovação de estabelecimentos</strong>
                        <small>Novas barbearias precisam de aprovação administrativa.</small>
                    </span>
                    <input type="checkbox" v-model="form.barbershop_approval_required">
                </label>
            </section>

            <section class="settings-card">
                <div class="section-heading">
                    <span class="material-icons">tune</span>
                    <div>
                        <h2>Recursos da plataforma</h2>
                        <p>Estado das integrações e funcionalidades futuras.</p>
                    </div>
                </div>

                <div class="integration-row">
                    <span>
                        <strong>Agente de IA do Suporte</strong>
                        <small>Integração ainda não configurada.</small>
                    </span>
                    <span class="status-disabled">Desativado</span>
                </div>

                <div class="integration-row">
                    <span>
                        <strong>E-mail automático do Suporte</strong>
                        <small>Integração ainda não configurada.</small>
                    </span>
                    <span class="status-disabled">Desativado</span>
                </div>

                <p class="notice">
                    A ativação dessas integrações será disponibilizada
                    quando os provedores e as credenciais forem configurados.
                    O controle de ativação ficará independente para cada serviço.
                </p>
            </section>

            <section class="settings-card">
                <div class="section-heading">
                    <span class="material-icons">security</span>
                    <div>
                        <h2>Segurança e manutenção</h2>
                        <p>Controle administrativo de manutenção.</p>
                    </div>
                </div>

                <label class="toggle-row">
                    <span>
                        <strong>Modo de manutenção</strong>
                        <small>
                            Registra a intenção de colocar a plataforma em manutenção.
                            A aplicação global ainda não é bloqueada por esta opção.
                        </small>
                    </span>
                    <input type="checkbox" v-model="form.maintenance_mode">
                </label>
            </section>

            <div class="bottom-actions">
                <button
                    class="save-button"
                    :disabled="saving"
                    @click="saveSettings"
                >
                    {{ saving ? 'Salvando...' : 'Salvar configurações' }}
                </button>
            </div>
        </template>
    </div>
</template>

<style scoped>
.settings-page {
    color: #292929;
    font-size: 13px;
}

.settings-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
}

.eyebrow {
    color: #a17b43;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.4px;
}

h1 {
    margin: 7px 0 5px;
    font-size: 26px;
    font-weight: 600;
}

h2 {
    margin: 0 0 4px;
    font-size: 15px;
    font-weight: 600;
}

p {
    margin: 0;
    color: #858585;
    font-size: 12px;
    line-height: 1.5;
}

.settings-card {
    margin-bottom: 14px;
    padding: 20px;
    border: 1px solid #eae4d9;
    border-radius: 9px;
    background: #fff;
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.section-heading > .material-icons {
    color: #a17b43;
    font-size: 22px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.three-columns {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.form-grid label {
    display: flex;
    flex-direction: column;
    gap: 7px;
    color: #555;
    font-size: 12px;
    font-weight: 600;
}

input:not([type="checkbox"]),
select {
    width: 100%;
    min-height: 38px;
    padding: 8px 10px;
    border: 1px solid #e5e0d8;
    border-radius: 7px;
    background: #fff;
    color: #333;
    font: inherit;
}

.toggle-row,
.integration-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-top: 1px solid #f0ede8;
}

.toggle-row:first-of-type,
.integration-row:first-of-type {
    border-top: 0;
}

.toggle-row span,
.integration-row span {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.toggle-row strong,
.integration-row strong {
    font-size: 12px;
    font-weight: 600;
}

.toggle-row small,
.integration-row small {
    color: #858585;
    font-size: 11px;
    line-height: 1.5;
}

input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: #a17b43;
    cursor: pointer;
    flex-shrink: 0;
}

.status-disabled {
    padding: 5px 9px;
    border-radius: 20px;
    background: #f2efea;
    color: #777;
    font-size: 11px;
    white-space: nowrap;
}

.notice {
    margin-top: 12px;
    padding: 12px;
    border-radius: 7px;
    background: #f8f6f2;
}

.save-button {
    min-height: 38px;
    padding: 8px 16px;
    border: 1px solid #252525;
    border-radius: 7px;
    background: #252525;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.save-button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.bottom-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 18px;
}

.feedback {
    margin-bottom: 15px;
    padding: 11px 13px;
    border-radius: 7px;
    font-size: 12px;
}

.error {
    background: #fff0ef;
    color: #a33;
}

.success {
    background: #edf7ef;
    color: #28733b;
}

.loading {
    padding: 30px;
    text-align: center;
    color: #858585;
}

@media (max-width: 700px) {
    .settings-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .form-grid,
    .three-columns {
        grid-template-columns: 1fr;
    }

    .settings-card {
        padding: 15px;
    }
}
</style>
