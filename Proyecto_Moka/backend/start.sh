#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Importar automáticamente las 18 tablas en Railway MySQL si la BD está vacía
php /var/www/html/init_railway_db.php || true

exec apache2-foreground
