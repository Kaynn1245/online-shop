FROM php:8.3-apache

# Install mysqli, pdo_mysql, and curl (needed for MySQL + ABA PayWay API)
RUN apt-get update && apt-get install -y libcurl4-openssl-dev \
    && docker-php-ext-install mysqli pdo pdo_mysql curl \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Copy project files into Apache web root
COPY . /var/www/html/

# Match Render's dynamic $PORT (defaults to 10000 on Render)
CMD ["sh", "-c", "sed -i \"s/80/\${PORT:-10000}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]