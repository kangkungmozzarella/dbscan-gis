#!/bin/bash
# Jalankan MariaDB + PHP server lokal untuk project dbscan-gis

brew services start mariadb

cd "$(dirname "$0")/.."
echo "Server jalan di: http://localhost:8000/dbscan-gis/index.php"
php -S localhost:8000
