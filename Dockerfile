FROM php:8.3-cli-alpine

RUN apk add --no-cache \
        curl \
        git \
        unzip \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-install mbstring opcache \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p /app/logs \
    && chmod +x /app/docker/entrypoint.sh \
    && if [ ! -f /app/.env ]; then cp /app/.env.example /app/.env; fi

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://127.0.0.1:8080/health || exit 1

ENTRYPOINT ["/app/docker/entrypoint.sh"]
