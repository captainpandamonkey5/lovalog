FROM php:8.2-apache

# Install mysqli extension for MySQL
RUN docker-php-ext-install mysqli pdo pdo_mysql
COPY php.ini /usr/local/etc/php/conf.d/app.ini

# Only the application files are sent to the image. `.dockerignore` excludes
# repository metadata, local environment files, backups, and development docs.
COPY . /var/www/html/

# Enable Apache mod_rewrite (needed for .htaccess)
RUN a2enmod rewrite

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
  CMD php -r '$response = @file_get_contents("http://127.0.0.1/"); exit($response === false ? 1 : 0);'
