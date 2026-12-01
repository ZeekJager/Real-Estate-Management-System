FROM php:8.3-apache

# PHP extensions the app needs
RUN docker-php-ext-install mysqli pdo_mysql \
    && a2enmod rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/conf-enabled/app.conf

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .

# Render and similar hosts tell the container which port to listen on.
ENV PORT=80
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 80
