<picture>
  <source media="(prefers-color-scheme: dark)" srcset="logo/svg/logo-dunkel.svg">
  <img src="logo/svg/logo-hell.svg" alt="Logo von viTS: eine Ringermatte als Zahnrad in einem Getriebe" width="420">
</picture>

# viTS – Turniersystem für Ringen

Ein Werkzeug, mit dem Wettkämpfe im Ringen vorbereitet, durchgeführt und nachbereitet werden.

**Was heißt viTS?** Die Abkürzung steht für „vibedTurniermanagementSystem“, auf Englisch „vibedTournamentSystem“. Das „vibed“ ist ein Hinweis auf Vibe-Coding: Dieses Projekt wird offen mit KI entwickelt, und dazu stehen wir.

Das Projekt ist in der Entwurfsphase. Hier liegt bisher ein klickbares Mockup der Formulare und Anzeigen, noch kein fertiges Programm.

## Mockup ansehen

Am einfachsten direkt im Browser: https://gruener-campus-malchow.github.io/viTS/

Ohne Internet geht es so:

1. Auf GitHub **Code → Download ZIP** wählen und entpacken, oder das Repository klonen.
2. `mockup/index.html` im Browser öffnen. Eine Installation ist nicht nötig.

Gut zu wissen:

- Alle Personen, Vereine und Turniere im Mockup sind erfunden.
- Eingaben werden nicht gespeichert oder verschickt. Nach dem Neuladen steht alles wieder am Anfang.
- Die Oberfläche gibt es auf Deutsch und Englisch.
- Urkunden lassen sich im Editor gestalten und als PDF herunterladen. Dafür muss der Ordner `mockup/lib/` neben der Seite liegen.
- Die Klänge sind Platzhalter.
- Die Schrift lädt der Browser von Google Fonts. Ohne Internet erscheint eine Ersatzschrift.
- Regelwerte sind nach bestem Wissen übernommen. Verbindlich sind nur die Regelwerke der Verbände.

## Layoutskizze

Eine klickbare Skizze für die Ansicht der Turnierleitung und des Wettkampfbüros: https://gruener-campus-malchow.github.io/viTS/layout/

Oben links lässt sich zwischen drei Designs umschalten:

- [Modern](https://gruener-campus-malchow.github.io/viTS/layout/#modern): Standard, angelehnt an LCARS, die Computeroberflächen aus Star Trek
- [Barrierearm](https://gruener-campus-malchow.github.io/viTS/layout/#barrierearm): große Schrift, starke Kontraste und weitere Hilfen
- [Traditionell](https://gruener-campus-malchow.github.io/viTS/layout/#traditionell): gleicher Aufbau ohne Verzierungen

Entwickelt wird zunächst mit „Modern“. Namen und Zahlen sind erfunden, die Knöpfe in den Abschnitten tun noch nichts.

## Dokumente

- [Architektur](https://gruener-campus-malchow.github.io/viTS/dokumente/architektur.html): Entwurf für Aufbau, Datenhaltung und Abläufe
- [Regelrahmen](https://gruener-campus-malchow.github.io/viTS/dokumente/regelrahmen.html): Regeln mit Fundstellen, an die sich das System halten soll. Eine Arbeitsauswertung, keine offizielle Auslegung

Beide sind auch aus dem Mockup verlinkt und liegen im Ordner `dokumente/`.

## Aufbau

| Pfad | Inhalt |
| --- | --- |
| `index.html` | Leitet zum Mockup weiter, etwa bei GitHub Pages |
| `dokumente/` | Architektur und Regelrahmen als Webseiten |
| `layout/` | Layoutskizze für die Turnierleitung in drei Designs, Quelldateien in `quelle/`. Näheres in `LIESMICH.md` |
| `logo/` | Logo als SVG in `svg/`, bewegt als `vits-logo.js`, Bild und Film für Social Media in `social/`. Näheres in `LIESMICH.md` |
| `mockup/index.html` | Das Mockup, zusammengesetzt aus den Quelldateien |
| `mockup/klaenge.mp3` | Rundenklänge (Platzhalter) |
| `mockup/lib/` | Fremde Bibliotheken und Schriften für den PDF-Export, Lizenzen in `LIZENZEN.txt`, dazu eigene Kopien des Logos |
| `mockup/quelle/` | Quelldateien und `build.sh` zum Zusammensetzen |
