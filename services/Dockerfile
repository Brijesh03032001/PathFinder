# One image recipe for every PHP service. Build with: --build-arg SERVICE=pathfinder|tutor|gateway
FROM composer:2 AS vendor
ARG SERVICE
WORKDIR /app
COPY ${SERVICE}/composer.json ${SERVICE}/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY ${SERVICE}/ ./
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

FROM php:8.6-apache
RUN docker-php-ext-install pdo_mysql opcache \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
COPY docker/apache-app.conf /etc/apache2/conf-enabled/app.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN rm -rf /var/www/html/tests /var/www/html/phpunit.xml /var/www/html/phpstan.neon
EXPOSE 80
HEALTHCHECK --interval=15s --timeout=3s --start-period=10s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health") ? 0 : 1);'
