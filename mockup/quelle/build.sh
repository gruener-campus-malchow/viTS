#!/bin/sh
# Setzt mockup/index.html aus den dreizehn Quelldateien zusammen
cd "$(dirname "$0")" || exit 1
{ cat head.html views.js app.js urkunde.js plan.js aufruf.js betrieb.js qr.js feedback.js server.js symbole.js rahmen.js ende.js; printf '</script>\n</body></html>\n'; } > ../index.html
