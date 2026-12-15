FROM php:8.2-apache

# Install PHP extensions & MySQL client for automatic first-boot schema seeding
RUN apt-get update && apt-get install -y --no-install-recommends \
    default-mysql-client \
    libonig-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql mysqli mbstring curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache to serve landingpage.php as default index
RUN printf '<IfModule mod_dir.c>\n    DirectoryIndex landingpage.php index.php index.html\n</IfModule>\n' > /etc/apache2/mods-enabled/dir.conf \
    && printf 'ServerName localhost\n' >> /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/
RUN rm -rf /var/www/html/railway-service /var/www/html/.vscode /var/www/html/Dockerfile /var/www/html/docker-entrypoint.sh

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
