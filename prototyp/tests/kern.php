<?php
declare(strict_types=1);
// Regeltests ohne Web und Datenbank: php tests/kern.php
require __DIR__ . '/../src/laden.php';
use Vits\Kern\{Ablehnung, Auslosung, Handlungen, Liste, Planung, Rangfolge, Wertung, Zustand};

$ok = $fehl = 0;
function ist(string $was, mixed $soll, mixed $hat): void { global $ok, $fehl; if ($soll === $hat) $ok++; else { $fehl++; echo "FEHLER $was\n  soll ", json_encode($soll), "\n  ist  ", json_encode($hat), "\n"; } }
$regeln = json_decode(file_get_contents(__DIR__ . '/../regeln/ringen.json'), true);

// Auslosung: jede Paarung genau einmal, niemand zweimal je Runde
for ($n = 3; $n <= 9; $n++) {
    $l = array_map(fn($i) => "p$i", range(1, $n));
    $k = Auslosung::nordisch($l);
    $paare = array_map(function ($x) { $a = [$x['rot'], $x['blau']]; sort($a); return implode('-', $a); }, $k);
    ist("Paarungen bei $n", $n * ($n - 1) / 2, count(array_unique($paare)));
    ist("Keine doppelte Paarung bei $n", count($k), count(array_unique($paare)));
    $je = [];
    foreach ($k as $x) foreach (['rot', 'blau'] as $f) $je[] = $x['runde'] . $x[$f];
    ist("Einmal je Runde bei $n", count($je), count(array_unique($je)));
}

// Wertung
$satz = ['ueberlegenheit' => 10, 'gleichstand' => $regeln['gleichstand']];
$p = fn($e, $w) => ['art' => 'punkte', 'ecke' => $e, 'wert' => $w];
$v = fn($e) => ['art' => 'verwarnung', 'ecke' => $e];
$a = fn($l) => Wertung::auswerten($l, $satz);
ist('Mehr Punkte', 'rot', $a([$p('rot', 2), $p('blau', 1)])['fuehrt']);
ist('Höchste Wertung', ['blau', 'hoechste_wertungen'], [$a([$p('blau', 4), $p('rot', 2), $p('rot', 2)])['fuehrt'], $a([$p('blau', 4), $p('rot', 2), $p('rot', 2)])['grund']]);
ist('Weniger Verwarnungen', 'rot', $a([$p('rot', 1), $p('blau', 1), $v('blau')])['fuehrt']);
ist('Letzte Wertung', 'blau', $a([$p('rot', 1), $p('blau', 1)])['fuehrt']);
ist('0:0 ohne alles', null, $a([])['fuehrt']);
ist('Gestrichenes zählt nicht', 0, $a([$p('rot', 2) + ['gestrichen' => true]])['rot']);
ist('Überlegenheit', 'rot', $a([$p('rot', 5), $p('rot', 5)])['ueberlegen']);
ist('9 Punkte reichen nicht', null, $a([$p('rot', 5), $p('rot', 4)])['ueberlegen']);
$pp = fn($art, $s, $r, $b) => array_values((function ($x) { ksort($x); return $x; })(Wertung::platzierungspunkte($regeln['siegarten'], $art, $s, $r, $b))); // [blau, rot]
ist('VFA 5:0', [0, 5], $pp('VFA', 'rot', 2, 6));
ist('VSU1 4:1', [1, 4], $pp('VSU', 'rot', 12, 2));
ist('VPO 3:0', [3, 0], $pp('VPO', 'blau', 0, 2));
ist('VPO1 3:1', [1, 3], $pp('VPO', 'rot', 4, 2));
ist('2DSQ 0:0', [0, 0], $pp('2DSQ', null, 4, 2));

// Platzierung nach der Amtlichen Mitteilung
$kampf = function ($r, $b, $s, $art, $x, $y) use ($regeln) { return ['rot' => $r, 'blau' => $b, 'ergebnis' => ['sieger' => $s, 'siegart' => $art, 'rot' => $x, 'blau' => $y, 'pp' => Wertung::platzierungspunkte($regeln['siegarten'], $art, $s, $x, $y)]]; };
$rang = fn($pers, $k) => array_column(Rangfolge::nordisch($pers, $k, $regeln['rangkriterien_nordisch']), 'person');
$P = fn(...$n) => array_combine($n, array_map(fn($i) => ['los' => $i + 1, 'status' => 'aktiv'], array_keys($n)));
ist('Zwei gleich: direkter Vergleich vor Punkten', ['a', 'b', 'c', 'd'], $rang($P('d', 'b', 'a', 'c'), [
    $kampf('a', 'b', 'rot', 'VPO', 1, 0), $kampf('a', 'c', 'rot', 'VPO', 1, 0), $kampf('a', 'd', 'blau', 'VPO', 0, 1),
    $kampf('b', 'c', 'rot', 'VFA', 4, 0), $kampf('b', 'd', 'rot', 'VFA', 4, 0), $kampf('c', 'd', 'rot', 'VPO', 1, 0)]));
ist('Drei gleich: Platzierungspunkte für alle', ['c', 'a', 'b'], $rang($P('a', 'b', 'c'), [
    $kampf('a', 'b', 'rot', 'VSU', 10, 0), $kampf('b', 'c', 'rot', 'VPO', 2, 1), $kampf('c', 'a', 'rot', 'VFA', 2, 0)]));
ist('Drei gleich, nach Punkten zwei gleich: direkter Vergleich', ['c', 'a', 'b'], $rang($P('a', 'b', 'c'), [
    $kampf('a', 'b', 'rot', 'VFA', 1, 0), $kampf('b', 'c', 'rot', 'VPO', 2, 1), $kampf('c', 'a', 'rot', 'VSU', 10, 0)]));
ist('Alles gleich: technische Punkte', ['b', 'c', 'a'], $rang($P('a', 'b', 'c'), [
    $kampf('a', 'b', 'rot', 'VPO', 3, 2), $kampf('b', 'c', 'rot', 'VPO', 6, 5), $kampf('c', 'a', 'rot', 'VPO', 2, 1)]));
$mit = $P('a', 'b', 'c'); $mit['a']['status'] = 'disqualifiziert';
$l = Rangfolge::nordisch($mit, [$kampf('a', 'b', 'rot', 'VFA', 1, 0), $kampf('b', 'c', 'blau', 'VPO', 0, 1)], $regeln['rangkriterien_nordisch']);
ist('Disqualifiziert: ohne Platz, Kämpfe zählen nicht', [['c', 1, 1], ['b', 2, 1], ['a', null, 0]], array_map(fn($x) => [$x['person'], $x['platz'], $x['kaempfe']], $l));

// Ablauf mit Handlungen
$z = Zustand::LEER; $seq = 0; $uhr = 1_000_000_000_000;
$tu = function (string $f, array $d = [], ?string $id = null, array $zu = [], ?int $gesehen = null) use (&$z, &$seq, &$uhr) {
    try {
        $h = new Handlungen($z, $uhr, $gesehen ?? $z['stand'], $zu, 'g');
        foreach ($id === null ? $h->$f($d) : $h->$f($d, $id) as [$t, $x]) $z = Zustand::anwenden($z, ['seq' => ++$seq, 'typ' => $t, 'daten' => $x, 'konto' => 'u', 'zeit' => $uhr]);
        return 'ok';
    } catch (Ablehnung $a) { return $a->kennung; }
};
$z = Zustand::anwenden($z, ['seq' => ++$seq, 'typ' => 'turnier_angelegt', 'konto' => 'u', 'zeit' => $uhr, 'daten' => ['name' => 'T', 'pfad' => 't', 'mindestpause' => 20, 'regeln' => $regeln]]);
foreach (['m1', 'm2'] as $m) $z = Zustand::anwenden($z, ['seq' => ++$seq, 'typ' => 'matte_festgelegt', 'konto' => 'u', 'zeit' => $uhr, 'daten' => ['id' => $m, 'name' => $m, 'aktiv' => true]]);
$ak = ['name' => 'U14', 'stil' => 'FS', 'geschlecht' => 'm', 'gewichtsklassen' => ['44 kg', '48 kg'], 'regelsatz' => $regeln['altersklassen']['U14']];
ist('Altersklasse', 'ok', $tu('altersklasse', $ak));
ist('Kurze Zeit fragt nach', 'nicht_drb', $tu('altersklasse', ['regelsatz' => ['rundenzeit' => 30] + $ak['regelsatz']] + $ak));
foreach (['g1', 'g1', 'g1', 'g1', 'g2', 'g2'] as $i => $g) $tu('melden', ['vorname' => "V$i", 'nachname' => "N$i", 'klasse' => $g]);
ist('Auslosen', 'ok', $tu('auslosen', [], 'g1'));
ist('Neu auslosen fragt nach', 'neu_auslosen', $tu('auslosen', [], 'g1'));
ist('Auslosen zu zweit', 'ok', $tu('auslosen', [], 'g2'));
ist('Durchgänge verschränkt', [1, 1, 1, 2, 2, 2, 3, 3], array_map(fn($i) => $z['kaempfe'][$i]['runde'], $z['reihenfolge']));
ist('Doppelte Paarung fragt nach', 'doppelt', $tu('paaren', ['rot' => 'p1', 'blau' => 'p2']));
ist('Andere Klasse nur Freundschaft', 'andere_klasse', $tu('paaren', ['rot' => 'p1', 'blau' => 'p5']));
ist('Freundschaftskampf an den Anfang', 'ok', $tu('paaren', ['rot' => 'p1', 'blau' => 'p5', 'zaehlt' => false, 'vor' => $z['reihenfolge'][0]]));
$f = $z['reihenfolge'][0];
ist('Freundschaft steht vorn', false, $z['kaempfe'][$f]['zaehlt']);
ist('Streichen', 'ok', $tu('streichen', [], $f));
$n = Planung::naechster($z, $uhr);
ist('Aufrufen', 'ok', $tu('naechster', $n));
$k = $n['kampf'];
ist('Aufgerufener Kampf ist fest', 'nicht_geplant', $tu('umpaaren', ['rot' => 'p1', 'blau' => 'p2'], $k));
ist('Matte belegt', 'matte_belegt', $tu('zuordnen', ['matte' => $n['matte']], $z['reihenfolge'][2]));
$alt = $z['stand'];
ist('Zurücknehmen', 'ok', $tu('zuruecknehmen', [], $k));
ist('Veralteter Stand wird abgelehnt', 'veraltet', $tu('zuordnen', ['matte' => 'm1'], $k, [], $alt));
$tu('zuordnen', ['matte' => 'm1'], $k);
ist('Laden', 'ok', $tu('laden', ['ladung' => 'ladung-0001'], $k));
ist('Zweites Gerät', 'status', $tu('laden', ['ladung' => 'ladung-0002'], $k));
ist('Fremde Ladung', 'ladung', $tu('ergebnis', ['ladung' => 'ladung-0002', 'siegart' => 'VFA', 'sieger' => 'rot'], $k));
$rot = $z['kaempfe'][$k]['rot'];
$uhr += 240000;
ist('Ergebnis', 'ok', $tu('ergebnis', ['ladung' => 'ladung-0001', 'siegart' => 'VPO', 'sieger' => 'rot', 'kampfzeit' => 240, 'alter_ms' => 60000, 'verlauf' => [['art' => 'punkte', 'ecke' => 'rot', 'wert' => 2, 'runde' => 1, 'rest' => 200]]], $k));
ist('Punkte aus dem Verlauf', [2, 0, 'VPO'], [$z['kaempfe'][$k]['ergebnis']['rot'], $z['kaempfe'][$k]['ergebnis']['blau'], $z['kaempfe'][$k]['ergebnis']['kuerzel']]);
ist('Regenerationszeit ab Siegerklärung', $uhr - 60000 + 1200000, Planung::freiAb($z, $rot));
$naechster = array_values(array_filter($z['kaempfe'], fn($x) => $x['status'] === 'geplant' && in_array($rot, [$x['rot'], $x['blau']], true)))[0]['id'];
ist('Regenerationszeit hart, auch mit Zustimmung', 'mindestpause', $tu('zuordnen', ['matte' => 'm1'], $naechster, ['mindestpause', 'vorrunde']));
ist('Bestätigen', 'ok', $tu('bestaetigen', [], $k));
ist('Doppelt bestätigen', 'status', $tu('bestaetigen', [], $k));
ist('Berichtigen braucht Grund', 'pflichtfeld', $tu('berichtigen', ['siegart' => 'VPO', 'sieger' => 'blau', 'rot' => 0, 'blau' => 2], $k));
$uhr += 1200000;
// Best of Three: nach 1:1 kommt ein dritter Kampf
$ringe = function (string $id, string $sieger) use ($tu, &$z, &$uhr) { $tu('zuordnen', ['matte' => 'm2'], $id); $tu('laden', ['ladung' => "ladung-$id"], $id); $s = $z['kaempfe'][$id]['rot'] === $sieger ? 'rot' : 'blau'; $tu('ergebnis', ['ladung' => "ladung-$id", 'siegart' => 'VFA', 'sieger' => $s], $id); $r = $tu('bestaetigen', [], $id); $uhr += 1200000; return $r; };
$bo = array_keys(array_filter($z['kaempfe'], fn($x) => $x['klasse'] === 'g2'));
$ringe($bo[0], 'p5'); $ringe($bo[1], 'p6');
$bo = array_values(array_filter($z['kaempfe'], fn($x) => $x['klasse'] === 'g2'));
ist('Dritter Kampf bei 1:1', [3, 3], [count($bo), $bo[2]['runde']]);
$ringe($bo[2]['id'], 'p6');
$r = Planung::ranglisten($z)['g2'];
ist('Best of Three entschieden', [0, 'p6'], [$r['offen'], $r['plaetze'][0]['person']]);
ist('Ausscheiden', 'ok', $tu('ausscheiden', ['status' => 'verletzt'], 'p1'));
$offen = array_filter($z['kaempfe'], fn($x) => $x['status'] === 'geplant' && in_array('p1', [$x['rot'], $x['blau']], true));
ist('Gegner gewinnen kampflos', 0, count($offen));

// Teilnahmeliste als CSV
$csv = (string)file_get_contents(__DIR__ . '/../public/vorlage-teilnahme.csv');
$l = Liste::lesen($csv);
ist('Alle Zeilen gelesen', 9, count($l));
ist('Umlaute, Datum, Gewicht', ['Süßmilch', '2016-01-30', 30], [$l[3]['nachname'], $l[3]['geburtsdatum'], $l[3]['gewicht'] == 30 ? 30 : 0]);
ist('Platzhalter', ['?', null, '', ['name_fehlt', 'gewicht_fehlt']], [$l[8]['nachname'], $l[8]['gewicht'], $l[8]['verein'], $l[8]['hinweise']]);
$l = Liste::lesen("Vorname,Nachname,Gewicht\r\n\"Ann, Lea\",Beispiel,\"25,4 kg\"\r\n");
ist('Andere Reihenfolge, Komma, Anführungszeichen', ['Ann, Lea', 'Beispiel', 25.4, null], [$l[0]['vorname'], $l[0]['nachname'], $l[0]['gewicht'], $l[0]['geburtsdatum']]);
ist('Falsches Datum', ['datum_unlesbar', 'gewicht_fehlt'], Liste::lesen("Name;Vorname;Geburtsdatum\nA;B;31.02.2016")[0]['hinweise']);
ist('Ohne Kopfzeile', 'kopfzeile', (function () { try { Liste::lesen("A;B;1.1.2016;25;C"); } catch (Ablehnung $a) { return $a->kennung; } })());
$auftrag = ['text' => $csv, 'neu' => ['name' => 'U12', 'stil' => 'FS', 'geschlecht' => 'x']];
$vor = count($z['personen']);
ist('Einlesen, U12 gemischt ohne Rückfrage', 'ok', $tu('einlesen', $auftrag));
ist('Neun Personen mehr', $vor + 9, count($z['personen']));
$aid = array_key_last($z['altersklassen']);
$kl = array_filter($z['klassen'], fn($k) => $k['altersklasse'] === $aid);
$je = fn($k) => count(array_filter($z['personen'], fn($p) => $p['klasse'] === $k));
ist('Klassen aus den Gewichten', ['27 kg' => 3, '30 kg' => 3, '34 kg' => 2], array_combine(array_column($kl, 'name'), array_map($je, array_column($kl, 'id'))));
$stand = $z['stand'];
$auftrag = ['text' => $csv, 'altersklasse' => $aid];
$tu('einlesen', $auftrag);
ist('Zweimal einlesen ändert nichts', $stand, $z['stand']);
$auftrag['text'] = str_replace(['?;Runa;11.04.2016;1;unzugeordnet', '17.05.2016;30'], ['Torben;Runa;11.04.2016;31,5;SV Ostermoor', '17.05.2016;34'], $csv);
ist('Ergänzte Liste', 'ok', $tu('einlesen', $auftrag));
$runa = array_values(array_filter($z['personen'], fn($p) => $p['vorname'] === 'Runa'))[0];
ist('Fehlendes ergänzt statt doppelt', [$vor + 9, 'Torben', 31.5, '32 kg'], [count($z['personen']), $runa['nachname'], $runa['gewicht'], $z['klassen'][$runa['klasse']]['name']]);
ist('Klasse wechselt mit dem Gewicht', '34 kg', $z['klassen'][array_values(array_filter($z['personen'], fn($p) => $p['vorname'] === 'Nurit'))[0]['klasse']]['name']);
ist('Klassen bleiben sortiert', ['27 kg', '30 kg', '32 kg', '34 kg'], array_map(fn($g) => $g['name'], array_values(array_filter((new Handlungen($z, 1, $z['stand']))->listenplan(['text' => "Name;Vorname;Gewicht\nX;Y;99"] + $auftrag)['ereignisse'][0][1]['gewichtsklassen'], fn($g) => $g['name'] !== '99 kg'))));
$tu('auslosen', [], $runa['klasse']);
$g34 = array_values(array_filter($z['klassen'], fn($k) => $k['name'] === '34 kg'))[0]['id'];
ist('Eingelesene Klasse auslosen', 'ok', $tu('auslosen', [], $g34));
$tu('einlesen', ['text' => str_replace('17.05.2016;34', '17.05.2016;30', $auftrag['text'])] + $auftrag);
ist('Gepaarte behalten ihre Klasse', $g34, array_values(array_filter($z['personen'], fn($p) => $p['vorname'] === 'Nurit'))[0]['klasse']);
$pl = (new Handlungen($z, 1, $z['stand']))->listenplan(['text' => "Name;Vorname;Gewicht\nX;Y;28\nX;Z;90", 'altersklasse' => $aid, 'zuordnung' => 'vorhanden']);
ist('In vorhandene Klassen', ['30 kg', null, ['zu_schwer']], [$pl['zeilen'][0]['klasse'], $pl['zeilen'][1]['klasse'], $pl['zeilen'][1]['hinweise']]);
$tu('altersklasse', ['name' => 'U14', 'stil' => 'GR', 'geschlecht' => 'w', 'gewichtsklassen' => ['+80 kg', '44 kg'], 'regelsatz' => $z['turnier']['regeln']['altersklassen']['U14'] + ['ueberlegenheit' => $z['turnier']['regeln']['stile']['GR']['ueberlegenheit']]]);
$pl = (new Handlungen($z, 1, $z['stand']))->listenplan(['text' => "Name;Vorname;Gewicht\nX;Y;40\nX;Z;90", 'altersklasse' => array_key_last($z['altersklassen']), 'zuordnung' => 'vorhanden']);
ist('Offene Klasse nach oben', ['44 kg', '+80 kg'], array_column($pl['zeilen'], 'klasse'));
ist('Eigener Name beim Einlesen', 'ok', $tu('einlesen', ['text' => "Name;Vorname;Gewicht\nEigen;Ada;33", 'neu' => ['name' => 'Anfänger Montag', 'vorlage' => 'U12', 'stil' => 'FS', 'geschlecht' => 'x']]));
ist('Name frei, Regeln aus der Vorlage', ['Anfänger Montag', 'U12', 120], [end($z['altersklassen'])['name'], end($z['altersklassen'])['vorlage'], end($z['altersklassen'])['regelsatz']['rundenzeit']]);
$kurz = ['text' => "Name;Vorname;Gewicht\nEigen;Cleo;33", 'neu' => ['name' => 'Kurz', 'vorlage' => 'U12', 'stil' => 'FS', 'geschlecht' => 'x', 'regelsatz' => ['runden' => 2, 'rundenzeit' => 45, 'pause' => 20, 'ueberlegenheit' => 10]]];
ist('Eigene Zeiten beim Einlesen fragen nach', 'nicht_drb', $tu('einlesen', $kurz));
$tu('einlesen', $kurz, null, ['nicht_drb']);
ist('Eigene Zeiten übernommen', [45, 20], [end($z['altersklassen'])['regelsatz']['rundenzeit'], end($z['altersklassen'])['regelsatz']['pause']]);
ist('Name darf nicht fehlen', 'pflichtfeld', $tu('einlesen', ['text' => "Name;Vorname;Gewicht\nEigen;Bo;33", 'neu' => ['name' => ' ', 'vorlage' => 'U12', 'stil' => 'FS', 'geschlecht' => 'x']]));
$tu('melden', ['vorname' => 'Ohne', 'nachname' => 'Klasse', 'klasse' => '']);
ist('Ohne Klasse keine Paarung', 'ohne_klasse', $tu('paaren', ['rot' => array_key_last($z['personen']), 'blau' => $runa['id'], 'zaehlt' => false]));

// Gleiche Regeln in PHP und JavaScript
if (trim((string)shell_exec('command -v node'))) {
    mt_srand(7);
    $faelle = [];
    for ($i = 0; $i < 400; $i++) {
        $verlauf = [];
        for ($j = mt_rand(0, 8); $j > 0; $j--) { $e = ['rot', 'blau'][mt_rand(0, 1)]; $x = mt_rand(0, 5) ? $p($e, [1, 2, 4, 5][mt_rand(0, 3)]) : $v($e); if (!mt_rand(0, 6)) $x['gestrichen'] = true; $verlauf[] = $x; }
        $faelle[] = $verlauf;
    }
    $datei = tempnam(sys_get_temp_dir(), 'vits');
    file_put_contents($datei, json_encode([$faelle, $satz]));
    $js = 'import {auswerten} from ' . json_encode('file://' . realpath(__DIR__ . '/../public/kern.js')) . '; import fs from "fs"; const [f, s] = JSON.parse(fs.readFileSync(process.argv[1])); console.log(JSON.stringify(f.map(v => auswerten(v, s))));';
    $aus = json_decode((string)shell_exec('node --input-type=module -e ' . escapeshellarg($js) . ' ' . escapeshellarg($datei) . ' 2>&1'), true);
    unlink($datei);
    ist('PHP und JavaScript rechnen gleich', array_map($a, $faelle), $aus);
} else echo "Hinweis: ohne Node.js wird der Vergleich mit kern.js übersprungen.\n";
echo "$ok bestanden, $fehl fehlgeschlagen\n";
exit($fehl ? 1 : 0);
