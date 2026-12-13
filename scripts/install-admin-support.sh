#!/usr/bin/env bash

set -Eeuo pipefail

cd "$HOME/projetos/barberia-app"

MIGRATION="database/migrations/2026_12_13_073000_create_admin_support_tables.php"
BACKUP="storage/app/private/admin-support-backup-$(date +%Y%m%d-%H%M%S)"

echo
echo "=========================================="
echo " BARBERIA APP - INSTALACAO DO SUPORTE"
echo "=========================================="

# 1. Validar arquivos existentes
for file in \
    app/Http/Controllers/AdminSupportController.php \
    app/Models/SupportTicket.php \
    app/Models/SupportMessage.php \
    app/Models/SupportKnowledgeArticle.php \
    resources/js/AdminSupport.vue \
    "$MIGRATION" \
    routes/api.php \
    resources/js/AdminApp.vue
do
    if [[ ! -f "$file" ]]; then
        echo "ERRO: arquivo não encontrado: $file"
        exit 1
    fi
done

# 2. Validar pontos de integração antes de alterar qualquer arquivo
python3 <<'PY'
from pathlib import Path
import sys

routes = Path("routes/api.php").read_text()
admin = Path("resources/js/AdminApp.vue").read_text()
migration = Path(
    "database/migrations/2026_12_13_073000_create_admin_support_tables.php"
).read_text()

checks = [
    ("Import do Financeiro", "use App\\Http\\Controllers\\AdminPlatformFinanceController;" in routes),
    ("Grupo administrativo", "->prefix('admin')" in routes),
    ("Ponto de inserção das rotas", "Route::get(\n            '/dashboard'," in routes),
    ("Import do Financeiro no Vue", "import AdminPlatformFinance from './AdminPlatformFinance.vue';" in admin),
    ("Ponto de integração do Financeiro", '<AdminPlatformFinance\n                        v-else-if="activeModule === \'Financeiro\'"\n                    />' in admin),
    ("Migration com configuração inicial", "support_settings" in migration),
]

for name, ok in checks:
    print(f"[{'OK' if ok else 'ERRO'}] {name}")
    if not ok:
        sys.exit(1)
PY

# 3. Backup dos arquivos que serão alterados
mkdir -p "$BACKUP"

cp routes/api.php "$BACKUP/api.php"
cp resources/js/AdminApp.vue "$BACKUP/AdminApp.vue"
cp "$MIGRATION" "$BACKUP/$(basename "$MIGRATION")"

echo
echo "Backup criado em: $BACKUP"

# 4. Corrigir imports e integrar rotas e componente
python3 <<'PY'
from pathlib import Path

routes_path = Path("routes/api.php")
admin_path = Path("resources/js/AdminApp.vue")
migration_path = Path(
    "database/migrations/2026_12_13_073000_create_admin_support_tables.php"
)

routes = routes_path.read_text()
admin = admin_path.read_text()
migration = migration_path.read_text()

controller_import = "use App\\Http\\Controllers\\AdminSupportController;"

if controller_import not in routes:
    anchor = "use App\\Http\\Controllers\\AdminPlatformFinanceController;"
    routes = routes.replace(
        anchor,
        anchor + "\n" + controller_import,
        1
    )

route_block = """
        // Atendimento e suporte da plataforma
        Route::get('support/summary', [AdminSupportController::class, 'summary']);
        Route::get('support/tickets', [AdminSupportController::class, 'index']);
        Route::post('support/tickets', [AdminSupportController::class, 'store']);
        Route::get('support/tickets/{ticket}', [AdminSupportController::class, 'show']);
        Route::patch('support/tickets/{ticket}', [AdminSupportController::class, 'update']);
        Route::delete('support/tickets/{ticket}', [AdminSupportController::class, 'destroy']);
        Route::post('support/tickets/{ticket}/messages', [AdminSupportController::class, 'reply']);

        // Base de conhecimento para futura integração com IA
        Route::get('support/knowledge', [AdminSupportController::class, 'knowledgeIndex']);
        Route::post('support/knowledge', [AdminSupportController::class, 'knowledgeStore']);
        Route::patch('support/knowledge/{article}', [AdminSupportController::class, 'knowledgeUpdate']);
        Route::delete('support/knowledge/{article}', [AdminSupportController::class, 'knowledgeDestroy']);

        // Configurações reservadas para integrações futuras
        Route::get('support/settings', [AdminSupportController::class, 'settings']);
        Route::patch('support/settings', [AdminSupportController::class, 'updateSettings']);

"""

if "support/summary" not in routes:
    anchor = "        Route::get(\n            '/dashboard',"
    if anchor not in routes:
        raise SystemExit("Ponto de inserção das rotas não encontrado.")
    routes = routes.replace(anchor, route_block + anchor, 1)

routes_path.write_text(routes)

vue_import = "import AdminSupport from './AdminSupport.vue';"

if vue_import not in admin:
    anchor = "import AdminPlatformFinance from './AdminPlatformFinance.vue';"
    admin = admin.replace(anchor, anchor + "\n" + vue_import, 1)

component_block = """                    <AdminSupport
                        v-else-if="activeModule === 'Suporte'"
                    />

"""

if "v-else-if=\"activeModule === 'Suporte'\"" not in admin:
    anchor = """                    <AdminPlatformFinance
                        v-else-if="activeModule === 'Financeiro'"
                    />

"""
    if anchor not in admin:
        raise SystemExit("Ponto de integração do Financeiro não encontrado.")
    admin = admin.replace(anchor, anchor + component_block, 1)

admin_path.write_text(admin)

db_import = "use Illuminate\\Support\\Facades\\DB;"

if db_import not in migration:
    anchor = "use Illuminate\\Support\\Facades\\Schema;"
    if anchor not in migration:
        raise SystemExit("Import da Schema não encontrado na migration.")
    migration = migration.replace(anchor, anchor + "\n" + db_import, 1)

migration_path.write_text(migration)

print("Integração de rotas, componente e migration concluída.")
PY

# 5. Verificar sintaxe PHP
echo
echo "========== VALIDACAO PHP =========="

php -l app/Http/Controllers/AdminSupportController.php
php -l app/Models/SupportTicket.php
php -l app/Models/SupportMessage.php
php -l app/Models/SupportKnowledgeArticle.php
php -l "$MIGRATION"
php -l routes/api.php

# 6. Executar somente a migration do Suporte
echo
echo "========== MIGRATION DO SUPORTE =========="

php artisan migrate \
    --path="$MIGRATION" \
    --force

# 7. Validar rotas
echo
echo "========== ROTAS DO SUPORTE =========="

php artisan route:list --path=admin/support

# 8. Compilar frontend
echo
echo "========== BUILD FRONTEND =========="

npm run build

echo
echo "=========================================="
echo " INSTALACAO DO SUPORTE FINALIZADA"
echo "=========================================="
echo "Backup: $BACKUP"
echo "IA: desativada"
echo "E-mail automático: desativado"
