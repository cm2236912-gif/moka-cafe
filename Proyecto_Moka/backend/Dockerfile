FROM php:8.2-apache

# Instalar extensiones requeridas por CodeIgniter 4 y FPDF (intl, mysqli, pdo_mysql, mbstring, zip, gd)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libonig-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) intl mysqli pdo_mysql mbstring zip gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Instalar dependencias PHP primero para aprovechar la caché de Docker
COPY composer.json composer.lock* ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Copiar código fuente del backend CodeIgniter 4
COPY . .

# Configurar Apache para servir public/ y permitir .htaccess + cabecera Authorization
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n    SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1\n</Directory>\n' > /etc/apache2/conf-available/moka-public.conf \
    && a2enconf moka-public

# Asegurar directorios escribibles para sesiones, caché, logs e imágenes subidas
RUN mkdir -p writable/cache writable/logs writable/session writable/uploads public/uploads/productos \
    && chown -R www-data:www-data writable public/uploads \
    && chmod -R 775 writable public/uploads

# Script de arranque compatible con el puerto dinámico $PORT de Railway
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

EXPOSE 8080

CMD ["/usr/local/bin/start.sh"]
