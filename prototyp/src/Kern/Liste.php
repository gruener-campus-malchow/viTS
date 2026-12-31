<?php
declare(strict_types=1);
namespace Vits\Kern;

/**
 * Liest eine Teilnahmeliste als CSV: Name;Vorname;Geburtsdatum;Gewicht;Verein / Schule.
 * Reihenfolge der Spalten und Trennzeichen (Semikolon, Komma, Tabulator) sind egal, die Kopfzeile ist Pflicht.
 */
final class Liste
{
    private const SPALTEN = ['nachname' => ['name', 'nachname', 'familienname'], 'vorname' => ['vorname'], 'geburtsdatum' => ['geburtsdatum', 'geburtstag', 'geboren'],
        'gewicht' => ['gewicht', 'gewichtkg', 'gewichtinkg', 'kg'], 'verein' => ['vereinschule', 'verein', 'schule', 'vereinoderschule']];
    /** Darunter ist eine Angabe kein Körpergewicht, sondern ein Platzhalter wie 1 oder 0 */
    private const MINDESTGEWICHT = 10;

    /** @return list<array{zeile:int,vorname:string,nachname:string,geburtsdatum:?string,gewicht:int|float|null,verein:string,hinweise:list<string>}> */
    public static function lesen(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? '');
        $text = preg_replace('/^sep=.\n/i', '', $text) ?? '';
        $kopf = strtok(ltrim($text, "\n"), "\n") ?: '';
        $zahl = array_map(fn($t) => substr_count($kopf, $t), [';' => ';', "\t" => "\t", ',' => ',']);
        arsort($zahl);
        $f = fopen('php://temp', 'r+');
        fwrite($f, $text);
        rewind($f);
        $wo = null;
        $aus = [];
        $gesehen = [];
        for ($nr = 1; ($z = fgetcsv($f, null, (string)array_key_first($zahl), '"', '')) !== false; $nr++) {
            $z = array_map(fn($x) => trim((string)$x), $z);
            if (implode('', $z) === '') continue;
            if ($wo === null) { $wo = self::kopf($z); continue; }
            if (count($aus) >= 500) Handlungen::ab('zu_viele', 'Höchstens 500 Personen auf einmal.', 'At most 500 people at once.');
            $w = array_map(fn($i) => $i === null ? '' : $z[$i] ?? '', $wo);
            $h = [];
            $p = ['zeile' => $nr, 'vorname' => $w['vorname'] ?: '?', 'nachname' => $w['nachname'] ?: '?', 'geburtsdatum' => null, 'gewicht' => null,
                'verein' => preg_match('/^(unzugeordnet|ohne|kein(e|er)?|unbekannt|\?+|-+)$/iu', $w['verein']) ? '' : $w['verein']];
            if ($p['nachname'] === '?' || $p['vorname'] === '?') $h[] = 'name_fehlt';
            if (!in_array($w['geburtsdatum'], ['', '?', '-'], true) && ($p['geburtsdatum'] = self::datum($w['geburtsdatum'])) === null) $h[] = 'datum_unlesbar';
            $kg = str_replace(',', '.', trim(preg_replace('/\s*kg$/i', '', $w['gewicht']) ?? ''));
            if (is_numeric($kg) && (float)$kg >= self::MINDESTGEWICHT && (float)$kg <= 300) $p['gewicht'] = round((float)$kg, 1) + 0;
            else $h[] = 'gewicht_fehlt';
            // Dieselbe Zeile zweimal in der Datei
            $s = mb_strtolower(implode('|', [$p['vorname'], $p['nachname'], $p['geburtsdatum'], $p['gewicht'], $p['verein']]));
            if (isset($gesehen[$s]) && $p['nachname'] !== '?') $h[] = 'doppelt';
            $gesehen[$s] = true;
            $aus[] = $p + ['hinweise' => $h];
        }
        fclose($f);
        if (!$aus) Handlungen::ab('leer', 'In der Liste stehen keine Personen.', 'The list contains no people.');
        return $aus;
    }

    private static function kopf(array $z): array
    {
        $z = array_map(fn($x) => preg_replace('/[^a-z]/', '', mb_strtolower($x)), $z);
        $wo = [];
        foreach (self::SPALTEN as $feld => $namen) {
            $wo[$feld] = null;
            foreach ($namen as $n) if (($i = array_search($n, $z, true)) !== false) { $wo[$feld] = $i; break; }
        }
        if ($wo['nachname'] === null || $wo['vorname'] === null) {
            Handlungen::ab('kopfzeile', 'Die erste Zeile muss die Spalten nennen: Name;Vorname;Geburtsdatum;Gewicht;Verein / Schule', 'The first line must name the columns: Name;Vorname;Geburtsdatum;Gewicht;Verein / Schule');
        }
        return $wo;
    }

    /** 01.02.2016, 1.2.2016 oder 2016-02-01 */
    public static function datum(string $t): ?string
    {
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $t, $m)) [$j, $mo, $ta] = [(int)$m[3], (int)$m[2], (int)$m[1]];
        elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m)) [$j, $mo, $ta] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        else return null;
        return $j >= 1900 && checkdate($mo, $ta, $j) ? sprintf('%04d-%02d-%02d', $j, $mo, $ta) : null;
    }

    /** Obergrenze einer Gewichtsklasse aus ihrem Namen: „44 kg“ = 44, „+80 kg“ = offen */
    public static function grenze(string $name): ?float
    {
        if (preg_match('/\+|über|ueber/iu', $name)) return INF;
        return preg_match('/\d+(?:[.,]\d+)?/', $name, $m) ? (float)str_replace(',', '.', $m[0]) : null;
    }
}
