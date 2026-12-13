#!/usr/bin/env bash
set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

FILE="resources/js/AdminApp.vue"

if [[ ! -f "$FILE" ]]; then
    echo "ERRO: AdminApp.vue não encontrado."
    exit 1
fi

if ! grep -q 'Em desenvolvimento' "$FILE"; then
    echo "ERRO: texto original dos cards não encontrado."
    exit 1
fi

BACKUP="storage/app/private/admin-dashboard-modules-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP"
cp "$FILE" "$BACKUP/AdminApp.vue"

python3 <<'PY'
from pathlib import Path

path = Path("resources/js/AdminApp.vue")
content = path.read_text()

old = '''                        <div
                            v-for="item in menuItems.slice(1)"
                            :key="item.label"
                            class="module-card"
                        >'''

new = '''                        <div
                            v-for="item in menuItems.slice(1)"
                            :key="item.label"
                            class="module-card"
                            role="button"
                            tabindex="0"
                            @click="activeModule = item.label"
                            @keydown.enter="activeModule = item.label"
                            @keydown.space.prevent="activeModule = item.label"
                        >'''

if old not in content:
    raise SystemExit("ERRO: estrutura original dos cards não encontrada.")

content = content.replace(old, new, 1)
content = content.replace(
    '<p>Áreas que serão implementadas nas próximas etapas.</p>',
    '<p>Módulos disponíveis e integrados à plataforma.</p>',
    1
)
content = content.replace(
    '<span>Em desenvolvimento</span>',
    '<span class="module-status-complete">Módulo concluído</span>',
)

path.write_text(content)
PY

echo
echo "========== VERIFICAÇÃO =========="

if grep -q 'Em desenvolvimento' "$FILE"; then
    echo "ERRO: ainda existe texto antigo."
    cp "$BACKUP/AdminApp.vue" "$FILE"
    exit 1
fi

echo "Texto antigo removido."
echo "Cards configurados para abrir os módulos."

echo
echo "========== BUILD =========="

npm run build

echo
echo "=========================================="
echo " DASHBOARD ATUALIZADO COM SUCESSO"
echo "=========================================="
echo "Backup: $BACKUP"
