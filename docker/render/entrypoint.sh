#!/bin/sh
# Starts the app. Fails early with a readable message when the setup is incomplete.
set -e
cd /var/www/html

PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/; s/Listen 10000/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Some hosted databases (Aiven) sign their TLS certificate with their own authority. Give the certificate as DB_SSL_CA_PEM
# (the text of ca.pem) or DB_SSL_CA_BASE64 (the same, base64 encoded) and it becomes the CA the database connection trusts.
if [ -n "${DB_SSL_CA_BASE64:-}" ]; then
    printf '%s' "$DB_SSL_CA_BASE64" | base64 -d > /etc/ssl/database-ca.pem
    export MYSQL_ATTR_SSL_CA=/etc/ssl/database-ca.pem
elif [ -n "${DB_SSL_CA_PEM:-}" ]; then
    printf '%s\n' "$DB_SSL_CA_PEM" > /etc/ssl/database-ca.pem
    export MYSQL_ATTR_SSL_CA=/etc/ssl/database-ca.pem
fi

for var in APP_KEY APP_URL DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
    eval "value=\${$var:-}"
    if [ -z "$value" ]; then echo "Missing environment variable: $var" >&2; exit 1; fi
done

php artisan migrate --force --no-interaction
php artisan config:cache
php artisan event:cache
php artisan view:cache
# route:cache fails when a route uses a closure; the app still works without it.
php artisan route:cache || echo "route cache skipped"

# Scheduled tasks (the container has no cron).
( while true; do php artisan schedule:run --no-interaction >/dev/null 2>&1; sleep 60; done ) &

exec apache2-foreground
