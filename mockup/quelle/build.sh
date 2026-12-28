#!/bin/sh
# Setzt mockup/index.html aus den fünf Quelldateien zusammen
cd "$(dirname "$0")" || exit 1
{ cat head.html views.js app.js urkunde.js ende.js; printf '</script>\n</body></html>\n'; } > ../index.html
