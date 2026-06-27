FROM php:8.4-apache

ARG DOCKER_GID=1001

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        default-mysql-client \
    && docker-php-ext-install \
        intl \
        mbstring \
        pdo_mysql \
        zip \
    && a2enmod rewrite \
    && groupadd -for -g "${DOCKER_GID}" dockerhost \
    && usermod -aG "${DOCKER_GID}" www-data \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
