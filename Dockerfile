# Production image: PHP 8.3 + Apache, document root = public/.
#   docker build -t growmarr .
#   docker compose up -d
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts

FROM php:8.3-apache

RUN a2enmod rewrite headers expires deflate \
    && sed -ri 's!/var/www/html!/var/www/growmarr/public!g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && echo 'ServerTokens Prod\nServerSignature Off' > /etc/apache2/conf-enabled/zz-security.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY deploy/php-production.ini /usr/local/etc/php/conf.d/zz-growmarr.ini

WORKDIR /var/www/growmarr
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

RUN mkdir -p storage/logs storage/backups public/uploads/portfolio \
    && chown -R www-data:www-data storage public/uploads \
    && rm -f .env

ENV APP_ENV=production
VOLUME ["/var/www/growmarr/storage", "/var/www/growmarr/public/uploads/portfolio"]
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --retries=3 CMD curl -fsS http://localhost/health.php || exit 1
