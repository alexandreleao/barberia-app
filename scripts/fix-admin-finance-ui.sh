#!/bin/bash

set -euo pipefail

cd "$HOME/projetos/barberia-app"

FILE="resources/js/AdminPlatformFinance.vue"
BACKUP_DIR="storage/app/private/admin-finance-ui-backup-$(date +%Y%m%d-%H%M%S)"

echo "=============================================="
echo " CORREÇÃO VISUAL - FINANCEIRO SUPER ADMIN"
echo "=============================================="

if [ ! -f "$FILE" ]; then
    echo "ERRO: componente Financeiro não encontrado."
    exit 1
fi

mkdir -p "$BACKUP_DIR"
cp "$FILE" "$BACKUP_DIR/AdminPlatformFinance.vue"

echo "Backup criado em: $BACKUP_DIR"

python3 <<'PY'
from pathlib import Path

file = Path("resources/js/AdminPlatformFinance.vue")
content = file.read_text()

marker = "/* FINANCEIRO_UI_CORRECTION_V1 */"

if marker in content:
    print("A correção visual já está aplicada.")
    raise SystemExit(0)

css = """
/* FINANCEIRO_UI_CORRECTION_V1 */

/* Título principal */
h1 {
    font-size: 1.8rem !important;
    line-height: 1.2 !important;
    font-weight: 600 !important;
    margin-top: 0 !important;
    margin-bottom: 0.4rem !important;
}

/* Cabeçalho e organização */
h1 + p {
    font-size: 0.9rem !important;
    line-height: 1.5 !important;
}

/* Botões compactos e proporcionais */
button,
:deep(.q-btn) {
    font-size: 0.875rem !important;
    line-height: 1.25 !important;
    min-height: 38px !important;
    height: auto !important;
    padding: 8px 16px !important;
    white-space: nowrap !important;
    width: auto !important;
    min-width: 0 !important;
    border-radius: 8px !important;
}

/* Evita quebra do texto dos botões */
button *,
:deep(.q-btn__content) {
    white-space: nowrap !important;
}

/* Melhor aproveitamento do cabeçalho em telas menores */
@media (max-width: 700px) {
    h1 {
        font-size: 1.5rem !important;
    }
}
"""

if "</style>" in content:
    content = content.replace("</style>", css + "\n</style>", 1)
else:
    content += "\n<style scoped>\n" + css + "\n</style>\n"

file.write_text(content)
print("Correção visual aplicada.")
PY

echo
echo "========== BUILD VUE =========="
npm run build

echo
echo "=============================================="
echo " CORREÇÃO VISUAL CONCLUÍDA"
echo "=============================================="
echo "Arquivo: $FILE"
echo "Backup: $BACKUP_DIR"
