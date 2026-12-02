FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    APP_ENV=prod \
    APP_DEBUG=0 \
    APP_SECRET=demo-only-mediatheque-secret

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev \
    && docker-php-ext-install intl zip pdo_mysql opcache \
    && sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && printf '<Directory %s>\n    AllowOverride All\n    Require all granted\n    FallbackResource /index.php\n</Directory>\n' "$APACHE_DOCUMENT_ROOT" > /etc/apache2/conf-available/document-root.conf \
    && a2enconf document-root \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod +x docker/entrypoint.sh \
    && composer install --no-interaction --prefer-dist --optimize-autoloader \
    && php bin/console importmap:install --no-interaction \
    && php bin/console asset-map:compile \
    && mkdir -p var \
    && chown -R www-data:www-data var

EXPOSE 80

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
