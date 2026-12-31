<?php
declare(strict_types=1);
namespace Vits\Kern;

/**
 * Jede Handlung prüft den Stand und liefert Ereignisse, sie ändert selbst nichts.
 * Kein Zugriff auf Web, Datenbank oder Uhr: alles kommt als Wert herein.
 */
final class Handlungen
{
    public const ROLLEN = ['turnierleitung', 'sprecher', 'matte', 'kampfgericht', 'zuschauen'];

    /** Pfad => [Methode, Rollen]. Ein * im Pfad ist die Kennung des Objekts. */
    public const WEGE = [
        'einstellungen/aendern' => ['einstellungen', ['turnierleitung']],
        'altersklassen/festlegen' => ['altersklasse', ['turnierleitung']],
        'matten/festlegen' => ['matte', ['turnierleitung']],
        'personen/melden' => ['melden', ['turnierleitung']],
        'personen/einlesen' => ['einlesen', ['turnierleitung']],
        'personen/*/aendern' => ['personAendern', ['turnierleitung']],
        'personen/*/loeschen' => ['personLoeschen', ['turnierleitung']],
        'personen/*/ausscheiden' => ['ausscheiden', ['turnierleitung']],
        'klassen/*/auslosen' => ['auslosen', ['turnierleitung']],
        'kaempfe/paaren' => ['paaren', ['turnierleitung']],
        'kaempfe/*/umpaaren' => ['umpaaren', ['turnierleitung']],
        'kaempfe/*/verschieben' => ['verschieben', ['turnierleitung']],
        'kaempfe/*/streichen' => ['streichen', ['turnierleitung']],
        'kaempfe/*/wiederherstellen' => ['wiederherstellen', ['turnierleitung']],
        'kaempfe/*/zuordnen' => ['zuordnen', ['turnierleitung', 'sprecher']],
        'kaempfe/naechster' => ['naechster', ['turnierleitung', 'sprecher']],
        'kaempfe/*/aufrufen' => ['aufrufen', ['turnierleitung', 'sprecher']],
        'kaempfe/*/zuruecknehmen' => ['zuruecknehmen', ['turnierleitung', 'sprecher']],
        'kaempfe/*/laden' => ['laden', ['matte']],
        'kaempfe/*/loesen' => ['loesen', ['turnierleitung']],
        'kaempfe/*/ergebnis' => ['ergebnis', ['matte']],
        'kaempfe/*/bestaetigen' => ['bestaetigen', ['kampfgericht']],
        'kaempfe/*/berichtigen' => ['berichtigen', ['kampfgericht']],
        'pause/schalten' => ['pause', ['turnierleitung']],
    ];

    /** @param list<string> $zugestimmt Kennungen von Rückfragen, denen die Person zugestimmt hat */
    public function __construct(
        private array $z,
        private int $jetzt,
        private int $gesehen,
        private array $zugestimmt = [],
        private ?string $geraet = null,
        private ?string $nurMatte = null,
    ) {}

    // ---------- Turnier ----------

    public function einstellungen(array $d): array
    {
        $neu = [];
        if (isset($d['name'])) $neu['name'] = self::text($d['name'], 80, 'Name');
        if (isset($d['ort'])) $neu['ort'] = self::text($d['ort'], 80, 'Ort', false);
        if (isset($d['datum'])) $neu['datum'] = self::datum($d['datum']);
        if (isset($d['mindestpause'])) {
            $neu['mindestpause'] = self::zahl($d['mindestpause'], 0, 240);
            if ($neu['mindestpause'] < 20 && $neu['mindestpause'] !== $this->z['turnier']['mindestpause']) {
                $this->fragen('mindestpause_kurz', 'Unter 20 Minuten Regenerationszeit sind nicht regelkonform (Internationale Regeln Art. 23). Zum Testen trotzdem übernehmen?', 'Less than 20 minutes of recovery time breaks the rules (International Rules Art. 23). Apply anyway for testing?');
            }
        }
        return $neu ? [['einstellung_geaendert', $neu]] : [];
    }

    public function altersklasse(array $d): array
    {
        $regeln = $this->z['turnier']['regeln'];
        $id = isset($d['id']) ? $this->finde('altersklassen', $d['id'])['id'] : 'a' . ($this->z['zaehler']['a'] + 1);
        $stil = $d['stil'] ?? '';
        $g = $d['geschlecht'] ?? '';
        if (!isset($regeln['stile'][$stil]) || !in_array($g, ['m', 'w', 'x'], true)) self::ab('eingabe', 'Stilart und Geschlecht wählen.', 'Choose style and gender.');
        $r = $d['regelsatz'] ?? [];
        $satz = ['runden' => self::zahl($r['runden'] ?? 2, 1, 5), 'rundenzeit' => self::zahl($r['rundenzeit'] ?? 120, 10, 600), 'pause' => self::zahl($r['pause'] ?? 30, 0, 300),
            'ueberlegenheit' => self::zahl($r['ueberlegenheit'] ?? 10, 1, 99), 'wertungen' => $regeln['wertungen'], 'gleichstand' => $regeln['gleichstand']];
        $name = self::text($d['name'] ?? '', 40, 'Altersklasse');
        $soll = ($regeln['altersklassen'][$d['vorlage'] ?? $name] ?? null);
        if ($soll) {
            $soll += ['ueberlegenheit' => $regeln['stile'][$stil]['ueberlegenheit']];
            foreach (['runden', 'rundenzeit', 'pause', 'ueberlegenheit'] as $f) {
                if ($satz[$f] !== $soll[$f]) {
                    $this->fragen('nicht_drb', 'Die Kampfzeiten oder die Überlegenheit weichen von den DRB-Regeln ab. Trotzdem übernehmen?', 'Bout times or superiority differ from the DRB rules. Apply anyway?');
                    $satz['abweichung'] = true;
                }
            }
        }
        if ($g === 'x' && empty($soll['gemischt'])) $this->fragen('gemischt', 'Gemischte Starts über der U12 sind nicht DRB-konform (Jugendsportordnung § 3 Abs. 3). Trotzdem übernehmen?', 'Mixed classes above U12 do not comply with DRB rules. Apply anyway?');
        $alt = array_filter($this->z['klassen'], fn($k) => $k['altersklasse'] === $id);
        $gk = [];
        $n = $this->z['zaehler']['g'];
        foreach (array_unique(array_map(fn($x) => self::text($x, 20, 'Gewichtsklasse'), (array)($d['gewichtsklassen'] ?? []))) as $x) {
            $da = array_values(array_filter($alt, fn($k) => $k['name'] === $x))[0]['id'] ?? null;
            $gk[] = ['id' => $da ?? 'g' . ++$n, 'name' => $x];
        }
        if (!$gk) self::ab('eingabe', 'Mindestens eine Gewichtsklasse angeben.', 'Enter at least one weight class.');
        foreach (array_diff(array_keys($alt), array_column($gk, 'id')) as $weg) {
            if (array_filter($this->z['personen'], fn($p) => $p['klasse'] === $weg)) {
                self::ab('klasse_belegt', "In {$alt[$weg]['name']} sind schon Personen gemeldet.", "{$alt[$weg]['name']} already has entries.");
            }
        }
        return [['altersklasse_festgelegt', ['id' => $id, 'name' => $name, 'vorlage' => $d['vorlage'] ?? $name, 'stil' => $stil, 'geschlecht' => $g, 'regelsatz' => $satz, 'gewichtsklassen' => $gk]]];
    }

    public function matte(array $d): array
    {
        $id = $d['id'] ?? 'm' . (count($this->z['matten']) + 1);
        if (isset($d['id'])) $this->finde('matten', $id);
        $aktiv = (bool)($d['aktiv'] ?? true);
        if (!$aktiv && ($k = Planung::kampfAuf($this->z, $id))) self::ab('matte_belegt', "Auf dieser Matte steht noch Kampf {$k['nr']}.", "Bout {$k['nr']} is still on this mat.", 409);
        return [['matte_festgelegt', ['id' => $id, 'name' => self::text($d['name'] ?? '', 30, 'Name'), 'aktiv' => $aktiv]]];
    }

    public function pause(array $d): array
    {
        $m = $d['matte'] ?? null;
        $ist = $m === null ? $this->z['pause'] : $this->finde('matten', $m)['pause'];
        $soll = (bool)($d['an'] ?? false);
        return $ist === $soll ? [] : [[$soll ? 'pause_begonnen' : 'pause_beendet', ['matte' => $m]]];
    }

    // ---------- Personen ----------

    public function melden(array $d): array
    {
        $aus = [];
        $n = $this->z['zaehler']['p'];
        $liste = $d['personen'] ?? [$d];
        if (!is_array($liste) || count($liste) > 200) self::ab('eingabe', 'Höchstens 200 Personen auf einmal.', 'At most 200 people at once.');
        foreach ($liste as $p) $aus[] = ['person_gemeldet', ['id' => 'p' . ++$n] + $this->person((array)$p)];
        return $aus;
    }

    public function einlesen(array $d): array
    {
        return $this->listenplan($d)['ereignisse'];
    }

    /**
     * Teilnahmeliste als CSV. Dient auch der Vorschau, ändert selbst nichts.
     * zuordnung: „gewicht“ = eine Klasse je Gewicht der Liste, fehlende werden angelegt; „vorhanden“ = leichteste vorhandene Klasse, die passt.
     * Wer schon gemeldet ist, wird ergänzt statt doppelt eingetragen.
     */
    public function listenplan(array $d): array
    {
        $zeilen = Liste::lesen(is_string($d['text'] ?? null) ? $d['text'] : '');
        $neu = (array)($d['neu'] ?? []);
        $a = $neu ? null : $this->finde('altersklassen', $d['altersklasse'] ?? '');
        $klassen = $a ? array_values(array_filter($this->z['klassen'], fn($k) => $k['altersklasse'] === $a['id'])) : [];
        $grenzen = [];
        foreach ($klassen as $k) if (($g = Liste::grenze($k['name'])) !== null) $grenzen[(string)$g] ??= $k['id'];
        $vorhanden = $a && ($d['zuordnung'] ?? '') === 'vorhanden';
        $aus = [];
        $neueKlassen = [];
        if (!$vorhanden) {
            // Zwischengewichte zählen zur nächsten vollen Klasse: 25,4 kg gehört in „26 kg“
            $soll = array_unique(array_map(fn($p) => (int)ceil($p['gewicht']), array_filter($zeilen, fn($p) => $p['gewicht'] !== null)));
            sort($soll);
            $neueKlassen = array_values(array_filter($soll, fn($g) => !isset($grenzen[(string)$g])));
            if (!$a && !$soll) self::ab('ohne_gewicht', 'In der Liste steht kein einziges Gewicht. Lege zuerst eine Altersklasse mit Gewichtsklassen an.', 'The list contains no weights. Add an age group with weight classes first.');
        }
        if ($neueKlassen) {
            $n = $this->z['zaehler']['g'];
            $namen = array_map(fn($g) => "$g kg", $neueKlassen);
            if ($a) {
                $gk = array_map(fn($k) => ['id' => $k['id'], 'name' => $k['name']], $klassen);
                foreach ($namen as $x) $gk[] = ['id' => 'g' . ++$n, 'name' => $x];
                usort($gk, fn($x, $y) => (Liste::grenze($x['name']) ?? INF) <=> (Liste::grenze($y['name']) ?? INF));
                $aus[] = ['altersklasse_festgelegt', $a + ['gewichtsklassen' => $gk]];
            } else {
                $satz = $this->z['turnier']['regeln']['altersklassen'][$neu['vorlage'] ?? $neu['name'] ?? ''] ?? self::ab('eingabe', 'Bitte wählen, nach welchen Regeln gerungen wird.', 'Choose which rules apply.');
                $stil = $this->z['turnier']['regeln']['stile'][$neu['stil'] ?? ''] ?? self::ab('eingabe', 'Bitte eine Stilart wählen.', 'Choose a style.');
                $aus = $this->altersklasse(['name' => $neu['name'] ?? '', 'vorlage' => $neu['vorlage'] ?? $neu['name'], 'stil' => $neu['stil'], 'geschlecht' => $neu['geschlecht'] ?? '', 'gewichtsklassen' => $namen,
                    'regelsatz' => (array)($neu['regelsatz'] ?? []) + $satz + ['ueberlegenheit' => $stil['ueberlegenheit']]]);
            }
            foreach ($aus[0][1]['gewichtsklassen'] as $k) { $klassen[] = $k; if (($g = Liste::grenze($k['name'])) !== null) $grenzen[(string)$g] ??= $k['id']; }
        }
        $stufen = array_map(fn($g, $id) => [(string)$g === 'INF' ? INF : (float)$g, $id], array_keys($grenzen), array_values($grenzen));
        usort($stufen, fn($x, $y) => $x[0] <=> $y[0]);
        $passt = function (int|float|null $kg) use ($stufen): ?string {
            if ($kg !== null) foreach ($stufen as [$g, $id]) if ($kg <= $g) return $id;
            return null;
        };
        $name = array_column($klassen, 'name', 'id') + array_column($this->z['klassen'], 'name', 'id');
        $frei = $this->z['personen'];
        $n = $this->z['zaehler']['p'];
        $bericht = [];
        foreach ($zeilen as $p) {
            $h = $p['hinweise'];
            $b = array_diff_key($p, ['hinweise' => 1]);
            if (in_array('doppelt', $h, true)) { $bericht[] = $b + ['was' => 'ausgelassen', 'klasse' => null, 'hinweise' => $h]; continue; }
            $g = $passt($p['gewicht']);
            if ($g === null && $p['gewicht'] !== null) $h[] = 'zu_schwer';
            $da = self::wiederfinden($frei, $p);
            if ($da === null) {
                $aus[] = ['person_gemeldet', ['id' => 'p' . ++$n] + $this->person(['klasse' => null] + $b)];
                // person() kennt nur gespeicherte Klassen, die neue Klasse entsteht erst mit diesem Import
                $aus[count($aus) - 1][1]['klasse'] = $g;
                $bericht[] = $b + ['was' => 'neu', 'klasse' => $g === null ? null : $name[$g], 'hinweise' => $h];
                continue;
            }
            unset($frei[$da['id']]);
            // Nur Bekanntes übernehmen: ein Fragezeichen in der Liste löscht nichts
            $mit = array_filter(['vorname' => $p['vorname'], 'nachname' => $p['nachname'], 'geburtsdatum' => $p['geburtsdatum'], 'gewicht' => $p['gewicht'], 'verein' => $p['verein']], fn($x) => $x !== null && $x !== '' && $x !== '?');
            $anders = array_filter($mit, fn($x, $f) => $x != ($da[$f] ?? null), ARRAY_FILTER_USE_BOTH);
            $wechsel = $g !== null && $g !== $da['klasse'] && ($da['klasse'] === null || isset($anders['gewicht']));
            if ($wechsel && $this->kaempfeVon($da['id'])) { $wechsel = false; $h[] = 'schon_gepaart'; }
            if ($wechsel) $anders += ['klasse' => $g, 'los' => null];
            if ($anders) $aus[] = ['person_geaendert', ['id' => $da['id']] + $anders];
            $k = $wechsel ? $g : $da['klasse'];
            $bericht[] = array_intersect_key($mit + $da, $b) + $b + ['was' => $anders ? 'ergaenzt' : 'gleich', 'klasse' => $k === null ? null : $name[$k], 'hinweise' => $h];
        }
        return ['ereignisse' => $aus, 'zeilen' => $bericht, 'neue_klassen' => array_map(fn($g) => "$g kg", $neueKlassen)];
    }

    /** Dieselbe Person: gleicher Vorname und gleiches Geburtsdatum, der Nachname darf auf einer Seite noch fehlen. */
    private static function wiederfinden(array $personen, array $p): ?array
    {
        $gleich = fn(string $a, string $b) => mb_strtolower($a) === mb_strtolower($b);
        foreach ([false, true] as $locker) {
            foreach ($personen as $x) {
                if (!$gleich($x['vorname'], $p['vorname'])) continue;
                $dx = $x['geburtsdatum'] ?? null;
                if ($gleich($x['nachname'], $p['nachname']) && $p['nachname'] !== '?' && ($dx === $p['geburtsdatum'] || ($locker && ($dx === null || $p['geburtsdatum'] === null)))) return $x;
                if ($locker && $dx !== null && $dx === $p['geburtsdatum'] && ($x['nachname'] === '?' || $p['nachname'] === '?')) return $x;
            }
        }
        return null;
    }

    public function personAendern(array $d, string $id): array
    {
        $p = $this->frisch('personen', $id);
        $neu = $this->person($d + $p);
        if ($neu['klasse'] !== $p['klasse'] && $this->kaempfeVon($id)) {
            self::ab('schon_gepaart', 'Die Person ist schon gepaart. Streiche zuerst ihre Kämpfe oder lose die Klasse neu aus.', 'This person is already paired. Remove their bouts first or redraw the class.', 409);
        }
        return [['person_geaendert', ['id' => $id] + $neu + ($neu['klasse'] !== $p['klasse'] ? ['los' => null] : [])]];
    }

    public function personLoeschen(array $d, string $id): array
    {
        $this->frisch('personen', $id);
        // Auch gestrichene Kämpfe zeigen den Namen, deshalb zählt hier jeder Kampf
        if (array_filter($this->z['kaempfe'], fn($k) => in_array($id, [$k['rot'], $k['blau']], true))) {
            self::ab('schon_gepaart', 'Die Person hat Kämpfe. Nutze stattdessen „Scheidet aus“.', 'This person has bouts. Use "Withdraw" instead.', 409);
        }
        return [['person_geloescht', ['id' => $id]]];
    }

    /** Verletzt oder nicht angetreten: Gegner*innen gewinnen kampflos. Disqualifiziert: offene Kämpfe entfallen. */
    public function ausscheiden(array $d, string $id): array
    {
        $p = $this->frisch('personen', $id);
        $s = $d['status'] ?? '';
        if (!in_array($s, ['verletzt', 'nicht_angetreten', 'disqualifiziert'], true)) self::ab('eingabe', 'Bitte einen Grund wählen.', 'Choose a reason.');
        if ($p['status'] !== 'aktiv') self::ab('ausgeschieden', 'Die Person ist schon ausgeschieden.', 'Already withdrawn.', 409);
        $aus = [['person_ausgeschieden', ['person' => $id, 'status' => $s]]];
        foreach ($this->kaempfeVon($id) as $k) {
            if (in_array($k['status'], Planung::BELEGT, true)) self::ab('beschaeftigt', "Kampf {$k['nr']} läuft oder ist aufgerufen. Bitte erst abschließen oder zurücknehmen.", "Bout {$k['nr']} is running or called. Finish it or take it back first.", 409);
            if ($k['status'] !== 'geplant') continue;
            if ($s === 'disqualifiziert' || !$k['zaehlt']) { $aus[] = ['kampf_gestrichen', ['kampf' => $k['id'], 'grund' => $s]]; continue; }
            $sieger = $k['rot'] === $id ? 'blau' : 'rot';
            $aus[] = ['kampf_kampflos', ['kampf' => $k['id'], 'ergebnis' => $this->fertig($s === 'verletzt' ? 'VIN' : 'VFO', $sieger, 0, 0)]];
        }
        return $aus;
    }

    // ---------- Auslosung und Paarung ----------

    public function auslosen(array $d, string $g): array
    {
        $kl = $this->frisch('klassen', $g);
        foreach ($this->z['kaempfe'] as $k) {
            if ($k['klasse'] === $g && !in_array($k['status'], ['geplant', 'gestrichen'], true)) self::ab('klasse_laeuft', 'In dieser Klasse wurde schon gerungen oder aufgerufen. Neue Personen kannst du von Hand paaren.', 'This class has already started. New people can be paired by hand.', 409);
        }
        if ($kl['ausgelost']) $this->fragen('neu_auslosen', 'Die Klasse ist schon ausgelost. Alle Paarungen verwerfen und neu auslosen?', 'This class is already drawn. Discard all pairings and draw again?');
        $lose = array_keys(array_filter($this->z['personen'], fn($p) => $p['klasse'] === $g && $p['status'] === 'aktiv'));
        if (count($lose) < 2) self::ab('zu_wenige', 'Zum Auslosen braucht es mindestens zwei Personen.', 'At least two people are needed for a draw.');
        $max = $this->z['turnier']['regeln']['nordisch_hoechstens'];
        if (count($lose) > $max) $this->fragen('ueber_nordisch', "Ab " . ($max + 1) . " Personen sehen die Regeln Pools vor, der Prototyp kann nur „jede gegen jeden“. Trotzdem so auslosen?", 'From ' . ($max + 1) . ' people the rules require pools, the prototype only supports round robin. Draw anyway?');
        for ($i = count($lose) - 1; $i > 0; $i--) { $j = random_int(0, $i); [$lose[$i], $lose[$j]] = [$lose[$j], $lose[$i]]; }
        $n = $this->z['zaehler']['k'];
        $neu = [];
        foreach (Auslosung::nordisch($lose) as $p) $neu[] = ['id' => 'k' . ++$n, 'nr' => $n] + $p;
        // Durchgang für Durchgang einsortieren, von Hand Gesetztes behält seinen Platz
        $weg = array_keys(array_filter($this->z['kaempfe'], fn($k) => $k['klasse'] === $g));
        $r = array_values(array_diff($this->z['reihenfolge'], $weg));
        $runde = array_column($neu, 'runde', 'id');
        foreach ($neu as $k) {
            $i = 0;
            foreach ($r as $pos => $id) {
                $x = $this->z['kaempfe'][$id] ?? null;
                if (($runde[$id] ?? $x['runde']) <= $k['runde'] || ($x && $x['status'] !== 'geplant')) $i = $pos + 1;
            }
            array_splice($r, $i, 0, [$k['id']]);
        }
        return [['ausgelost', ['klasse' => $g, 'lose' => $lose, 'kaempfe' => $neu, 'reihenfolge' => $r]]];
    }

    public function paaren(array $d): array
    {
        [$rot, $blau, $klasse, $zaehlt] = $this->paar($d, null);
        $n = $this->z['zaehler']['k'] + 1;
        $matte = $d['matte'] ?? null;
        if ($matte !== null) $this->finde('matten', $matte);
        if (isset($d['vor'])) $this->finde('kaempfe', $d['vor']);
        return [['paarung_gesetzt', ['id' => "k$n", 'nr' => $n, 'klasse' => $klasse, 'runde' => self::zahl($d['runde'] ?? 1, 1, 20), 'rot' => $rot, 'blau' => $blau,
            'zaehlt' => $zaehlt, 'matte' => $matte, 'von_hand' => true, 'vor' => $d['vor'] ?? null]]];
    }

    public function umpaaren(array $d, string $id): array
    {
        $k = $this->geplant($id);
        [$rot, $blau, $klasse, $zaehlt] = $this->paar($d + ['zaehlt' => $k['zaehlt']], $id);
        return [['paarung_geaendert', ['kampf' => $id, 'rot' => $rot, 'blau' => $blau, 'klasse' => $klasse, 'zaehlt' => $zaehlt, 'runde' => self::zahl($d['runde'] ?? $k['runde'], 1, 20)]]];
    }

    private function paar(array $d, ?string $ausser): array
    {
        $r = $this->finde('personen', $d['rot'] ?? '');
        $b = $this->finde('personen', $d['blau'] ?? '');
        if ($r['id'] === $b['id']) self::ab('gleiche_person', 'Rot und Blau müssen verschiedene Personen sein.', 'Red and blue must be different people.');
        foreach ([$r, $b] as $p) if ($p['status'] !== 'aktiv') self::ab('ausgeschieden', "{$p['vorname']} {$p['nachname']} ist ausgeschieden.", "{$p['vorname']} {$p['nachname']} has withdrawn.");
        foreach ([$r, $b] as $p) if ($p['klasse'] === null) self::ab('ohne_klasse', "{$p['vorname']} {$p['nachname']} hat noch keine Gewichtsklasse.", "{$p['vorname']} {$p['nachname']} has no weight class yet.");
        $gleich = $r['klasse'] === $b['klasse'];
        $zaehlt = (bool)($d['zaehlt'] ?? true);
        if ($zaehlt && !$gleich) self::ab('andere_klasse', 'Beide sind in verschiedenen Klassen. Das geht nur als Freundschaftskampf ohne Wertung.', 'They are in different classes. This only works as a friendly bout.');
        if ($zaehlt) {
            foreach ($this->z['kaempfe'] as $x) {
                if ($x['id'] === $ausser || !$x['zaehlt'] || $x['status'] === 'gestrichen') continue;
                if (array_diff([$x['rot'], $x['blau']], [$r['id'], $b['id']])) continue;
                if (count(array_filter($this->z['personen'], fn($p) => $p['klasse'] === $r['klasse'])) > 2) {
                    $this->fragen('doppelt', "Diese beiden haben schon den Wertungskampf {$x['nr']}. Beide Kämpfe würden zählen. Trotzdem paaren?", "These two already have scoring bout {$x['nr']}. Both would count. Pair anyway?");
                }
                break;
            }
        }
        return [$r['id'], $b['id'], $zaehlt ? $r['klasse'] : null, $zaehlt];
    }

    // ---------- Ablauf ----------

    /** Umsortieren und auf eine andere Matte legen. „vor“ = Kampf, vor dem er stehen soll, null = ans Ende. */
    public function verschieben(array $d, string $id): array
    {
        $this->geplant($id);
        $aus = ['kampf' => $id];
        if (array_key_exists('vor', $d)) {
            if ($d['vor'] !== null) $this->finde('kaempfe', $d['vor']);
            if ($d['vor'] === $id) return [];
            $aus['vor'] = $d['vor'];
        }
        if (array_key_exists('matte', $d)) {
            if ($d['matte'] !== null) $this->finde('matten', $d['matte']);
            $aus['matte'] = $d['matte'];
        }
        return count($aus) > 1 ? [['kampf_verschoben', $aus]] : [];
    }

    public function streichen(array $d, string $id): array
    {
        $this->geplant($id);
        return [['kampf_gestrichen', ['kampf' => $id, 'grund' => self::text($d['grund'] ?? '', 200, 'Grund', false)]]];
    }

    public function wiederherstellen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'gestrichen') self::ab('status', 'Der Kampf ist nicht gestrichen.', 'This bout is not removed.', 409);
        foreach (['rot', 'blau'] as $f) if ($this->z['personen'][$k[$f]]['status'] !== 'aktiv') self::ab('ausgeschieden', 'Eine der beiden Personen ist ausgeschieden.', 'One of the two has withdrawn.');
        return [['kampf_wiederhergestellt', ['kampf' => $id]]];
    }

    public function naechster(array $d): array
    {
        $n = Planung::naechster($this->z, $this->jetzt);
        if (!$n) self::ab('kein_naechster', 'Gerade kann kein Kampf starten: keine Matte frei, Matte in Pause, Regenerationszeit läuft oder Vorrunde offen.', 'No bout can start right now: no free mat, mat on a break, recovery time, or an earlier round is open.', 409);
        // Die Person hat eine Vorschau gesehen. Passt sie nicht mehr, wird neu gezeigt statt überrascht.
        if (isset($d['kampf']) && ($d['kampf'] !== $n['kampf'] || ($d['matte'] ?? $n['matte']) !== $n['matte'])) self::ab('veraltet', 'Inzwischen ist ein anderer Kampf an der Reihe. Bitte noch einmal ansehen.', 'Another bout is next now. Please check again.', 409);
        return $this->zuordnen(['matte' => $n['matte']], $n['kampf']);
    }

    public function zuordnen(array $d, string $id): array
    {
        $k = $this->geplant($id);
        $m = $this->finde('matten', $d['matte'] ?? '');
        if (!$m['aktiv']) self::ab('matte_aus', "{$m['name']} ist abgeschaltet.", "{$m['name']} is switched off.");
        if ($m['pause'] || $this->z['pause']) self::ab('pause', "{$m['name']} hat Pause.", "{$m['name']} is on a break.");
        if ($x = Planung::kampfAuf($this->z, $m['id'])) self::ab('matte_belegt', "Auf {$m['name']} steht schon Kampf {$x['nr']}.", "Bout {$x['nr']} is already on {$m['name']}.", 409);
        if ($h = Planung::hindernis($this->z, $k, $this->jetzt)) throw $h;
        if (Planung::vorrundeOffen($this->z, $k)) $this->fragen('vorrunde', 'In dieser Klasse ist eine frühere Runde noch nicht fertig. Trotzdem aufrufen?', 'An earlier round of this class is not finished. Call anyway?');
        return [['kampf_aufgerufen', ['kampf' => $id, 'matte' => $m['id'], 'aufruf' => 1]]];
    }

    public function aufrufen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'aufgerufen') self::ab('status', 'Der Kampf ist nicht aufgerufen.', 'This bout has not been called.', 409);
        if ($k['aufruf'] >= 3) self::ab('aufrufe', 'Es wurde schon dreimal aufgerufen.', 'It has already been called three times.');
        return [['kampf_aufgerufen', ['kampf' => $id, 'matte' => $k['matte'], 'aufruf' => $k['aufruf'] + 1]]];
    }

    public function zuruecknehmen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'aufgerufen') self::ab('status', 'Die Matte hat den Kampf schon geladen, er lässt sich nicht mehr zurücknehmen.', 'The mat has already loaded this bout.', 409);
        return [['zuordnung_zurueckgenommen', ['kampf' => $id]]];
    }

    // ---------- Matte ----------

    public function laden(array $d, string $id): array
    {
        $k = $this->finde('kaempfe', $id);
        $this->eigeneMatte($k);
        if ($k['status'] !== 'aufgerufen') self::ab('status', 'Der Kampf ist nicht mehr für diese Matte aufgerufen.', 'This bout is no longer called for this mat.', 409);
        if ($this->z['pause'] || $this->z['matten'][$k['matte']]['pause']) self::ab('pause', 'Die Matte hat Pause.', 'This mat is on a break.');
        $l = (string)($d['ladung'] ?? '');
        if (!preg_match('/^[\w-]{8,64}$/', $l)) self::ab('eingabe', 'Kennung fehlt.', 'Missing id.');
        return [['kampf_geladen', ['kampf' => $id, 'ladung' => $l, 'geraet' => $this->geraet]]];
    }

    /** Falls der Laptop an der Matte ausfällt: der Kampf kann auf einem anderen Gerät neu geladen werden. */
    public function loesen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'laeuft') self::ab('status', 'Der Kampf läuft nicht.', 'This bout is not running.', 409);
        $this->fragen('loesen', 'Nur wenn das Gerät an der Matte ausgefallen ist: Der Kampf beginnt auf einem anderen Gerät von vorn. Fortfahren?', 'Only if the mat device failed: the bout starts over on another device. Continue?');
        return [['ladung_aufgehoben', ['kampf' => $id]]];
    }

    public function ergebnis(array $d, string $id): array
    {
        $k = $this->finde('kaempfe', $id);
        $this->eigeneMatte($k);
        if ($k['status'] !== 'laeuft' || $k['ladung'] !== ($d['ladung'] ?? null)) self::ab('ladung', 'Dieser Kampf wurde inzwischen auf einem anderen Gerät geladen oder abgeschlossen.', 'This bout was loaded or finished on another device.', 409);
        $satz = $this->regelsatz($k);
        $verlauf = $this->verlauf($d['verlauf'] ?? [], $satz);
        $a = Wertung::auswerten($verlauf, $satz);
        [$art, $sieger] = $this->siegart($d);
        $e = $this->fertig($art, $sieger, $a['rot'], $a['blau']) + ['verlauf' => $verlauf, 'kampfzeit' => self::zahl($d['kampfzeit'] ?? 0, 0, 36000),
            'grund' => $a['grund'], 'verwarnungen' => $a['verwarnungen'], 'hinweise' => Wertung::hinweise($a, $art, $sieger)];
        // Die Matte nennt, wie lange die Siegerklärung her ist. So stört eine falsch gestellte Uhr die Regenerationszeit nicht.
        $beendet = max($k['aufgerufen_um'], $this->jetzt - self::zahl($d['alter_ms'] ?? 0, 0, 86400000));
        return [['kampf_uebertragen', ['kampf' => $id, 'ergebnis' => $e, 'beendet' => $beendet]]];
    }

    // ---------- Kampfgericht ----------

    public function bestaetigen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'uebertragen') self::ab('status', 'Hier gibt es nichts zu bestätigen.', 'Nothing to confirm here.', 409);
        $aus = [['kampf_bestaetigt', ['kampf' => $id, 'weg' => 'button']]];
        // Best of Three: Bei 1:1 kommt der dritte Kampf dazu
        if ($k['zaehlt'] && $k['klasse']) {
            $alle = array_filter($this->z['kaempfe'], fn($x) => $x['klasse'] === $k['klasse'] && $x['zaehlt'] && $x['status'] !== 'gestrichen');
            $in = array_filter($this->z['personen'], fn($p) => $p['klasse'] === $k['klasse'] && $p['los'] !== null);
            $fertig = array_filter($alle, fn($x) => $x['id'] === $id || $x['status'] === 'bestaetigt');
            if (count($in) === 2 && count($alle) === 2 && count($fertig) === 2) {
                $s = array_values(array_map(fn($x) => $x['ergebnis']['sieger'] ? $x[$x['ergebnis']['sieger']] : null, $fertig));
                $aktiv = !array_filter($in, fn($p) => $p['status'] !== 'aktiv');
                if ($aktiv && $s[0] && $s[1] && $s[0] !== $s[1]) {
                    $n = $this->z['zaehler']['k'] + 1;
                    $aus[] = ['paarung_gesetzt', ['id' => "k$n", 'nr' => $n, 'klasse' => $k['klasse'], 'runde' => 3, 'rot' => $k['blau'], 'blau' => $k['rot'], 'zaehlt' => true, 'matte' => null, 'von_hand' => false, 'vor' => null]];
                }
            }
        }
        return $aus;
    }

    /** Nur Übertragungsfehler. Muss danach neu bestätigt werden. */
    public function berichtigen(array $d, string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if (!in_array($k['status'], ['uebertragen', 'bestaetigt'], true)) self::ab('status', 'Der Kampf hat noch kein Ergebnis.', 'This bout has no result yet.', 409);
        if (($k['weg'] ?? '') === 'kampflos') self::ab('status', 'Ein kampfloser Sieg lässt sich nicht berichtigen.', 'A walkover cannot be corrected.', 409);
        [$art, $sieger] = $this->siegart($d);
        $e = $this->fertig($art, $sieger, self::zahl($d['rot'] ?? 0, 0, 99), self::zahl($d['blau'] ?? 0, 0, 99)) + ['hinweise' => []];
        return [['uebertragung_berichtigt', ['kampf' => $id, 'ergebnis' => $e, 'grund' => self::text($d['grund'] ?? '', 200, 'Grund')]]];
    }

    // ---------- Hilfen ----------

    public function regelsatz(array $k): array
    {
        $g = $k['klasse'] ?? $this->z['personen'][$k['rot']]['klasse'];
        return $this->z['altersklassen'][$this->z['klassen'][$g]['altersklasse']]['regelsatz'];
    }

    private function siegart(array $d): array
    {
        $s = $this->z['turnier']['regeln']['siegarten'][$d['siegart'] ?? ''] ?? null;
        if (!$s) self::ab('eingabe', 'Bitte die Siegart wählen.', 'Choose the type of victory.');
        $sieger = $d['sieger'] ?? null;
        if (!empty($s['beide'])) return [$d['siegart'], null];
        if (!in_array($sieger, ['rot', 'blau'], true)) self::ab('eingabe', 'Bitte Rot oder Blau als Sieger wählen.', 'Choose red or blue as winner.');
        return [$d['siegart'], $sieger];
    }

    private function fertig(string $art, ?string $sieger, int $rot, int $blau): array
    {
        return ['siegart' => $art, 'kuerzel' => Wertung::kuerzel($art, $sieger, $rot, $blau), 'sieger' => $sieger, 'rot' => $rot, 'blau' => $blau,
            'pp' => Wertung::platzierungspunkte($this->z['turnier']['regeln']['siegarten'], $art, $sieger, $rot, $blau)];
    }

    private function verlauf(mixed $v, array $satz): array
    {
        if (!is_array($v) || count($v) > 500) self::ab('eingabe', 'Der Kampfverlauf ist unlesbar.', 'The bout log is unreadable.');
        $aus = [];
        foreach ($v as $e) {
            $art = $e['art'] ?? '';
            if (!in_array($art, ['punkte', 'verwarnung', 'passiv'], true) || !in_array($e['ecke'] ?? '', ['rot', 'blau'], true)
                || ($art === 'punkte' && !in_array($e['wert'] ?? null, $satz['wertungen'], true))) self::ab('eingabe', 'Der Kampfverlauf enthält einen unbekannten Eintrag.', 'The bout log contains an unknown entry.');
            $x = ['art' => $art, 'ecke' => $e['ecke'], 'runde' => self::zahl($e['runde'] ?? 1, 1, 9), 'rest' => self::zahl($e['rest'] ?? 0, 0, 36000)];
            if ($art === 'punkte') $x['wert'] = $e['wert'];
            if (!empty($e['gestrichen'])) $x += ['gestrichen' => true, 'kommentar' => self::text($e['kommentar'] ?? '', 200, 'Kommentar', false)];
            $aus[] = $x;
        }
        return $aus;
    }

    private function person(array $d): array
    {
        // Ohne Klasse: gemeldet, aber noch nicht zugeteilt, etwa weil das Gewicht fehlt
        $g = ($d['klasse'] ?? '') === '' ? ['id' => null] : $this->finde('klassen', $d['klasse']);
        $sex = $d['geschlecht'] ?? '';
        if (!in_array($sex, ['m', 'w', 'd', ''], true)) self::ab('eingabe', 'Unbekanntes Geschlecht.', 'Unknown gender.');
        return ['vorname' => self::text($d['vorname'] ?? '', 40, 'Vorname'), 'nachname' => self::text($d['nachname'] ?? '', 40, 'Nachname'),
            'verein' => self::text($d['verein'] ?? '', 60, 'Verein', false), 'geschlecht' => $sex, 'klasse' => $g['id'],
            'geburtsdatum' => ($d['geburtsdatum'] ?? '') === '' ? null : self::datum($d['geburtsdatum']), 'gewicht' => self::gewicht($d['gewicht'] ?? null)];
    }

    private static function gewicht(mixed $x): int|float|null
    {
        if ($x === null || $x === '') return null;
        $x = is_scalar($x) ? str_replace(',', '.', trim((string)$x)) : '';
        if (!is_numeric($x) || $x < 10 || $x > 300) self::ab('gewicht', 'Das Gewicht muss zwischen 10 und 300 kg liegen oder leer bleiben.', 'Weight must be between 10 and 300 kg or empty.');
        return round((float)$x, 1) + 0;
    }

    private function kaempfeVon(string $p): array
    {
        return array_filter($this->z['kaempfe'], fn($k) => $k['status'] !== 'gestrichen' && in_array($p, [$k['rot'], $k['blau']], true));
    }

    private function eigeneMatte(array $k): void
    {
        if ($this->nurMatte !== null && $k['matte'] !== $this->nurMatte) self::ab('andere_matte', 'Dieses Gerät ist für eine andere Matte angemeldet.', 'This device is signed in for another mat.', 403);
    }

    private function geplant(string $id): array
    {
        $k = $this->frisch('kaempfe', $id);
        if ($k['status'] !== 'geplant') self::ab('nicht_geplant', "Kampf {$k['nr']} ist schon aufgerufen, gerungen oder gestrichen und lässt sich nicht mehr ändern.", "Bout {$k['nr']} is already called, finished or removed.", 409);
        return $k;
    }

    private function finde(string $art, mixed $id): array
    {
        return (is_string($id) ? $this->z[$art][$id] ?? null : null) ?? self::ab('unbekannt', 'Der Eintrag existiert nicht (mehr).', 'This entry does not exist (any more).', 404);
    }

    /** Abgelehnt wird nur, wenn sich genau dieser Eintrag seit der Anzeige geändert hat. */
    private function frisch(string $art, string $id): array
    {
        $x = $this->finde($art, $id);
        if ($x['v'] > $this->gesehen) self::ab('veraltet', 'Jemand war schneller und hat diesen Eintrag gerade geändert. Bitte noch einmal ansehen.', 'Someone else just changed this entry. Please check again.', 409);
        return $x;
    }

    private function fragen(string $kennung, string $de, string $en): void
    {
        if (!in_array($kennung, $this->zugestimmt, true)) throw new Ablehnung($kennung, $de, $en, 409, true);
    }

    public static function ab(string $kennung, string $de, string $en, int $http = 422): never
    {
        throw new Ablehnung($kennung, $de, $en, $http);
    }

    public static function text(mixed $t, int $max, string $feld, bool $pflicht = true): string
    {
        $t = is_scalar($t) ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$t) ?? '') : '';
        if ($pflicht && $t === '') self::ab('pflichtfeld', "$feld fehlt.", "$feld is missing.");
        if (mb_strlen($t) > $max) self::ab('zu_lang', "$feld ist zu lang (höchstens $max Zeichen).", "$feld is too long (max $max characters).");
        return $t;
    }

    public static function zahl(mixed $x, int $von, int $bis): int
    {
        $n = filter_var($x, FILTER_VALIDATE_INT);
        if ($n === false && is_float($x)) $n = (int)round($x);
        if ($n === false || $n < $von || $n > $bis) self::ab('zahl', "Bitte eine Zahl von $von bis $bis eingeben.", "Enter a number from $von to $bis.");
        return $n;
    }

    public static function datum(mixed $d): string
    {
        $x = is_string($d) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $d) : false;
        if (!$x || $x->format('Y-m-d') !== $d) self::ab('datum', 'Das Datum ist ungültig.', 'Invalid date.');
        return $d;
    }
}
