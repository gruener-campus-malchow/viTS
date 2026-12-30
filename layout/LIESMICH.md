# Layoutskizzen für Turnierleitung und Wettkampfbüro
`index.html` im Browser öffnen. Unten zwischen drei Ideen umschalten: Menüband, Zahnkranz, Konsole (an LCARS orientiert). Rechts unten lässt sich Hoch- oder Querformat zeigen, auf dem Handy das Menü oben wischen.

- Diskussionsgrundlage, noch keine Entscheidung. Alle Namen und Zahlen sind erfunden, die Knöpfe auf den Unterseiten tun noch nichts.
- `vits-logo.js` ist eine Kopie aus `logo/` und muss neben `index.html` liegen.
- Symbole: Lucide 0.544.0, Lizenz in `LIZENZ-lucide.txt`; Podest und Pfeife selbst gezeichnet. Die Schrift kommt von Google Fonts, ohne Internet erscheint eine Ersatzschrift.
- Neu zusammensetzen: in `quelle/` `npm pack lucide-static@0.544.0` nach `quelle/dl/` entpacken, dann `node build.cjs`.
