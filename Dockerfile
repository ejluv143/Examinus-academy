# Development image. Production runs on the school's cPanel (PHP + MySQL), not Docker.
FROM php:8.6-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libicu-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring zip intl gd bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

# Deliverable uploads are up to 20 MB (config/academy.php).
RUN printf 'upload_max_filesize=25M\npost_max_size=30M\n' > /usr/local/etc/php/conf.d/uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
