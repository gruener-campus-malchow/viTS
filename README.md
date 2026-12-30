<picture>
  <source media="(prefers-color-scheme: dark)" srcset="logo/svg/logo-dunkel.svg">
  <img src="logo/svg/logo-hell.svg" alt="Logo von viTS: eine Ringermatte als Zahnrad in einem Getriebe" width="420">
</picture>

# viTS – Turniersystem für Ringen

Ein Werkzeug, mit dem Wettkämpfe im Ringen vorbereitet, durchgeführt und nachbereitet werden.

**Was heißt viTS?** Die Abkürzung steht für „vibedTurniermanagementSystem“, auf Englisch „vibedTournamentSystem“. Das „vibed“ ist ein Hinweis auf Vibe-Coding: Dieses Projekt wird offen mit KI entwickelt, und dazu stehen wir.

Das Projekt ist in der Entwurfsphase. Hier liegen ein klickbares Mockup der Formulare und Anzeigen und ein erster Prototyp zum gemeinsamen Testen, noch kein fertiges Programm.

## Mockup ansehen

Am einfachsten direkt im Browser: https://gruener-campus-malchow.github.io/viTS/

Ohne Internet geht es so:

1. Auf GitHub **Code → Download ZIP** wählen und entpacken, oder das Repository klonen.
2. `mockup/index.html` im Browser öffnen. Eine Installation ist nicht nötig.

Gut zu wissen:

- Alle Personen, Vereine und Turniere im Mockup sind erfunden.
- Eingaben werden nicht gespeichert oder verschickt. Nach dem Neuladen steht alles wieder am Anfang.
- Oben links wechselt man Design und Rolle, meldet sich ab und stellt die Sprache um (Deutsch oder Englisch).
- Urkunden lassen sich im Editor gestalten und als PDF herunterladen. Dafür muss der Ordner `mockup/lib/` neben der Seite liegen.
- Die Klänge sind Platzhalter.
- Die Schrift lädt der Browser von Google Fonts. Ohne Internet erscheint eine Ersatzschrift.
- Regelwerte sind nach bestem Wissen übernommen. Verbindlich sind nur die Regelwerke der Verbände.

## Drei Designs

Das Mockup gibt es in drei Designs, umschaltbar oben links:

- [Modern](https://gruener-campus-malchow.github.io/viTS/mockup/?design=modern): Standard, angelehnt an LCARS, die Computeroberflächen aus Star Trek
- [Barrierearm](https://gruener-campus-malchow.github.io/viTS/mockup/?design=barrierearm): große Schrift, starke Kontraste und weitere Hilfen
- [Traditionell](https://gruener-campus-malchow.github.io/viTS/mockup/?design=traditionell): gleicher Aufbau ohne Verzierungen

Entwickelt wird zunächst mit „Modern“.

## Prototyp

Im Ordner `prototyp/` liegt eine erste lauffähige Fassung: ein kleines Turnier von der Auslosung bis zur Platzierung, bedient von mehreren Personen an eigenen Geräten. Nötig sind PHP ab 8.1 mit SQLite. Auf GitHub Pages läuft er nicht, weil es dort kein PHP gibt.

Einrichten, Durchspielen und was noch fehlt: [prototyp/LIESMICH.md](prototyp/LIESMICH.md). Bitte nur mit erfundenen Teilnehmenden testen.

## Dokumente

- [Architektur](https://gruener-campus-malchow.github.io/viTS/dokumente/architektur.html): Entwurf für Aufbau, Datenhaltung und Abläufe
- [Regelrahmen](https://gruener-campus-malchow.github.io/viTS/dokumente/regelrahmen.html): Regeln mit Fundstellen, an die sich das System halten soll. Eine Arbeitsauswertung, keine offizielle Auslegung

Beide sind auch aus dem Mockup verlinkt und liegen im Ordner `dokumente/`.

## Aufbau

| Pfad | Inhalt |
| --- | --- |
| `index.html` | Leitet zum Mockup weiter, etwa bei GitHub Pages |
| `dokumente/` | Architektur und Regelrahmen als Webseiten |
| `layout/` | Leitet zum Mockup weiter, damit ältere Links auf die frühere Layoutskizze funktionieren |
| `logo/` | Logo als SVG in `svg/`, bewegt als `vits-logo.js`, Bild und Film für Social Media in `social/`. Näheres in `LIESMICH.md` |
| `mockup/index.html` | Das Mockup, zusammengesetzt aus den Quelldateien |
| `mockup/klaenge.mp3` | Rundenklänge (Platzhalter) |
| `mockup/lib/` | Fremde Bibliotheken und Schriften für den PDF-Export, Lizenzen in `LIZENZEN.txt`, dazu eigene Kopien des Logos |
| `mockup/quelle/` | Quelldateien und `build.sh` zum Zusammensetzen |
| `prototyp/` | Lauffähiger Prototyp in PHP und SQLite, Anleitung in `LIESMICH.md` |
