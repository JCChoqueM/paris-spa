FROM php:8.3-apache

ENV DEBIAN_FRONTEND=noninteractive

# Install system dependencies and PHP extensions required by Laravel 11 & TPV SPA
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        libzip-dev \
        libonig-dev \
        libicu-dev \
        unzip \
        curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# PHP runtime config (adequate limits for logos & backup restore ZIPs)
RUN { \
        echo "upload_max_filesize = 32M"; \
        echo "post_max_size = 36M"; \
        echo "memory_limit = 256M"; \
        echo "max_execution_time = 120"; \
        echo "date.timezone = America/La_Paz"; \
    } > /usr/local/etc/php/conf.d/tpv-spa.ini

# Apache VirtualHost pointing to Laravel's /public directory
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Composer (copied from official image)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
