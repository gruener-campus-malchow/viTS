# Layoutskizze für Turnierleitung und Wettkampfbüro
`index.html` im Browser öffnen. Oben links wechselt man das Design (Modern, Barrierearm, Traditionell) und die Rolle und meldet sich ab. Oben rechts liegt das Menü, am Handy zum Wischen. Links darunter stehen die Abschnitte der Seite, ein Klick springt dorthin. Direkt aufrufbar: `#modern`, `#barrierearm`, `#traditionell`.

- Skizze: Alle Namen und Zahlen sind erfunden, die Knöpfe in den Abschnitten tun noch nichts, zum Anmelden genügt ein Klick.
- `vits-logo.js` ist eine Kopie aus `logo/` und muss neben `index.html` liegen.
- Symbole: Lucide 0.544.0, Lizenz in `LIZENZ-lucide.txt`; Podest und Pfeife selbst gezeichnet. Die Schriften kommen von Google Fonts, ohne Internet erscheint eine Ersatzschrift.
- Neu zusammensetzen: `npm pack lucide-static@0.544.0` nach `quelle/dl/` entpacken, dann `node build.cjs` in `quelle/`.
