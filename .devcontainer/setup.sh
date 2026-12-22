#!/bin/bash
# Runs once, when the codespace is created: points Apache at this folder and writes config.php.
set -e
cd "$(dirname "$0")/.."

sudo rm -rf /var/www/html
sudo ln -s "$PWD" /var/www/html

if [ ! -f config.php ]; then
    sed -e 's/"db_host" => "localhost"/"db_host" => "127.0.0.1"/' \
        -e 's/"db_user" => "root"/"db_user" => "studentapp"/' \
        -e 's/"db_password" => ""/"db_password" => "studentapp"/' \
        config.example.php > config.php
fi

# An earlier version of this setup used "db" as the database address.
sed -i 's/"db_host" => "db"/"db_host" => "127.0.0.1"/' config.php
