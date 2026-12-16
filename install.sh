#!/usr/bin/env bash
set -euo pipefail

if [[ ! -f /var/www/html/composer.phar ]]; then
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php -r "if (hash_file('sha384', 'composer-setup.php') === 'c8c37e2f8c0204c6b378c28a7894181507c6fd0d4b2d84eea3afa2c0d53b5da2443a7b202cc6134ae01e73d1a32b93a4') { echo 'Installer verified'.PHP_EOL; } else { echo 'Installer corrupt'.PHP_EOL; unlink('composer-setup.php'); exit(1); }"
php composer-setup.php
php -r "unlink('composer-setup.php');"
apt update
apt install wget git unzip -y
wget https://get.symfony.com/cli/installer -O - | bash
git config --global user.email "test@gmail.com"
git config --global user.name "My TEST"
cd /var/www/html/api
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
fi

exec bash /query.sh