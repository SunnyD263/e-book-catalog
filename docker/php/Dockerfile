FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    git unzip libicu-dev libzip-dev zlib1g-dev \
 && docker-php-ext-install intl pdo pdo_mysql pdo_sqlite opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# Composer do image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache vhost
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
EXPOSE 80
CMD ["apache2-foreground"]