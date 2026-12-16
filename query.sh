#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html/api
exec php -S 0.0.0.0:8000 -t public public/index.php