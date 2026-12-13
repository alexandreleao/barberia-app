#!/bin/bash

set -euo pipefail

cd "$HOME/projetos/barberia-app"

echo
echo "======================================"
echo " BARBERIA APP - VERIFICAÇÃO SUPER ADMIN"
echo "======================================"
echo

echo "1/5 - Verificando estado do Git..."
git status -sb

echo
echo "2/5 - Validando sintaxe dos controllers Admin..."

for file in app/Http/Controllers/Admin*.php; do
    if [ -f "$file" ]; then
        php -l "$file"
    fi
done

echo
echo "3/5 - Verificando rotas administrativas..."
php artisan route:list --path=api/admin

echo
echo "4/5 - Executando testes Laravel..."
php artisan test

echo
echo "5/5 - Compilando frontend..."
npm run build

echo
echo "======================================"
echo " VERIFICAÇÕES CONCLUÍDAS"
echo "======================================"
