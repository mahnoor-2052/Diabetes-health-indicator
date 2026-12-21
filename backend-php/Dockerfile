FROM composer:2 AS deps
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader
FROM php:8.3-apache
RUN a2enmod rewrite && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf && mkdir /data && chown www-data /data
COPY --from=deps /app /var/www/html
RUN printf '<Directory /var/www/html/public>\nFallbackResource /index.php\nCGIPassAuth On\n</Directory>\n' > /etc/apache2/conf-enabled/api.conf
