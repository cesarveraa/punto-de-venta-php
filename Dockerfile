FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql && rm -rf /var/lib/apt/lists/* \
 && sed -ri 's#/var/www/html#/tienda/publico#' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /tienda/publico>\n  Require all granted\n  FallbackResource /index.php\n</Directory>\nServerTokens Prod\n' > /etc/apache2/conf-enabled/tienda.conf \
 && printf 'display_errors=Off\nlog_errors=On\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/tienda.ini
COPY . /tienda
