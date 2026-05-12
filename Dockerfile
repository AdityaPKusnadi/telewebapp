FROM php:8.2-apache

# SQLite + MySQL + opcache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
 && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
 && docker-php-ext-enable opcache \
 && rm -rf /var/lib/apt/lists/*

# Apache: enable rewrite, set DocumentRoot
RUN a2enmod rewrite headers \
 && sed -ri 's!/var/www/html!/var/www/html!g' /etc/apache2/sites-available/000-default.conf

# PHP prod ini
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "expose_php=Off" >> "$PHP_INI_DIR/php.ini"

# App files
COPY . /var/www/html/

# Persistent DB dir (mounted via volume)
RUN mkdir -p /var/lib/telewebapp \
 && chown -R www-data:www-data /var/www/html /var/lib/telewebapp

# Block direct access to sensitive files via .htaccess
RUN printf "RewriteEngine On\n\
<FilesMatch \"^(config|db)\\.php$\">\n  Require all denied\n</FilesMatch>\n\
RewriteRule ^\\.deploy/ - [F,L]\n" > /var/www/html/.htaccess

EXPOSE 80
