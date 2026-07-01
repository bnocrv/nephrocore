#!/usr/bin/env bash

# Script opcional para demonstração local do NephroCore.
# Ele limpa o cache do Laravel e sobe o servidor em 127.0.0.1:8000.
#
# Atenção:
# - Este script não altera o arquivo .env.
# - Este script não roda migrations automaticamente.
# - Este script não roda seeders automaticamente.
# - Verifique manualmente se o MySQL está rodando antes de iniciar a demo.

set -e

echo "== NephroCore: demonstração local =="
echo

if [ ! -f artisan ]; then
    echo "Erro: execute este script na raiz do projeto Laravel, onde fica o arquivo artisan."
    exit 1
fi

echo "Lembrete: se o projeto usa MySQL no WSL, verifique em outro terminal:"
echo "  sudo service mysql status"
echo
echo "Se o MySQL não estiver rodando, inicie com:"
echo "  sudo service mysql start"
echo

echo "Limpando cache do Laravel..."
php artisan optimize:clear

echo
echo "Subindo Laravel em http://127.0.0.1:8000"
echo "Mantenha este terminal aberto durante a demonstração."
echo "Para encerrar, pressione Ctrl + C."
echo

php artisan serve --host=127.0.0.1 --port=8000
