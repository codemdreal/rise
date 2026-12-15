# RISE (CodeIgniter 4) — Dokploy / Docker image
# PHP 8.2 + Apache, app served from the repository root (index.php lives there).
FROM php:8.2-apache-bookworm

# System libraries needed to build the PHP extensions RISE requires
# (installer checks: mbstring, intl, json, mysqlnd/mysqli, xml, gd;
#  the app also uses curl, zip, imap, bcmath, exif).
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libonig-dev \
        libc-client-dev \
        libkrb5-dev \
        rsync \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure imap --with-kerberos --with-imap-ssl \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        pdo_mysql \
        intl \
        mbstring \
        xml \
        curl \
        gd \
        zip \
        imap \
        bcmath \
        exif \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Apache: rewrite + .htaccess support (app/, system/, writable/, files/ ship
# their own .htaccess deny rules — AllowOverride All makes Apache honour them).
RUN a2enmod rewrite headers expires \
    && printf '%s\n' \
        '<Directory /var/www/html>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/rise.conf \
    && a2enconf rise

# PHP settings sized for uploads / installer work.
RUN printf '%s\n' \
        'upload_max_filesize = 64M' \
        'post_max_size = 64M' \
        'memory_limit = 512M' \
        'max_execution_time = 300' \
        'date.timezone = Asia/Dhaka' \
        > /usr/local/etc/php/conf.d/rise.ini

WORKDIR /var/www/html
# Code ships in /usr/src/rise; the entrypoint syncs it into the persistent
# docroot volume on every start (preserving uploads, config and plugins),
# so redeploys actually update the running code.
COPY . /usr/src/rise
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# The web installer writes to app/Config/Database.php, app/Config/App.php,
# app/Config/Rise.php and index.php, and the app writes to writable/ and
# files/ — so the whole docroot must be writable by Apache.
RUN chown -R www-data:www-data /usr/src/rise \
    && find /usr/src/rise -type d -exec chmod 755 {} + \
    && find /usr/src/rise -type f -exec chmod 644 {} + \
    && chmod -R 775 /usr/src/rise/writable /usr/src/rise/files

EXPOSE 80
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
