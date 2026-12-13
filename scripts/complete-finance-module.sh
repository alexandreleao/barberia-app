#!/usr/bin/env bash
set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

echo "=== BARBERIA APP | MODULO FINANCEIRO ==="

# Backup
BACKUP="$HOME/backups/barberia-app/financeiro-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP"

for f in \
    resources/js/App.vue \
    resources/js/components/Financeiro.vue \
    routes/api.php
do
    if [[ -f "$f" ]]; then
        mkdir -p "$BACKUP/$(dirname "$f")"
        cp "$f" "$BACKUP/$f"
    fi
done

echo "Backup: $BACKUP"

# Verificações
for f in \
    artisan \
    routes/api.php \
    resources/js/App.vue \
    app/Http/Controllers/PaymentController.php \
    app/Http/Controllers/ExpenseController.php \
    app/Http/Controllers/CashRegisterController.php \
    app/Http/Controllers/CashTransactionController.php
do
    [[ -f "$f" ]] || {
        echo "ERRO: arquivo ausente: $f"
        exit 1
    }
done

mkdir -p resources/js/components

# Componente financeiro
cat > resources/js/components/Financeiro.vue <<'VUE'
<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../services/api';

const aba = ref('resumo');
const carregando = ref(false);
const erro = ref('');
const sucesso = ref('');

const pagamentos = ref([]);
const despesas = ref([]);
const caixas = ref([]);
const movimentacoes = ref([]);

const pagamento = ref({
    appointment_id: '',
    amount: '',
    payment_method: 'cash',
    notes: '',
});

const despesa = ref({
    description: '',
    category: 'Supplies',
    amount: '',
    due_date: '',
    payment_method: 'cash',
    status: 'paid',
    notes: '',
});

const caixaForm = ref({ opening_balance: 0, notes: '' });

const movimento = ref({
    type: 'entry',
    description: '',
    amount: '',
    notes: '',
});

const caixaAberto = computed(() =>
    caixas.value.find(c => c.status === 'open') || null
);

function lista(data) {
    if (Array.isArray(data)) return data;
    if (Array.isArray(data?.data)) return data.data;
    return [];
}

function dinheiro(valor) {
    return Number(valor || 0).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

const totalRecebido = computed(() =>
    pagamentos.value
        .filter(p => p.status === 'paid')
        .reduce((s, p) => s + Number(p.amount || 0), 0)
);

const totalDespesas = computed(() =>
    despesas.value
        .filter(d => d.status === 'paid')
        .reduce((s, d) => s + Number(d.amount || 0), 0)
);

const saldo = computed(() => totalRecebido.value - totalDespesas.value);

const pagamentosPendentes = computed(() =>
    pagamentos.value
        .filter(p => p.status === 'pending')
        .reduce((s, p) => s + Number(p.amount || 0), 0)
);

async function carregar() {
    carregando.value = true;
    erro.value = '';

    try {
        const [p, d, c, m] = await Promise.all([
            api.get('/api/payments'),
            api.get('/api/expenses'),
            api.get('/api/cash-registers'),
            api.get('/api/cash-transactions'),
        ]);

        pagamentos.value = lista(p.data);
        despesas.value = lista(d.data);
        caixas.value = lista(c.data);
        movimentacoes.value = lista(m.data);
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível carregar os dados financeiros.';
    } finally {
        carregando.value = false;
    }
}

async function registrarPagamento() {
    erro.value = '';
    sucesso.value = '';

    try {
        await api.post('/api/payments', {
            ...pagamento.value,
            amount: Number(pagamento.value.amount),
        });

        pagamento.value = {
            appointment_id: '',
            amount: '',
            payment_method: 'cash',
            notes: '',
        };

        sucesso.value = 'Pagamento registrado.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível registrar o pagamento.';
    }
}

async function cancelarPagamento(id) {
    if (!confirm('Deseja cancelar este pagamento?')) return;

    try {
        await api.post(`/api/payments/${id}/cancel`);
        sucesso.value = 'Pagamento cancelado.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível cancelar o pagamento.';
    }
}

async function estornarPagamento(id) {
    const reason = prompt('Informe o motivo do estorno:');
    if (!reason) return;

    try {
        await api.post(`/api/payments/${id}/refund`, { reason });
        sucesso.value = 'Estorno solicitado.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível estornar o pagamento.';
    }
}

async function registrarDespesa() {
    try {
        await api.post('/api/expenses', {
            ...despesa.value,
            amount: Number(despesa.value.amount),
        });

        despesa.value = {
            description: '',
            category: 'Supplies',
            amount: '',
            due_date: '',
            payment_method: 'cash',
            status: 'paid',
            notes: '',
        };

        sucesso.value = 'Despesa cadastrada.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível cadastrar a despesa.';
    }
}

async function cancelarDespesa(id) {
    if (!confirm('Deseja cancelar esta despesa?')) return;

    try {
        await api.delete(`/api/expenses/${id}`);
        sucesso.value = 'Despesa cancelada.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível cancelar a despesa.';
    }
}

async function abrirCaixa() {
    try {
        await api.post('/api/cash-registers', {
            opening_balance: Number(caixaForm.value.opening_balance),
            notes: caixaForm.value.notes,
        });

        sucesso.value = 'Caixa aberto.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível abrir o caixa.';
    }
}

async function fecharCaixa(id) {
    const counted = prompt('Informe o valor contado no caixa:');
    if (counted === null || counted.trim() === '') return;

    try {
        await api.post(`/api/cash-registers/${id}/close`, {
            counted_balance: Number(counted),
        });

        sucesso.value = 'Caixa fechado.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível fechar o caixa.';
    }
}

async function registrarMovimento() {
    if (!caixaAberto.value) {
        erro.value = 'Abra um caixa antes de registrar movimentações.';
        return;
    }

    try {
        await api.post('/api/cash-transactions', {
            ...movimento.value,
            cash_register_id: caixaAberto.value.id,
            amount: Number(movimento.value.amount),
        });

        movimento.value = {
            type: 'entry',
            description: '',
            amount: '',
            notes: '',
        };

        sucesso.value = 'Movimentação registrada.';
        await carregar();
    } catch (e) {
        erro.value = e.response?.data?.message ||
            'Não foi possível registrar a movimentação.';
    }
}

function exportarRelatorio() {
    const linhas = [
        ['Tipo', 'Descrição', 'Valor', 'Status', 'Data'],
        ...pagamentos.value.map(p => [
            'Pagamento',
            `Pagamento #${p.id}`,
            p.amount,
            p.status,
            p.paid_at || '',
        ]),
        ...despesas.value.map(d => [
            'Despesa',
            d.description,
            d.amount,
            d.status,
            d.paid_at || d.due_date || '',
        ]),
    ];

    const csv = linhas.map(l =>
        l.map(v => `"${String(v ?? '').replaceAll('"', '""')}"`).join(';')
    ).join('\n');

    const blob = new Blob(['\ufeff' + csv], {
        type: 'text/csv;charset=utf-8;',
    });

    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'relatorio-financeiro.csv';
    a.click();
    URL.revokeObjectURL(url);
}

onMounted(carregar);
</script>

<template>
    <div class="financeiro">
        <header class="topo">
            <div>
                <h1>Financeiro</h1>
                <p>Controle financeiro da barbearia</p>
            </div>
            <button class="secundario" @click="exportarRelatorio">
                Exportar relatório
            </button>
        </header>

        <div v-if="erro" class="mensagem erro">{{ erro }}</div>
        <div v-if="sucesso" class="mensagem sucesso">{{ sucesso }}</div>

        <div class="indicadores">
            <article>
                <span>Receitas recebidas</span>
                <strong>{{ dinheiro(totalRecebido) }}</strong>
            </article>
            <article>
                <span>Despesas pagas</span>
                <strong>{{ dinheiro(totalDespesas) }}</strong>
            </article>
            <article>
                <span>Saldo</span>
                <strong>{{ dinheiro(saldo) }}</strong>
            </article>
            <article>
                <span>Pagamentos pendentes</span>
                <strong>{{ dinheiro(pagamentosPendentes) }}</strong>
            </article>
        </div>

        <nav class="abas">
            <button v-for="item in [
                ['resumo', 'Visão geral'],
                ['pagamentos', 'Pagamentos'],
                ['despesas', 'Despesas'],
                ['caixa', 'Caixa'],
                ['movimentos', 'Movimentações']
            ]" :key="item[0]"
                :class="{ ativa: aba === item[0] }"
                @click="aba = item[0]">
                {{ item[1] }}
            </button>
        </nav>

        <p v-if="carregando" class="carregando">
            Carregando informações...
        </p>

        <section v-else-if="aba === 'resumo'" class="painel">
            <h2>Resumo financeiro</h2>
            <p>Receitas: {{ dinheiro(totalRecebido) }}</p>
            <p>Despesas: {{ dinheiro(totalDespesas) }}</p>
            <p>Saldo: {{ dinheiro(saldo) }}</p>
            <button class="secundario" @click="carregar">Atualizar</button>
        </section>

        <section v-else-if="aba === 'pagamentos'" class="painel">
            <h2>Registrar pagamento</h2>

            <form @submit.prevent="registrarPagamento" class="formulario">
                <label>Agendamento
                    <input v-model="pagamento.appointment_id"
                        type="number" min="1" required>
                </label>
                <label>Valor
                    <input v-model="pagamento.amount"
                        type="number" min="0.01" step="0.01" required>
                </label>
                <label>Forma de pagamento
                    <select v-model="pagamento.payment_method">
                        <option value="cash">Dinheiro</option>
                        <option value="pix">PIX</option>
                        <option value="credit">Crédito</option>
                        <option value="debit">Débito</option>
                    </select>
                </label>
                <label>Observações
                    <input v-model="pagamento.notes">
                </label>
                <button class="principal">Registrar pagamento</button>
            </form>

            <h2>Pagamentos</h2>
            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <th>Agendamento</th>
                            <th>Valor</th>
                            <th>Forma</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in pagamentos" :key="p.id">
                            <td>#{{ p.appointment_id }}</td>
                            <td>{{ dinheiro(p.amount) }}</td>
                            <td>{{ p.payment_method }}</td>
                            <td>{{ p.status }}</td>
                            <td>
                                <button v-if="p.status === 'paid'"
                                    class="pequeno"
                                    @click="estornarPagamento(p.id)">
                                    Estornar
                                </button>
                                <button v-if="p.status === 'paid'"
                                    class="pequeno perigo"
                                    @click="cancelarPagamento(p.id)">
                                    Cancelar
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!pagamentos.length">
                            <td colspan="5">Nenhum pagamento encontrado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-else-if="aba === 'despesas'" class="painel">
            <h2>Cadastrar despesa</h2>

            <form @submit.prevent="registrarDespesa" class="formulario">
                <label>Descrição
                    <input v-model="despesa.description" required>
                </label>
                <label>Categoria
                    <select v-model="despesa.category">
                        <option value="Supplies">Produtos</option>
                        <option value="Utilities">Contas e serviços</option>
                        <option value="Rent">Aluguel</option>
                        <option value="Payroll">Pessoal</option>
                        <option value="Maintenance">Manutenção</option>
                        <option value="Other">Outros</option>
                    </select>
                </label>
                <label>Valor
                    <input v-model="despesa.amount"
                        type="number" min="0.01" step="0.01" required>
                </label>
                <label>Vencimento
                    <input v-model="despesa.due_date" type="date">
                </label>
                <label>Status
                    <select v-model="despesa.status">
                        <option value="paid">Paga</option>
                        <option value="pending">Pendente</option>
                    </select>
                </label>
                <label>Forma de pagamento
                    <select v-model="despesa.payment_method">
                        <option value="cash">Dinheiro</option>
                        <option value="pix">PIX</option>
                        <option value="credit">Crédito</option>
                        <option value="debit">Débito</option>
                    </select>
                </label>
                <button class="principal">Cadastrar despesa</button>
            </form>

            <h2>Despesas registradas</h2>
            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in despesas" :key="d.id">
                            <td>{{ d.description }}</td>
                            <td>{{ d.category }}</td>
                            <td>{{ dinheiro(d.amount) }}</td>
                            <td>{{ d.status }}</td>
                            <td>
                                <button class="pequeno perigo"
                                    @click="cancelarDespesa(d.id)">
                                    Cancelar
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!despesas.length">
                            <td colspan="5">Nenhuma despesa encontrada.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-else-if="aba === 'caixa'" class="painel">
            <h2>Controle de caixa</h2>

            <form v-if="!caixaAberto" @submit.prevent="abrirCaixa"
                class="formulario">
                <label>Saldo inicial
                    <input v-model="caixaForm.opening_balance"
                        type="number" min="0" step="0.01">
                </label>
                <label>Observações
                    <input v-model="caixaForm.notes">
                </label>
                <button class="principal">Abrir caixa</button>
            </form>

            <div v-else>
                <p>Caixa aberto: #{{ caixaAberto.id }}</p>
                <p>Saldo inicial:
                    {{ dinheiro(caixaAberto.opening_balance) }}
                </p>
                <button class="principal"
                    @click="fecharCaixa(caixaAberto.id)">
                    Fechar caixa
                </button>
            </div>

            <h2>Histórico de caixas</h2>
            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <th>Caixa</th>
                            <th>Saldo inicial</th>
                            <th>Fechamento</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in caixas" :key="c.id">
                            <td>#{{ c.id }}</td>
                            <td>{{ dinheiro(c.opening_balance) }}</td>
                            <td>{{ c.closed_at || 'Em aberto' }}</td>
                            <td>{{ c.status }}</td>
                        </tr>
                        <tr v-if="!caixas.length">
                            <td colspan="4">Nenhum caixa encontrado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-else-if="aba === 'movimentos'" class="painel">
            <h2>Nova movimentação</h2>

            <form @submit.prevent="registrarMovimento" class="formulario">
                <label>Tipo
                    <select v-model="movimento.type">
                        <option value="entry">Entrada</option>
                        <option value="exit">Saída</option>
                        <option value="adjustment">Ajuste</option>
                    </select>
                </label>
                <label>Descrição
                    <input v-model="movimento.description" required>
                </label>
                <label>Valor
                    <input v-model="movimento.amount"
                        type="number" min="0.01" step="0.01" required>
                </label>
                <label>Observações
                    <input v-model="movimento.notes">
                </label>
                <button class="principal" :disabled="!caixaAberto">
                    Registrar movimentação
                </button>
            </form>

            <h2>Histórico de movimentações</h2>
            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Tipo</th>
                            <th>Valor</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in movimentacoes" :key="m.id">
                            <td>{{ m.description }}</td>
                            <td>{{ m.type }}</td>
                            <td>{{ dinheiro(m.amount) }}</td>
                            <td>{{ m.occurred_at }}</td>
                        </tr>
                        <tr v-if="!movimentacoes.length">
                            <td colspan="4">Nenhuma movimentação encontrada.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<style scoped>
.financeiro { width: 100%; color: #252525; }
.topo { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
.topo h1 { font-size: 24px; font-weight: 700; margin: 0 0 5px; }
.topo p { font-size: 13px; color: #777; margin: 0; }
.indicadores { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 14px; margin-bottom: 22px; }
.indicadores article,.painel { background: #fff; border: 1px solid #e9e5df; border-radius: 10px; padding: 18px; }
.indicadores span { display: block; font-size: 12px; color: #777; margin-bottom: 10px; }
.indicadores strong { font-size: 21px; }
.abas { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
.abas button,.principal,.secundario,.pequeno { border: 0; border-radius: 6px; cursor: pointer; font-size: 13px; padding: 10px 14px; }
.abas button { background: #f0efed; color: #444; }
.abas button.ativa,.principal { background: #c49a55; color: #fff; }
.secundario { background: #252525; color: #fff; }
.painel h2 { font-size: 16px; margin: 8px 0 16px; }
.painel h2:not(:first-child) { margin-top: 28px; }
.painel p { font-size: 13px; color: #666; }
.formulario { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; margin: 16px 0 24px; }
.formulario label { display: flex; flex-direction: column; gap: 6px; font-size: 12px; color: #555; }
.formulario input,.formulario select { width: 100%; min-height: 40px; padding: 9px 10px; border: 1px solid #ddd; border-radius: 6px; background: #fff; color: #252525; font-size: 13px; }
.formulario button { justify-self: start; align-self: end; }
.tabela { width: 100%; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12px; }
th,td { padding: 12px 10px; border-bottom: 1px solid #eee; text-align: left; white-space: nowrap; }
th { background: #f8f7f5; color: #555; font-weight: 600; }
.pequeno { background: #eee; padding: 6px 9px; margin: 2px; font-size: 11px; }
.perigo { color: #a32929; }
.mensagem { padding: 12px 14px; margin-bottom: 14px; border-radius: 6px; font-size: 13px; }
.erro { background: #fff0f0; color: #a32929; }
.sucesso { background: #edf8ef; color: #236b34; }
.carregando { padding: 25px; color: #777; }
@media(max-width:850px) { .indicadores { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media(max-width:560px) { .topo { align-items: flex-start; flex-direction: column; } .formulario { grid-template-columns: 1fr; } .indicadores strong { font-size: 17px; } }
</style>
VUE

# Integração mínima ao App.vue
python3 <<'PY'
from pathlib import Path

path = Path("resources/js/App.vue")
content = path.read_text()

imp = "import Financeiro from './components/Financeiro.vue';"
if imp not in content:
    anchor = "import Appointments from './components/Appointments.vue';"
    if anchor not in content:
        raise SystemExit("Import de Appointments não encontrado. App.vue preservado.")
    content = content.replace(anchor, anchor + "\n" + imp, 1)

render = '<Financeiro v-else-if="activeMenu === \'Financeiro\'" />'
if render not in content:
    anchor = '<div v-else class="page-heading">'
    if anchor not in content:
        raise SystemExit("Placeholder do App.vue não encontrado. App.vue preservado.")
    content = content.replace(anchor, render + "\n\n                    " + anchor, 1)

path.write_text(content)
print("Financeiro integrado ao App.vue.")
PY

# Validações
php -l app/Http/Controllers/PaymentController.php
php -l app/Http/Controllers/ExpenseController.php
php -l app/Http/Controllers/CashRegisterController.php
php -l app/Http/Controllers/CashTransactionController.php

npm run build

echo
echo "=== COMPONENTE FINANCEIRO CRIADO E COMPILADO ==="
echo "Backup: $BACKUP"
