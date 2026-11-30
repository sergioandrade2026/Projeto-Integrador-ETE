FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
COPY deploy/apache.conf /etc/apache2/conf-enabled/projeto.conf
COPY deploy/production.ini /usr/local/etc/php/conf.d/production.ini
COPY *.php *.css /var/www/html/
RUN mkdir -p /var/lib/php/sessions && chown www-data:www-data /var/lib/php/sessions
