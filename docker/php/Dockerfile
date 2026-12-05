# PHP 7.4（すでにサポートが終わった版。わざと古い環境を再現している）
FROM php:7.4-fpm

# 土台の Debian 11（bullseye）はサポートが終わり、配布元から部品が消えている。
# 保管庫（archive.debian.org）に向け直す（EOL の環境でよく起きる詰まり）
RUN sed -i -e 's|deb.debian.org/debian-security|archive.debian.org/debian-security|' \
           -e 's|deb.debian.org/debian|archive.debian.org/debian|' /etc/apt/sources.list \
    && sed -i '/bullseye-updates/d' /etc/apt/sources.list

# Laravel 6 に要る拡張と、composer が使う git・unzip
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini

# root で動かさない（乗っ取られたときの被害を小さくする）
RUN useradd -m -u 1000 app
USER app

WORKDIR /var/www/html
