FROM php:8.3-apache

ARG DEBIAN_FRONTEND=noninteractive

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates gnupg \
        git unzip \
        libicu-dev libzip-dev zlib1g-dev libsqlite3-dev \
    ; \
    docker-php-ext-configure intl; \
    docker-php-ext-install -j"$(nproc)" intl pdo_mysql pdo_sqlite opcache zip; \
    a2enmod rewrite headers; \
    rm -rf /var/lib/apt/lists/*
    
# Composer do image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache vhost
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
EXPOSE 80
CMD ["apache2-foreground"]