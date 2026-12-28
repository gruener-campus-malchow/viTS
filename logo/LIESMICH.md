# viTS-Logo
Selbst gezeichnet und gerechnet, keine fremden Vorlagen, keine Schriftdatei, läuft ohne Internet.

## Bewegt: `vits-logo.js`
```html
<script src="vits-logo.js"></script>
<vits-logo art="logo" grund="hell"></vits-logo>
<vits-logo art="laden" wert="0.4"></vits-logo>
<vits-logo art="pause"></vits-logo>
```
- `art`: `logo` (mit Schriftzug), `zeichen` (ohne), `symbol` (kleine Größen), `laden`, `pause` (16:9). `grund`: `hell` oder `dunkel` je nach Untergrund. `still` hält das Bild an.
- Ladebalken: Fortschritt mit `el.wert = 0.4` setzen (0 bis 1). Bei unbekannter Dauer `symbol` oder `zeichen` nehmen.
- Pausenbild: Text legt die Anwendung darüber. Frei sind bei 1920 × 1080 x 1060–1860, y 50–320.
- Ist am Gerät „Bewegung reduzieren" eingestellt, steht das Getriebe still; der Ladebalken folgt weiter dem Fortschritt.
- In einem `<img>` läuft kein Skript, dort die stehenden Bilder verwenden.

## Stehend: `svg/`
Neu erzeugen mit `node export.cjs`.

## Social Media: `social/`
`vits-logo.gif` und `vits-logo.mp4`, quadratisch, 1080 × 1080, nahtlose Schleife. Neu erzeugen mit `node film.mjs` (braucht Playwright, Chrome und ffmpeg).

## Maße und Farben
64 Einheiten = 1 m. Matte 12 m, Kampffläche 7 m, orange Zone 1 m, Schutzrand (Zahnkranz) 1,5 m und Mittelkreis 1 m. Aufteilung und Farben nach der Mattenzulassung von United World Wrestling (Pantone 2757, 158, 654), für den Bildschirm etwas aufgehellt: https://cdn.uww.org/2022-12/reglt_homolog_tapis_a_2022_2024.pdf . Das `symbol` ist für kleine Größen vereinfacht: weniger Zähne, breitere Ringe.
