FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libsqlite3-dev \
 && docker-php-ext-install zip pdo_sqlite pdo_mysql \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*
RUN { echo 'upload_max_filesize = 32M'; echo 'post_max_size = 34M'; echo 'date.timezone = Europe/Budapest'; echo 'expose_php = Off'; } > /usr/local/etc/php/conf.d/teremfoglalo.ini \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'RemoteIPHeader X-Forwarded-For' > /etc/apache2/conf-enabled/remoteip.conf && a2enmod remoteip \
 && echo 'SetEnvIf X-Forwarded-Proto https HTTPS=on' > /etc/apache2/conf-enabled/proxy-https.conf
