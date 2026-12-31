# viTS-Prototyp, Version 0.1

Ein kleines Turnier von der Auslosung bis zur Platzierung, bedient von mehreren Personen an eigenen Geräten. Nur zum Testen gedacht, bitte nur mit erfundenen Teilnehmenden.

## Auf den Webspace bringen

Nötig sind PHP ab 8.1 mit SQLite und HTTPS. Composer oder eine andere Datenbank braucht es nicht.

1. Den Ordner `prototyp` hochladen. Am besten zeigt die Domain oder Subdomain direkt auf `prototyp/public`. Geht das nicht, führt die `index.php` im Ordner nach `public/`, und mitgelieferte `.htaccess`-Dateien sperren bei Apache den Rest.
2. `…/public/pruefung.php` im Browser öffnen (zeigt die Domain direkt auf `public`: `…/pruefung.php`). Nichts darf rot sein, vor allem nicht „Schutz der Daten“.
3. Die Seite öffnen. Dabei entsteht im Ordner `daten` die Datei `einrichtung.txt`. Den Code daraus eintragen, damit ist das erste Konto angelegt.
4. Oben links den Admin-Modus anhaken und unter „Server“ das Postfach eintragen und eine Testnachricht schicken. Ohne Postfach wird nichts verschickt, alle E-Mails liegen dann im Testpostfach auf der Seite „Team“.

Konten, Mail-Zugangsdaten und Turniere liegen im Ordner `daten`. Er gehört nicht ins Repository (`.gitignore`). Noch sicherer liegt er außerhalb: Gibt es neben `prototyp` einen Ordner `vits-daten`, wird dieser benutzt.

Ausgesperrt? Im Datenordner eine leere Datei `einrichtung.txt` anlegen, die Seite öffnen, den neuen Code auslesen und sich mit derselben E-Mail-Adresse einrichten.

## Auf dem eigenen Rechner

    sh start.sh

Handys im selben WLAN erreichen den Rechner über die angezeigte Adresse. Im Hallennetz ohne HTTPS bleibt der Bildschirm der Matte nicht von selbst wach.

## Gemeinsam ein Turnier durchspielen

1. Turnierleitung: „Turnier anlegen“, die Beispielteilnehmenden angehakt lassen.
2. „Team“: Personen mit E-Mail und Rolle eintragen, „Alle neuen einladen“. Wer daneben steht, scannt stattdessen „QR-Code zeigen“.
3. Alle öffnen den Link aus der E-Mail auf dem Smartphone. Für einen Laptop dort viTS öffnen, den Code mit dem Smartphone scannen und Rolle und Matte wählen.
4. Zum schnellen Testen unter „Turnier“ die Regenerationszeit (zwischen zwei Kämpfen derselben Person) und unter „Teilnahme“ mit „Zeiten und Klassen ändern“ Rundenzeit und Rundenpause verkürzen. Das System fragt nach, weil es von den Regeln abweicht.
5. „Teilnahme“: Klassen auslosen. „Ablauf“: Kämpfe umsortieren, umpaaren, streichen, von Hand hinzufügen.
6. Hallensprecher*in ordnet Kämpfe zu, die Matte führt sie, das Kampfgericht bestätigt.

## Admin-Modus

Der Haken oben links beim eigenen Namen steht jeder Turnierleitung offen. Eingeschaltet kann sie neue Turniere anlegen und unter „Server“ Adresse und Postfach ändern. Beides gilt für den ganzen Server. Der Modus endet nach 30 Minuten oder beim Abmelden. Er schützt vor Versehen. Wer nicht in der Turnierleitung ist, wird vom Server abgewiesen.

Das gespeicherte Mail-Passwort wird nie angezeigt. Bei neuem Server oder Benutzer ist es neu einzugeben.

## Teilnahmeliste einlesen

Unter „Teilnahme“ auf „CSV-Liste einlesen“. Eine Vorlage mit erfundenen Namen ist dort verlinkt.

    Name;Vorname;Geburtsdatum;Gewicht;Verein / Schule

- Die Kopfzeile ist nötig, die Reihenfolge der Spalten egal. Semikolon, Komma und Tabulator gehen, ebenso Dateien aus Excel.
- „?“ gilt als unbekannter Name, ein Gewicht unter 10 kg als unbekannt, „unzugeordnet“ als ohne Verein.
- Entweder entsteht je Gewicht der Liste eine Klasse (25,4 kg zählt zu 26 kg), oder die Personen kommen in die leichteste vorhandene Klasse, die passt.
- Den Namen einer neuen Altersklasse gibst du frei ein. „Regeln wie“ bestimmt Kampfzeiten und Überlegenheit.
- Wer kein Gewicht hat, steht danach unter „Noch ohne Gewichtsklasse“.
- Eine verbesserte Liste lässt sich noch einmal einlesen. Wer schon da ist, wird ergänzt. Erkannt wird das an Name, Vorname und Geburtsdatum. Wer schon gepaart ist, behält seine Klasse.

Geburtsdatum und Gewicht sieht nur die Turnierleitung. Das Protokoll behält Einträge dauerhaft, auch nach dem Löschen einer Person. Ganz weg sind sie erst, wenn die Datei des Turniers im Ordner `daten/turniere` gelöscht ist.

## Was noch fehlt

Waage und Check-in, Pools und K.-o., mehrere Turniersysteme, Urkunden, Kasse, Chat, Video, Abgleich zwischen zwei Servern. Ab sechs Personen je Klasse sehen die Regeln Pools vor, der Prototyp kann nur „jede gegen jeden“ und weist darauf hin.

## Aufbau

- `src/Kern/`: Regeln und Handlungen, ohne Web und Datenbank. `regeln/ringen.json`: Regelwerte als Daten.
- `src/Speicher/`: Ereignisprotokoll, je Turnier eine SQLite-Datei. Einträge werden nur angehängt und sind über Prüfsummen verkettet.
- `src/Web/`: Schnittstelle, Anmeldung, E-Mail, QR-Codes.
- `public/`: Oberfläche. `matte.js` führt den Kampf im Browser und braucht den Server nur zum Laden und Übertragen.
- `lib/PHPMailer/`: Mailversand, LGPL 2.1. Schriften Barlow und Antonio: SIL Open Font License.

Tests der Regeln: `php tests/kern.php`

Versionsnummer: `VERSION` in `public/grund.js` und die Überschrift hier. Sie steigt bei jedem Push, in kleinen Schritten an der zweiten Nachkommastelle (0.11, 0.12), bei größeren Funktionen an der ersten (0.2).

## Schnittstelle

JSON über HTTP, zum Beispiel `GET api/t/<turnier>/stand?seit=42` oder `POST api/t/<turnier>/kaempfe/k3/zuordnen`. Ohne Umschreiben der Adressen: `api.php?p=t/<turnier>/stand&seit=42`. Alle Handlungen stehen mit ihren Rollen in `src/Kern/Handlungen.php` unter `WEGE`.

- POST braucht den Kopf `X-Vits: 1`.
- `aktion`: eindeutige Kennung, doppeltes Senden bucht nichts doppelt.
- `stand`: der Stand, den die Person gesehen hat. War jemand schneller, kommt 409.
- `zugestimmt`: Kennungen der Rückfragen, denen die Person zugestimmt hat.
