<?php
declare(strict_types=1);
namespace Vits\Kern;

/** Berechnet den aktuellen Stand allein aus den Ereignissen. Hier wird nichts geprüft, das tun die Handlungen vorher. */
final class Zustand
{
    public const LEER = ['stand' => 0, 'turnier' => [], 'altersklassen' => [], 'klassen' => [], 'matten' => [], 'personen' => [],
        'kaempfe' => [], 'reihenfolge' => [], 'rollen' => [], 'pause' => false, 'zaehler' => ['p' => 0, 'k' => 0, 'a' => 0, 'g' => 0]];

    /** @param array{seq:int,typ:string,daten:array,konto:?string,zeit:int} $e */
    public static function anwenden(array $z, array $e): array
    {
        $d = $e['daten'];
        $z['stand'] = $e['seq'];
        $k = $d['kampf'] ?? null;
        switch ($e['typ']) {
            case 'turnier_angelegt': $z['turnier'] = $d; break;
            case 'einstellung_geaendert': $z['turnier'] = $d + $z['turnier']; break;
            case 'altersklasse_festgelegt':
                self::zaehlen($z, 'a', $d['id']);
                $alt = array_keys(array_filter($z['klassen'], fn($g) => $g['altersklasse'] === $d['id']));
                foreach (array_diff($alt, array_column($d['gewichtsklassen'], 'id')) as $weg) unset($z['klassen'][$weg]);
                foreach ($d['gewichtsklassen'] as $g) {
                    self::zaehlen($z, 'g', $g['id']);
                    $z['klassen'][$g['id']] = ['id' => $g['id'], 'name' => $g['name'], 'altersklasse' => $d['id'], 'v' => $e['seq']]
                        + ($z['klassen'][$g['id']] ?? ['ausgelost' => false]);
                }
                unset($d['gewichtsklassen']);
                $z['altersklassen'][$d['id']] = $d;
                break;
            case 'matte_festgelegt': $z['matten'][$d['id']] = $d + ($z['matten'][$d['id']] ?? ['pause' => false, 'frei_seit' => 0]); break;
            case 'person_gemeldet':
                self::zaehlen($z, 'p', $d['id']);
                $z['personen'][$d['id']] = $d + ['status' => 'aktiv', 'los' => null, 'letztes_ende' => null, 'v' => $e['seq']];
                if ($d['klasse'] !== null) $z['klassen'][$d['klasse']]['v'] = $e['seq'];
                break;
            case 'person_geaendert': $z['personen'][$d['id']] = ['v' => $e['seq']] + $d + $z['personen'][$d['id']]; break;
            case 'person_geloescht': unset($z['personen'][$d['id']]); break;
            case 'person_ausgeschieden':
                $z['personen'][$d['person']] = ['status' => $d['status'], 'v' => $e['seq']] + $z['personen'][$d['person']];
                break;
            case 'ausgelost':
                foreach ($z['kaempfe'] as $id => $x) if ($x['klasse'] === $d['klasse']) unset($z['kaempfe'][$id]);
                foreach ($z['personen'] as $id => $p) if ($p['klasse'] === $d['klasse']) $z['personen'][$id]['los'] = null;
                foreach ($d['lose'] as $i => $p) $z['personen'][$p]['los'] = $i + 1;
                foreach ($d['kaempfe'] as $x) self::kampfAnlegen($z, $x + ['klasse' => $d['klasse']], $e['seq']);
                $z['klassen'][$d['klasse']] = ['ausgelost' => true, 'v' => $e['seq']] + $z['klassen'][$d['klasse']];
                $z['reihenfolge'] = $d['reihenfolge'];
                break;
            case 'paarung_gesetzt':
                self::kampfAnlegen($z, array_diff_key($d, ['vor' => 1]), $e['seq']);
                self::einreihen($z, $d['id'], $d['vor'] ?? null);
                break;
            case 'paarung_geaendert':
                $z['kaempfe'][$k] = array_intersect_key($d, ['rot' => 1, 'blau' => 1, 'runde' => 1, 'zaehlt' => 1, 'klasse' => 1]) + ['v' => $e['seq'], 'von_hand' => true] + $z['kaempfe'][$k];
                break;
            case 'kampf_verschoben':
                if (array_key_exists('matte', $d)) $z['kaempfe'][$k]['matte'] = $d['matte'];
                $z['kaempfe'][$k]['v'] = $e['seq'];
                if (array_key_exists('vor', $d)) self::einreihen($z, $k, $d['vor']);
                break;
            case 'kampf_gestrichen': self::status($z, $k, 'gestrichen', $e, ['grund' => $d['grund'] ?? '']); break;
            case 'kampf_wiederhergestellt': self::status($z, $k, 'geplant', $e, ['grund' => null]); break;
            case 'kampf_aufgerufen': self::status($z, $k, 'aufgerufen', $e, ['matte' => $d['matte'], 'aufruf' => $d['aufruf'], 'aufgerufen_um' => $e['zeit']]); break;
            case 'zuordnung_zurueckgenommen':
                $z['matten'][$z['kaempfe'][$k]['matte']]['frei_seit'] = $e['zeit'];
                self::status($z, $k, 'geplant', $e, ['aufruf' => null, 'matte' => null]);
                break;
            case 'kampf_geladen': self::status($z, $k, 'laeuft', $e, ['ladung' => $d['ladung'], 'geraet' => $d['geraet']]); break;
            case 'ladung_aufgehoben': self::status($z, $k, 'aufgerufen', $e, ['ladung' => null, 'geraet' => null]); break;
            case 'kampf_uebertragen':
                self::status($z, $k, 'uebertragen', $e, ['ergebnis' => $d['ergebnis'], 'beendet' => $d['beendet']]);
                $z['matten'][$z['kaempfe'][$k]['matte']]['frei_seit'] = $e['zeit'];
                if (!in_array($d['ergebnis']['siegart'], ['VFO', '2VFO'], true)) {
                    foreach (['rot', 'blau'] as $f) $z['personen'][$z['kaempfe'][$k][$f]]['letztes_ende'] = $d['beendet'];
                }
                break;
            case 'uebertragung_berichtigt':
                self::status($z, $k, 'uebertragen', $e, ['ergebnis' => $d['ergebnis'] + $z['kaempfe'][$k]['ergebnis'], 'berichtigt' => $d['grund'], 'bestaetigt_von' => null]);
                break;
            case 'kampf_bestaetigt': self::status($z, $k, 'bestaetigt', $e, ['bestaetigt_von' => $e['konto'], 'weg' => $d['weg']]); break;
            case 'kampf_kampflos': self::status($z, $k, 'bestaetigt', $e, ['ergebnis' => $d['ergebnis'], 'weg' => 'kampflos']); break;
            case 'pause_begonnen': case 'pause_beendet':
                $an = $e['typ'] === 'pause_begonnen';
                if ($d['matte'] === null) $z['pause'] = $an; else $z['matten'][$d['matte']]['pause'] = $an;
                break;
            case 'rollen_zugeordnet':
                if ($d['rollen']) $z['rollen'][$d['konto']] = $d['rollen']; else unset($z['rollen'][$d['konto']]);
                break;
        }
        return $z;
    }

    private static function status(array &$z, string $k, string $s, array $e, array $mehr = []): void
    {
        $z['kaempfe'][$k] = $mehr + ['status' => $s, 'v' => $e['seq']] + $z['kaempfe'][$k];
    }

    private static function kampfAnlegen(array &$z, array $d, int $seq): void
    {
        self::zaehlen($z, 'k', $d['id']);
        $z['kaempfe'][$d['id']] = $d + ['status' => 'geplant', 'matte' => null, 'zaehlt' => true, 'von_hand' => false, 'ergebnis' => null, 'v' => $seq];
    }

    private static function einreihen(array &$z, string $k, ?string $vor): void
    {
        $r = array_values(array_diff($z['reihenfolge'], [$k]));
        $i = $vor === null ? false : array_search($vor, $r, true);
        array_splice($r, $i === false ? count($r) : $i, 0, [$k]);
        $z['reihenfolge'] = $r;
    }

    private static function zaehlen(array &$z, string $art, string $id): void
    {
        $z['zaehler'][$art] = max($z['zaehler'][$art], (int)substr($id, 1));
    }
}
