FROM php:8.3-apache

# Instala as bibliotecas de desenvolvimento exigidas pelas extensões do PHP:
# - libsqlite3-dev: PDO SQLite
# - libonig-dev: mbstring
# Depois compila as extensões e limpa o cache do apt para reduzir a imagem.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev libonig-dev \
    && docker-php-ext-install pdo_sqlite mbstring \
    && apt-get purge -y --auto-remove libsqlite3-dev libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && mkdir -p /var/lib/crud-pessoas \
    && chown -R www-data:www-data /var/lib/crud-pessoas

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN chmod +x /usr/local/bin/app-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

# O entrypoint inicializa o banco e depois entrega o processo ao Apache.
ENTRYPOINT ["/usr/local/bin/app-entrypoint.sh"]
CMD ["apache2-foreground"]
