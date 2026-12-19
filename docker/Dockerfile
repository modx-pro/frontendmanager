ARG PHP_VERSION=7.4
FROM php:${PHP_VERSION}-apache

RUN if grep -rl bullseye /etc/apt 2>/dev/null | grep -q .; then \
      grep -rl bullseye /etc/apt 2>/dev/null | xargs -r sed -i -e 's|deb.debian.org|archive.debian.org|g' -e 's|security.debian.org|archive.debian.org|g'; \
    fi && apt-get -o Acquire::Check-Valid-Until=false update \
    && apt-get install -y --no-install-recommends \
        unzip rsync default-mysql-client \
        libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mysqli gd zip intl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# MODX lives on the modx volume, not in the image docroot.
RUN sed -i 's#/var/www/html#/work/modx#g; s#<Directory /var/www/>#<Directory /work/>#' \
        /etc/apache2/apache2.conf /etc/apache2/sites-available/000-default.conf \
    && sed -i 's#AllowOverride None#AllowOverride All#g' /etc/apache2/apache2.conf \
    && mkdir -p /work/modx

WORKDIR /work
