#!/bin/sh
# Lokal starten: sh start.sh [Port]. Andere Geräte im selben Netz erreichen den Rechner unter seiner Adresse.
cd "$(dirname "$0")" || exit 1
P=${1:-8080}
IP=$(hostname -I 2>/dev/null | cut -d' ' -f1)
echo "viTS läuft unter http://${IP:-localhost}:$P/   (Strg+C beendet)"
echo "Der Einrichtungscode steht nach dem ersten Öffnen der Seite in daten/einrichtung.txt"
# Mehrere Arbeiter, damit viele Geräte gleichzeitig fragen können
PHP_CLI_SERVER_WORKERS=8 exec php -S "0.0.0.0:$P" -t public
