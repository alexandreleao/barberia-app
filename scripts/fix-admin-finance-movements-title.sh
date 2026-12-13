#!/bin/bash

set -euo pipefail

cd "$HOME/projetos/barberia-app"

FILE="resources/js/AdminPlatformFinance.vue"
BACKUP_DIR="storage/app/private/admin-finance-title-backup-$(date +%Y%m%d-%H%M%S)"

echo "========== CORREÇÃO DO TÍTULO MOVIMENTAÇÕES =========="

if [ ! -f "$FILE" ]; then
    echo "ERRO: componente não encontrado."
    exit 1
fi

mkdir -p "$BACKUP_DIR"
cp "$FILE" "$BACKUP_DIR/AdminPlatformFinance.vue"

python3 <<'PY'
from pathlib import Path

file = Path("resources/js/AdminPlatformFinance.vue")
content = file.read_text()

marker = "FINANCEIRO_MOVEMENTS_TITLE_V1"

if marker in content:
    print("Correção já aplicada.")
    raise SystemExit(0)

css = """
/* FINANCEIRO_MOVEMENTS_TITLE_V1 */

/* Título da seção de movimentações */
h2,
h2[class*="text-"],
h3[class*="text-"],
.text-4xl,
.text-5xl,
.text-6xl,
.text-7xl {
    font-size: 1.5rem !important;
    line-height: 1.3 !important;
    font-weight: 600 !important;
}

/* Ajuste para telas menores */
@media (max-width: 700px) {
    h2,
    h2[class*="text-"],
    h3[class*="text-"],
    .text-4xl,
    .text-5xl,
    .text-6xl,
    .text-7xl {
        font-size: 1.3rem !important;
    }
}
"""

content += "\n<style scoped>\n" + css + "\n</style>\n"

file.write_text(content)
print("Título de Movimentações ajustado.")
PY

echo
echo "========== BUILD =========="
npm run build

echo
echo "========== CONCLUÍDO =========="
echo "Backup: $BACKUP_DIR"
echo "Arquivo alterado: $FILE"
