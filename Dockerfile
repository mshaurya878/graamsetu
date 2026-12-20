FROM php:8.2-apache

# Install required PHP extensions for GraamSetu
RUN apt-get update && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libonig-dev \
        unzip \
    && docker-php-ext-install pdo_mysql mbstring curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Isolate Apache DocumentRoot strictly to public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY . /var/www/html

# Use domain-root RewriteBase / inside public/.htaccess
RUN sed -ri -e 's!RewriteBase /graamsetu/public/!RewriteBase /!g' /var/www/html/public/.htaccess \
    && mkdir -p /var/www/html/storage/logs /var/www/html/storage/sessions /var/www/html/storage/uploads /etc/graamsetu \
    && chown -R www-data:www-data /var/www/html/storage /etc/graamsetu \
    && chmod -R 750 /var/www/html/storage \
    && chmod +x /var/www/html/docker-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
