#!/bin/sh
set -e
cd /app
php docker/render-opensearch.php
exec php -d display_errors=0 -d expose_php=0 -S 0.0.0.0:8080 -t public
