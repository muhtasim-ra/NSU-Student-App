# PHP with Apache, which listens on port 8080 in this image.
FROM mcr.microsoft.com/devcontainers/php:8.3-apache-bookworm

RUN docker-php-ext-install mysqli

# Leaves room for a quiz made from many photos, and turns off a debugger that this app does not use.
RUN printf "upload_max_filesize = 8M\npost_max_size = 100M\nxdebug.mode = off\n" > /usr/local/etc/php/conf.d/zz-app.ini
