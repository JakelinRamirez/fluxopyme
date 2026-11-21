FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev ca-certificates \
    && docker-php-ext-install pdo_mysql zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Permitir .htaccess y suprimir ServerName warning
RUN printf "ServerName localhost\n<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n" \
        > /etc/apache2/conf-available/fluxopyme.conf \
    && a2enconf fluxopyme

COPY app_fluxopyme/ /var/www/html/
RUN rm -f /var/www/html/config/config.local.php \
    && chown -R www-data:www-data /var/www/html

# Render inyecta la variable PORT (por defecto 10000)
EXPOSE 10000
CMD ["sh", "-c", "PORT=${PORT:-10000}; sed -i \"s/80/$PORT/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
