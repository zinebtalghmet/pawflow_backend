#!/bin/sh
set -e

cd /var/www/html

# Railway et Render imposent le port d'écoute par variable d'environnement.
export PORT="${PORT:-8080}"
envsubst '${PORT}' < /etc/nginx/nginx-site.template > /etc/nginx/http.d/default.conf
echo "nginx écoutera sur le port ${PORT}."

# APP_KEY est indispensable au chiffrement des sessions. Sur une plateforme
# managée elle vient des variables d'environnement ; en local on la génère.
if [ -z "${APP_KEY}" ] && [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# Attente de la base : sur docker compose, MySQL met quelques secondes à
# accepter les connexions même quand le conteneur est « up ».
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    printf 'Attente de la base de données'
    for i in $(seq 1 60); do
        if php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.(getenv('DB_PORT') ?: 3306), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; then
            echo ' — prête.'
            break
        fi
        printf '.'
        sleep 2
    done
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    php artisan db:seed --force
fi

# Caches de production. Ignorés en cas d'échec pour ne pas bloquer le démarrage.
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

php artisan storage:link 2>/dev/null || true

exec "$@"
