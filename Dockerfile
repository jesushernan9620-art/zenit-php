FROM php:8.3-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libxml2-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring dom exif opcache \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html
COPY deploy/apache-site.conf.template /etc/apache2/zenit-site.conf.template
COPY deploy/docker-entrypoint.sh /usr/local/bin/zenit-entrypoint
COPY deploy/zenit.ini /usr/local/etc/php/conf.d/zz-zenit.ini

RUN mkdir -p /var/data/uploads /usr/local/share/zenit-upload \
    && cp uploads/.htaccess uploads/index.html /var/data/uploads/ \
    && cp uploads/.htaccess uploads/index.html /usr/local/share/zenit-upload/ \
    && chown -R www-data:www-data /var/data \
    && rm -rf /var/www/html/uploads \
    && ln -s /var/data/uploads /var/www/html/uploads \
    && chmod +x /usr/local/bin/zenit-entrypoint

ENV APP_ENV=production \
    PORT=10000 \
    SESSION_DRIVER=database \
    SESSION_IDLE_TIMEOUT=1800 \
    TRUST_PROXY=1 \
    UPLOADS_DIR=/var/data/uploads

EXPOSE 10000
ENTRYPOINT ["zenit-entrypoint"]
CMD ["apache2-foreground"]
