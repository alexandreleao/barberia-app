#!/usr/bin/env bash
set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

APP="resources/js/App.vue"
COMPONENT="resources/js/components/Configuracoes.vue"

if [[ ! -f "$APP" ]]; then
    echo "ERRO: App.vue não encontrado."
    exit 1
fi

if [[ ! -f "resources/js/services/api.js" ]]; then
    echo "ERRO: Serviço da API não encontrado."
    exit 1
fi

BACKUP="$HOME/backups/barberia-app/configuracoes-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP"
cp "$APP" "$BACKUP/App.vue"

if [[ -f "$COMPONENT" ]]; then
    cp "$COMPONENT" "$BACKUP/Configuracoes.vue"
fi

echo "Criando componente de Configurações..."

cat > "$COMPONENT" <<'VUE'
<template>
    <section class="settings-page">
        <header class="settings-heading">
            <div>
                <h2>Configurações</h2>
                <p>Gerencie os dados e as preferências da sua barbearia.</p>
            </div>

            <span class="settings-status" :class="{ saved: exists }">
                {{ exists ? 'Configuração cadastrada' : 'Cadastro inicial' }}
            </span>
        </header>

        <div v-if="loading" class="settings-message">
            Carregando configurações...
        </div>

        <div v-else class="settings-card">
            <form @submit.prevent="save">
                <section class="settings-section">
                    <h3>Dados da barbearia</h3>

                    <div class="settings-grid">
                        <label class="settings-field">
                            <span>Nome fantasia *</span>
                            <input v-model.trim="form.trade_name" required maxlength="120">
                        </label>

                        <label class="settings-field">
                            <span>Razão social</span>
                            <input v-model.trim="form.legal_name">
                        </label>

                        <label class="settings-field">
                            <span>CNPJ</span>
                            <input v-model.trim="form.cnpj" maxlength="18">
                        </label>

                        <label class="settings-field">
                            <span>Caminho da logo</span>
                            <input v-model.trim="form.logo_path" placeholder="Opcional">
                        </label>
                    </div>
                </section>

                <section class="settings-section">
                    <h3>Contato</h3>

                    <div class="settings-grid">
                        <label class="settings-field">
                            <span>Telefone</span>
                            <input v-model.trim="form.phone" type="tel">
                        </label>

                        <label class="settings-field">
                            <span>WhatsApp</span>
                            <input v-model.trim="form.whatsapp" type="tel">
                        </label>

                        <label class="settings-field">
                            <span>E-mail</span>
                            <input v-model.trim="form.email" type="email">
                        </label>
                    </div>
                </section>

                <section class="settings-section">
                    <h3>Endereço</h3>

                    <div class="settings-grid">
                        <label class="settings-field">
                            <span>CEP</span>
                            <input v-model.trim="form.zip_code">
                        </label>

                        <label class="settings-field">
                            <span>Logradouro</span>
                            <input v-model.trim="form.street">
                        </label>

                        <label class="settings-field">
                            <span>Número</span>
                            <input v-model.trim="form.number">
                        </label>

                        <label class="settings-field">
                            <span>Complemento</span>
                            <input v-model.trim="form.complement">
                        </label>

                        <label class="settings-field">
                            <span>Bairro</span>
                            <input v-model.trim="form.neighborhood">
                        </label>

                        <label class="settings-field">
                            <span>Cidade</span>
                            <input v-model.trim="form.city">
                        </label>

                        <label class="settings-field">
                            <span>Estado (UF)</span>
                            <input v-model.trim="form.state" maxlength="2">
                        </label>
                    </div>
                </section>

                <section class="settings-section">
                    <h3>Preferências operacionais</h3>

                    <div class="settings-grid">
                        <label class="settings-field">
                            <span>Fuso horário</span>
                            <select v-model="form.timezone">
                                <option value="America/Bahia">America/Bahia</option>
                                <option value="America/Sao_Paulo">America/Sao_Paulo</option>
                                <option value="America/Recife">America/Recife</option>
                                <option value="America/Manaus">America/Manaus</option>
                                <option value="America/Belem">America/Belem</option>
                                <option value="America/Rio_Branco">America/Rio_Branco</option>
                            </select>
                        </label>

                        <label class="settings-field">
                            <span>Intervalo dos agendamentos (minutos)</span>
                            <input
                                v-model.number="form.booking_interval_minutes"
                                type="number"
                                min="5"
                                max="120"
                                step="5"
                                required
                            >
                        </label>
                    </div>
                </section>

                <div v-if="error" class="settings-alert error">
                    {{ error }}
                </div>

                <div v-if="success" class="settings-alert success">
                    {{ success }}
                </div>

                <div class="settings-actions">
                    <button type="button" class="settings-button secondary"
                        @click="load">
                        Recarregar
                    </button>

                    <button type="submit" class="settings-button primary"
                        :disabled="saving">
                        {{ saving ? 'Salvando...' : 'Salvar configurações' }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue';
import api from '../services/api';

const loading = ref(true);
const saving = ref(false);
const exists = ref(false);
const error = ref('');
const success = ref('');

const emptyForm = () => ({
    trade_name: '',
    legal_name: '',
    cnpj: '',
    phone: '',
    whatsapp: '',
    email: '',
    zip_code: '',
    street: '',
    number: '',
    complement: '',
    neighborhood: '',
    city: '',
    state: '',
    logo_path: '',
    timezone: 'America/Bahia',
    booking_interval_minutes: 30,
});

const form = reactive(emptyForm());

function applyData(data = {}) {
    Object.assign(form, emptyForm(), data);

    if (!form.timezone) {
        form.timezone = 'America/Bahia';
    }

    if (!form.booking_interval_minutes) {
        form.booking_interval_minutes = 30;
    }
}

function getErrorMessage(exception) {
    const errors = exception?.response?.data?.errors;

    if (errors) {
        return Object.values(errors).flat().join(' ');
    }

    return exception?.response?.data?.message
        || 'Não foi possível concluir a operação. Tente novamente.';
}

async function load() {
    loading.value = true;
    error.value = '';
    success.value = '';

    try {
        const response = await api.get('/business-settings');
        applyData(response.data?.data || {});
        exists.value = true;
    } catch (exception) {
        if (exception.response?.status === 404) {
            applyData();
            exists.value = false;
        } else {
            error.value = getErrorMessage(exception);
        }
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    error.value = '';
    success.value = '';

    const payload = {
        ...form,
        booking_interval_minutes: Number(form.booking_interval_minutes),
    };

    try {
        let response;

        if (exists.value) {
            response = await api.patch('/business-settings', payload);
        } else {
            response = await api.post('/business-settings', payload);
        }

        applyData(response.data?.data || payload);
        exists.value = true;
        success.value = response.data?.message
            || 'Configurações salvas com sucesso.';
    } catch (exception) {
        error.value = getErrorMessage(exception);
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<style scoped>
.settings-page {
    width: 100%;
    color: #252525;
    font-family: inherit;
}

.settings-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
}

.settings-heading h2 {
    margin: 0 0 5px;
    font-size: 21px;
    font-weight: 700;
}

.settings-heading p {
    margin: 0;
    color: #777;
    font-size: 13px;
}

.settings-status {
    padding: 7px 11px;
    border-radius: 6px;
    background: #f1f1f1;
    color: #666;
    font-size: 11px;
    white-space: nowrap;
}

.settings-status.saved {
    background: #edf5ed;
    color: #397442;
}

.settings-card {
    padding: 22px;
    border: 1px solid #e8e8e8;
    border-radius: 9px;
    background: #fff;
}

.settings-section {
    padding-bottom: 22px;
    margin-bottom: 22px;
    border-bottom: 1px solid #ededed;
}

.settings-section h3 {
    margin: 0 0 17px;
    font-size: 15px;
    font-weight: 700;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.settings-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.settings-field span {
    color: #555;
    font-size: 12px;
    font-weight: 600;
}

.settings-field input,
.settings-field select {
    width: 100%;
    min-height: 39px;
    padding: 8px 11px;
    border: 1px solid #dedede;
    border-radius: 6px;
    outline: none;
    background: #fff;
    color: #252525;
    font: inherit;
    font-size: 13px;
    box-sizing: border-box;
}

.settings-field input:focus,
.settings-field select:focus {
    border-color: #c49a55;
    box-shadow: 0 0 0 2px rgba(196, 154, 85, .12);
}

.settings-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 5px;
}

.settings-button {
    min-height: 37px;
    padding: 8px 15px;
    border: 0;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.settings-button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.settings-button.primary {
    background: #c49a55;
    color: #fff;
}

.settings-button.secondary {
    border: 1px solid #ddd;
    background: #fff;
    color: #444;
}

.settings-message {
    padding: 25px;
    color: #777;
    font-size: 13px;
}

.settings-alert {
    margin: 12px 0;
    padding: 11px 13px;
    border-radius: 6px;
    font-size: 12px;
}

.settings-alert.error {
    background: #fff0f0;
    color: #a52d2d;
}

.settings-alert.success {
    background: #edf6ed;
    color: #397442;
}

@media (max-width: 700px) {
    .settings-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .settings-card {
        padding: 15px;
    }

    .settings-grid {
        grid-template-columns: 1fr;
    }

    .settings-actions {
        flex-direction: column-reverse;
    }

    .settings-button {
        width: 100%;
    }
}
</style>
VUE

echo "Integrando Configuracoes.vue ao App.vue..."

python3 <<'PY'
from pathlib import Path

path = Path("resources/js/App.vue")
content = path.read_text()

import_line = "import Configuracoes from './components/Configuracoes.vue';"
render_line = """                <Configuracoes
                    v-else-if="activeMenu === 'Configurações'"
                />"""

if import_line not in content:
    anchor = "import Appointments from './components/Appointments.vue';"
    if anchor not in content:
        raise SystemExit("ERRO: import de Appointments não encontrado. App.vue não foi alterado.")
    content = content.replace(anchor, anchor + "\n" + import_line, 1)

if render_line not in content:
    anchor = """                <div
                    v-else
                    class="page-heading"
                >"""

    if anchor not in content:
        raise SystemExit("ERRO: bloco de fallback não encontrado. App.vue não foi alterado.")

    content = content.replace(anchor, render_line + "\n\n" + anchor, 1)

path.write_text(content)
print("Componente integrado ao App.vue.")
PY

echo
echo "========== VALIDANDO ROTAS =========="
php artisan route:list --path=business-settings

echo
echo "========== VALIDANDO COMPILACAO =========="
npm run build

echo
echo "========== CONCLUIDO =========="
echo "Componente: $COMPONENT"
echo "Backup: $BACKUP"
echo "Atenção: a opção Configurações precisa estar disponível no menu lateral."
