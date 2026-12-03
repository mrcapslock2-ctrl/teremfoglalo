#!/usr/bin/env bash
# Teremfoglaló – egyszeri szervertelepítés Ubuntu 24.04-re (Apache + PHP + MariaDB + Let's Encrypt)
# Használat (root-ként):  bash install-ubuntu.sh teremfoglalo.mpszotar.hu admin@pelda.hu
set -euo pipefail

DOMAIN="${1:?Add meg a domaint, pl. teremfoglalo.mpszotar.hu}"
EMAIL="${2:?Add meg az e-mail címet a Let's Encrypt tanúsítványhoz}"
APPDIR="/var/www/teremfoglalo"
SRC="$(cd "$(dirname "$0")/.." && pwd)"

echo "== Csomagok telepítése =="
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y apache2 mariadb-server libapache2-mod-php php php-mysql php-sqlite3 php-zip php-curl php-mbstring php-xml php-gd php-intl certbot python3-certbot-apache unzip

echo "== Programfájlok =="
if [ "$SRC" != "$APPDIR" ]; then
  mkdir -p "$APPDIR"
  tar -C "$SRC" --exclude=.git --exclude=deploy -cf - . | tar -C "$APPDIR" -xf -
fi
mkdir -p "$APPDIR/data/pdf" "$APPDIR/backups"
chown -R www-data:www-data "$APPDIR"
find "$APPDIR" -type d -exec chmod 775 {} \;
find "$APPDIR" -type f -exec chmod 664 {} \;

echo "== Adatbázis =="
DBPASS="$(openssl rand -hex 16)"
mysql -e "CREATE DATABASE IF NOT EXISTS teremfoglalo CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'teremfoglalo'@'localhost' IDENTIFIED BY '$DBPASS';"
mysql -e "ALTER USER 'teremfoglalo'@'localhost' IDENTIFIED BY '$DBPASS';"
mysql -e "GRANT ALL PRIVILEGES ON teremfoglalo.* TO 'teremfoglalo'@'localhost'; FLUSH PRIVILEGES;"
if [ ! -f "$APPDIR/config.php" ]; then
cat > "$APPDIR/config.php" <<PHP
<?php
// Teremfoglaló beállítások – a frissítések ezt a fájlt nem írják felül.
return [
  'db' => ['driver' => 'mysql', 'host' => 'localhost', 'port' => 3306, 'name' => 'teremfoglalo', 'user' => 'teremfoglalo', 'pass' => '$DBPASS'],
  'base_url' => 'https://$DOMAIN',
];
PHP
chown www-data:www-data "$APPDIR/config.php"; chmod 640 "$APPDIR/config.php"
fi

echo "== PHP beállítások =="
PHPINI_DIR="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
cat > "/etc/php/$PHPINI_DIR/apache2/conf.d/99-teremfoglalo.ini" <<INI
upload_max_filesize = 32M
post_max_size = 34M
date.timezone = Europe/Budapest
expose_php = Off
INI

echo "== Apache =="
cat > /etc/apache2/sites-available/teremfoglalo.conf <<CONF
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot $APPDIR
    <Directory $APPDIR>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/teremfoglalo-error.log
    CustomLog \${APACHE_LOG_DIR}/teremfoglalo-access.log combined
</VirtualHost>
CONF
a2enmod rewrite headers >/dev/null
a2ensite teremfoglalo >/dev/null
systemctl reload apache2

if command -v ufw >/dev/null && ufw status | grep -q active; then ufw allow 'Apache Full' || true; fi

echo "== HTTPS (Let's Encrypt) =="
if certbot --apache -d "$DOMAIN" -m "$EMAIL" --agree-tos --non-interactive --redirect; then
  echo "HTTPS kész."
else
  echo "!! A tanúsítvány most nem jött létre (a DNS még nem mutat ide?). Később futtasd: certbot --apache -d $DOMAIN"
fi

echo
echo "KÉSZ. Nyisd meg: https://$DOMAIN  – a telepítő a főadmin fiókot kéri."
