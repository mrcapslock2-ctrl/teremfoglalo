#!/usr/bin/env bash
# Teremfoglaló telepítése a meglévő Docker + Caddy szerverre.
# Futtatás root-ként a klónozott tárolóból:  bash deploy/docker/setup.sh
set -euo pipefail
DOMAIN="teremfoglalo.mpszotar.hu"
SRC="$(cd "$(dirname "$0")/../.." && pwd)"
DEST="/opt/teremfoglalo"
CADDYFILE="/opt/azbeszt-hirek/Caddyfile"
CADDY="azbeszt-caddy-1"

mkdir -p "$DEST/www"
cp "$SRC/deploy/docker/Dockerfile" "$SRC/deploy/docker/docker-compose.yml" "$DEST/"
tar -C "$SRC" --exclude=.git --exclude=deploy -cf - . | tar -C "$DEST/www" -xf -
mkdir -p "$DEST/www/data/pdf" "$DEST/www/backups"
if [ ! -f "$DEST/www/config.php" ]; then
  printf "<?php\n// Teremfoglaló beállítások – a frissítések ezt a fájlt nem írják felül.\nreturn ['db' => ['driver' => 'sqlite'], 'base_url' => 'https://%s'];\n" "$DOMAIN" > "$DEST/www/config.php"
fi
chown -R 33:33 "$DEST/www"

cd "$DEST" && docker compose up -d --build

if ! grep -q "$DOMAIN" "$CADDYFILE"; then
  cp "$CADDYFILE" "$CADDYFILE.bak-$(date +%Y%m%d%H%M%S)"
  printf "\n%s {\n\tencode zstd gzip\n\treverse_proxy teremfoglalo-web-1:80\n}\n" "$DOMAIN" >> "$CADDYFILE"
fi
docker exec "$CADDY" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile

echo
echo "KÉSZ: https://$DOMAIN  (ha a DNS még nem mutat ide, a HTTPS tanúsítvány a DNS beállítása után magától elkészül)"
