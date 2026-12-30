#!/usr/bin/env bash
# A Teremfoglaló átköltöztetése: teremfoglalo.mpszotar.hu  →  https://ffrakcio.hu/teremfoglalo
# Ugyanaz a konténer és ugyanazok az adatok, csak új cím. A régi cím megszűnik.
# Futtatás root-ként:  bash move-teremfoglalo.sh
set -euo pipefail
CADDYFILE="/opt/azbeszt-hirek/Caddyfile"
CADDY="azbeszt-caddy-1"
OLD="teremfoglalo.mpszotar.hu"
NEW_HOST="ffrakcio.hu"
NEW_URL="https://ffrakcio.hu/teremfoglalo"
TF_CONFIG="/opt/teremfoglalo/www/config.php"

STAMP="$(date +%Y%m%d%H%M%S)"
cp "$CADDYFILE" "$CADDYFILE.bak-$STAMP"
[ -f "$TF_CONFIG" ] && cp "$TF_CONFIG" "$TF_CONFIG.bak-$STAMP"
echo "1/5 Mentés kész ($STAMP)"

# 2. Régi blokk ki a Caddyfile-ból (a sor elején álló "teremfoglalo.mpszotar.hu {" és a hozzá tartozó "}" között)
awk -v old="$OLD" '
  skip==0 && $0 ~ "^"old"[ ,{]" { skip=1; next }
  skip==1 { if ($0 ~ /^}/) { skip=0 } ; next }
  { print }
' "$CADDYFILE" > "$CADDYFILE.new"

# 3. Új blokk: ffrakcio.hu/teremfoglalo → teremfoglalo-web-1, a főoldalon "Fejlesztés alatt"
if ! grep -q "^$NEW_HOST " "$CADDYFILE.new"; then
cat >> "$CADDYFILE.new" <<'EOF'

www.ffrakcio.hu {
	redir https://ffrakcio.hu{uri} permanent
}

ffrakcio.hu {
	encode zstd gzip
	redir /teremfoglalo /teremfoglalo/ permanent
	handle_path /teremfoglalo/* {
		reverse_proxy teremfoglalo-web-1:80
	}
	handle {
		header Content-Type "text/html; charset=utf-8"
		header X-Robots-Tag "noindex, nofollow"
		respond `<!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Fejlesztés alatt</title><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#070E1C;color:#E9EDF5;font-family:system-ui,sans-serif;text-align:center}h1{font-size:28px;margin:0 0 8px}p{color:#AEB7C9}</style></head><body><div><h1>Fejlesztés alatt</h1><p>Az oldal hamarosan elérhető.</p></div></body></html>` 200
	}
}
EOF
fi
# a Caddyfile egyetlen fájlként van a konténerbe kötve: ugyanabba a fájlba írunk (mv után a konténer a régit látná)
cat "$CADDYFILE.new" > "$CADDYFILE" && rm -f "$CADDYFILE.new"
echo "2/5 Caddyfile frissítve"

# 4. Teremfoglaló: új alapcím (e-mailek, push és Google-linkek ehhez igazodnak)
if [ -f "$TF_CONFIG" ]; then
  sed -i "s#https://$OLD#$NEW_URL#g" "$TF_CONFIG"
  grep -q "$NEW_URL" "$TF_CONFIG" && echo "3/5 Teremfoglaló alapcím: $NEW_URL" || echo "3/5 FIGYELEM: a config.php-ban nem találtam a régi címet"
fi
# ütemezett futtatás (crontab), ha a régi címet használta
if crontab -l >/dev/null 2>&1 && crontab -l | grep -q "$OLD"; then
  crontab -l | sed "s#https://$OLD#$NEW_URL#g" | crontab -
  echo "    crontab: cím átírva"
fi

# 5. Frakció oldal: a Teremfoglaló kártyája az új címre mutasson, új lapon nyíljon
docker exec frakcio-web-1 php -r '
  $p = new PDO("sqlite:/var/www/html/data/frakcio.sqlite");
  $st = $p->prepare("UPDATE apps SET url = ?, open_mode = ? WHERE akey = ?");
  $st->execute(["https://ffrakcio.hu/teremfoglalo/", "tab", "termek"]);
  echo "4/5 Frakció kártya frissítve (" . $st->rowCount() . ")\n";
' || echo "4/5 Frakció oldal nem frissült (nem fut?)"

docker exec "$CADDY" caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile >/dev/null 2>&1 || {
  echo "HIBA: az új Caddyfile hibás – visszaállítom a mentést."; cp "$CADDYFILE.bak-$STAMP" "$CADDYFILE"; exit 1; }
docker exec "$CADDY" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile
echo "5/5 Webszerver újratöltve"
echo
echo "KÉSZ: $NEW_URL  (a HTTPS tanúsítvány a DNS átállása után magától elkészül)"
