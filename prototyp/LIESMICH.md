# viTS-Prototyp, Stufe 1

Ein kleines Turnier von der Auslosung bis zur Platzierung, bedient von mehreren Personen an eigenen Geräten. Nur zum Testen gedacht, bitte nur mit erfundenen Teilnehmenden.

## Auf den Webspace bringen

Nötig sind PHP ab 8.1 mit SQLite und HTTPS. Composer oder eine andere Datenbank braucht es nicht.

1. Den Ordner `prototyp` hochladen. Am besten zeigt die Domain oder Subdomain direkt auf `prototyp/public`. Geht das nicht, schützt bei Apache die mitgelieferte `.htaccess` den Rest.
2. `…/pruefung.php` im Browser öffnen. Nichts darf rot sein, vor allem nicht „Schutz der Daten“.
3. Die Seite öffnen. Dabei entsteht im Ordner `daten` die Datei `einrichtung.txt`. Den Code daraus eintragen, damit ist das erste Konto angelegt.
4. Unter „Server“ das Postfach eintragen und eine Testnachricht schicken. Ohne Postfach wird nichts verschickt, alle E-Mails liegen dann im Testpostfach auf der Seite „Team“.

Konten, Mail-Zugangsdaten und Turniere liegen im Ordner `daten`. Er gehört nicht ins Repository (`.gitignore`). Noch sicherer liegt er außerhalb: Gibt es neben `prototyp` einen Ordner `vits-daten`, wird dieser benutzt.

Ausgesperrt? Im Datenordner eine leere Datei `einrichtung.txt` anlegen, die Seite öffnen, den neuen Code auslesen und sich mit derselben E-Mail-Adresse einrichten.

## Auf dem eigenen Rechner

    sh start.sh

Handys im selben WLAN erreichen den Rechner über die angezeigte Adresse. Im Hallennetz ohne HTTPS bleibt der Bildschirm der Matte nicht von selbst wach.

## Gemeinsam ein Turnier durchspielen

1. Turnierleitung: „Turnier anlegen“, die Beispielteilnehmenden angehakt lassen.
2. „Team“: Personen mit E-Mail und Rolle eintragen, „Alle neuen einladen“. Wer daneben steht, scannt stattdessen „QR-Code zeigen“.
3. Alle öffnen den Link aus der E-Mail auf dem Smartphone. Für einen Laptop dort viTS öffnen, den Code mit dem Smartphone scannen und Rolle und Matte wählen.
4. Zum schnellen Testen unter „Turnier“ die Mindestpause und unter „Teilnahme“ die Rundenzeit verkürzen. Das System fragt nach, weil es von den Regeln abweicht.
5. „Teilnahme“: Klassen auslosen. „Ablauf“: Kämpfe umsortieren, umpaaren, streichen, von Hand hinzufügen.
6. Hallensprecher*in ordnet Kämpfe zu, die Matte führt sie, das Kampfgericht bestätigt.

## Was noch fehlt

Waage und Check-in, Pools und K.-o., mehrere Turniersysteme, Urkunden, Kasse, Chat, Video, Abgleich zwischen zwei Servern. Ab sechs Personen je Klasse sehen die Regeln Pools vor, der Prototyp kann nur „jede gegen jeden“ und weist darauf hin.

## Aufbau

- `src/Kern/`: Regeln und Handlungen, ohne Web und Datenbank. `regeln/ringen.json`: Regelwerte als Daten.
- `src/Speicher/`: Ereignisprotokoll, je Turnier eine SQLite-Datei. Einträge werden nur angehängt und sind über Prüfsummen verkettet.
- `src/Web/`: Schnittstelle, Anmeldung, E-Mail, QR-Codes.
- `public/`: Oberfläche. `matte.js` führt den Kampf im Browser und braucht den Server nur zum Laden und Übertragen.
- `lib/PHPMailer/`: Mailversand, LGPL 2.1. Schriften Barlow und Antonio: SIL Open Font License.

Tests der Regeln: `php tests/kern.php`

## Schnittstelle

JSON über HTTP, zum Beispiel `GET api/t/<turnier>/stand?seit=42` oder `POST api/t/<turnier>/kaempfe/k3/zuordnen`. Ohne Umschreiben der Adressen: `api.php?p=t/<turnier>/stand&seit=42`. Alle Handlungen stehen mit ihren Rollen in `src/Kern/Handlungen.php` unter `WEGE`.

- POST braucht den Kopf `X-Vits: 1`.
- `aktion`: eindeutige Kennung, doppeltes Senden bucht nichts doppelt.
- `stand`: der Stand, den die Person gesehen hat. War jemand schneller, kommt 409.
- `zugestimmt`: Kennungen der Rückfragen, denen die Person zugestimmt hat.
