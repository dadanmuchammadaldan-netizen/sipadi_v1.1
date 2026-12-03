FROM php:8.3-fpm

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www

COPY ./docker/php-upload-limits.ini /usr/local/etc/php/conf.d/zz-upload-limits.ini

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libicu-dev \
    zip \
    unzip \
    git \
    curl \
    libzip-dev \
    libreoffice-core \
    libreoffice-writer \
    libreoffice-calc \
    libreoffice-impress \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql zip pcntl intl

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY composer.json composer.lock ./

RUN composer install --optimize-autoloader --no-interaction --no-scripts

COPY . .

RUN mkdir -p /var/www/bootstrap/cache /var/www/storage && \
    composer dump-autoload --optimize && \
    chown -R www-data:www-data /var/www && \
    chmod -R 755 /var/www/storage && \
    chmod -R 755 /var/www/bootstrap/cache || true

EXPOSE 9000

RUN chmod +x /var/www/docker/boot-php.sh /var/www/docker/boot-reverb.sh

CMD ["sh", "/var/www/docker/boot-php.sh"]
