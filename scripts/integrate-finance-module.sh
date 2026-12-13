#!/usr/bin/env bash
set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

APP="resources/js/App.vue"
COMPONENT="resources/js/components/Financeiro.vue"

if [[ ! -f "$COMPONENT" ]]; then
    echo "ERRO: Financeiro.vue não encontrado."
    exit 1
fi

BACKUP="$HOME/backups/barberia-app/integracao-financeiro-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP"
cp "$APP" "$BACKUP/App.vue"

python3 <<'PY'
from pathlib import Path

path = Path("resources/js/App.vue")
content = path.read_text()

import_line = "import Financeiro from './components/Financeiro.vue';"
render_line = """                <Financeiro
                    v-else-if="activeMenu === 'Financeiro'"
                />"""

if import_line not in content:
    anchor = "import Appointments from './components/Appointments.vue';"
    if anchor not in content:
        raise SystemExit("Import de Appointments não encontrado.")
    content = content.replace(anchor, anchor + "\n" + import_line, 1)

if render_line not in content:
    anchor = """                <div
                    v-else
                    class="page-heading"
                >"""

    if anchor not in content:
        raise SystemExit("Bloco final de fallback não encontrado.")

    content = content.replace(anchor, render_line + "\n\n" + anchor, 1)

path.write_text(content)
print("Financeiro integrado ao App.vue.")
PY

echo
echo "========== VALIDACAO =========="
npm run build

echo
echo "Integracao concluida."
echo "Backup: $BACKUP"
