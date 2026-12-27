FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql mysqli && a2enmod rewrite
COPY . /var/www/html/
CMD ["sh", "-c", "a2dismod -f mpm_event mpm_worker; a2enmod mpm_prefork; sed -i \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-enabled/000-default.conf; chown -R www-data:www-data /var/www/html/uploads; exec apache2-foreground"]
