#!/usr/bin/env bash
# Frakció oldal – EGYSZERI telepítés a meglévő Docker + Caddy szerverre.
# A többi oldalhoz (Teremfoglaló, Azbeszthírek, Közleménytár, Kereső) nem nyúl:
# külön konténerben fut, és a Caddyfile végére csak egy új blokkot ír.
# Futtatás root-ként a kicsomagolt mappából:  bash frakcio/deploy/docker/setup.sh
# Később minden frissítés a weboldalon megy: Beállítások › Oldal frissítése.
set -euo pipefail
DOMAIN="${1:-frakcio.mpszotar.hu}"
SRC="$(cd "$(dirname "$0")/../.." && pwd)"
DEST="/opt/frakcio"
CADDYFILE="/opt/azbeszt-hirek/Caddyfile"
CADDY="azbeszt-caddy-1"

if [ -f "$DEST/www/index.php" ]; then
  echo "A Frakció oldal már telepítve van ($DEST). Frissíteni a weboldalon tudod: Beállítások › Oldal frissítése."
  exit 0
fi

mkdir -p "$DEST/www"
cp "$SRC/deploy/docker/Dockerfile" "$SRC/deploy/docker/docker-compose.yml" "$DEST/"
tar -C "$SRC" --exclude=deploy --exclude=.git --exclude=.gitignore --exclude=README.md -cf - . | tar -C "$DEST/www" -xf -
mkdir -p "$DEST/www/data" "$DEST/www/backups"
printf "<?php\n// Frakció beállítások – a frissítések ezt a fájlt nem írják felül.\nreturn ['db' => ['driver' => 'sqlite'], 'base_url' => 'https://%s'];\n" "$DOMAIN" > "$DEST/www/config.php"
chown -R 33:33 "$DEST/www"

cd "$DEST" && docker compose up -d --build

if ! grep -q "^$DOMAIN" "$CADDYFILE"; then
  cp "$CADDYFILE" "$CADDYFILE.bak-$(date +%Y%m%d%H%M%S)"
  printf "\n%s {\n\tencode zstd gzip\n\treverse_proxy frakcio-web-1:80\n}\n" "$DOMAIN" >> "$CADDYFILE"
fi
docker exec "$CADDY" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile

echo
echo "KÉSZ: https://$DOMAIN – nyisd meg, és hozd létre az első Főadmin fiókot."
echo "(Ha a DNS még nem mutat a szerverre, a HTTPS tanúsítvány a DNS beállítása után magától elkészül.)"
