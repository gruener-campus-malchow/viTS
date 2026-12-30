#!/bin/sh
# Setzt mockup/index.html aus den elf Quelldateien zusammen
cd "$(dirname "$0")" || exit 1
{ cat head.html views.js app.js urkunde.js plan.js aufruf.js betrieb.js server.js symbole.js rahmen.js ende.js; printf '</script>\n</body></html>\n'; } > ../index.html
