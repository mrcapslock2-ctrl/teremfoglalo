# Frakció oldal (frakcio.mpszotar.hu)

A frakció belső alkalmazásai egy helyen: közös belépés, kezdőlap kártyákkal, fülsor, push értesítések, jogosultságok.
Különálló oldal – a Teremfoglalóhoz és a többi oldalhoz nem nyúl.

## Egyszeri telepítés (root-ként a szerveren)

    git clone -b frakcio --depth 1 https://github.com/mrcapslock2-ctrl/teremfoglalo.git /root/frakcio-src && bash /root/frakcio-src/deploy/docker/setup.sh

Utána: https://frakcio.mpszotar.hu → első Főadmin fiók létrehozása.

## Frissítés

A weboldalon: Beállítások › Oldal frissítése (zip feltöltése). Szerverre belépni nem kell.
