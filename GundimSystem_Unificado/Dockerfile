FROM php:8.3-apache

ENV TZ=America/Sao_Paulo

# Dependência necessária para compilar a extensão mbstring.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install mysqli pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

RUN echo "date.timezone=America/Sao_Paulo" > /usr/local/etc/php/conf.d/tz.ini \
    && a2enmod rewrite headers

WORKDIR /var/www/html
