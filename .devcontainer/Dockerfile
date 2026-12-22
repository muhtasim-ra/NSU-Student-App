# PHP with Apache, which listens on port 8080 in this image.
FROM mcr.microsoft.com/devcontainers/php:8.3-apache-bookworm

RUN docker-php-ext-install mysqli

# Leaves room for a quiz made from many photos, and turns off a debugger that this app does not use.
RUN printf "upload_max_filesize = 8M\npost_max_size = 100M\nxdebug.mode = off\n" > /usr/local/etc/php/conf.d/zz-app.ini

# This image sends Apache's logs to the screen. Apache then refuses to start when there is no screen, as in Codespaces.
RUN rm -f /var/log/apache2/*.log && echo "ServerName localhost" >> /etc/apache2/apache2.conf
