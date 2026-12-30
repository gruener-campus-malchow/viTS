<?php
declare(strict_types=1);
namespace Vits\Kern;

/** Was darf wann auf welche Matte? Die Mindestpause und laufende Kämpfe sind harte Grenzen. */
final class Planung
{
    public const BELEGT = ['aufgerufen', 'laeuft'];

    public static function freiAb(array $z, string $person): int
    {
        $e = $z['personen'][$person]['letztes_ende'] ?? null;
        return $e === null ? 0 : $e + (int)$z['turnier']['mindestpause'] * 60000;
    }

    public static function kampfAuf(array $z, string $matte): ?array
    {
        foreach ($z['kaempfe'] as $k) if ($k['matte'] === $matte && in_array($k['status'], self::BELEGT, true)) return $k;
        return null;
    }

    /** Harte Hindernisse der beiden Personen, ohne Blick auf die Matte. */
    public static function hindernis(array $z, array $k, int $jetzt): ?Ablehnung
    {
        foreach (['rot', 'blau'] as $f) {
            $p = $z['personen'][$k[$f]];
            $n = $p['vorname'] . ' ' . $p['nachname'];
            if ($p['status'] !== 'aktiv') return new Ablehnung('ausgeschieden', "$n ist ausgeschieden.", "$n has withdrawn.");
            foreach ($z['kaempfe'] as $x) {
                if ($x['id'] !== $k['id'] && in_array($x['status'], self::BELEGT, true) && in_array($p['id'], [$x['rot'], $x['blau']], true)) {
                    return new Ablehnung('beschaeftigt', "$n steht gerade in Kampf {$x['nr']}.", "$n is currently in bout {$x['nr']}.", 409);
                }
            }
            $rest = self::freiAb($z, $p['id']) - $jetzt;
            if ($rest > 0) {
                $m = sprintf('%d:%02d', intdiv((int)ceil($rest / 1000), 60), (int)ceil($rest / 1000) % 60);
                return new Ablehnung('mindestpause', "$n hat noch $m Minuten Pause. Die Mindestpause lässt sich nicht übergehen.", "$n still has $m minutes of rest. The minimum rest cannot be skipped.");
            }
        }
        return null;
    }

    public static function vorrundeOffen(array $z, array $k): bool
    {
        if (!$k['zaehlt']) return false;
        foreach ($z['kaempfe'] as $x) {
            if ($x['klasse'] === $k['klasse'] && $x['zaehlt'] && $x['runde'] < $k['runde'] && in_array($x['status'], ['geplant', ...self::BELEGT], true)) return true;
        }
        return false;
    }

    /** @return list<string> freie Matten, die am längsten freie zuerst */
    public static function freieMatten(array $z): array
    {
        $m = array_filter($z['matten'], fn($m) => $m['aktiv'] && !$m['pause'] && !$z['pause'] && !self::kampfAuf($z, $m['id']));
        uasort($m, fn($a, $b) => $a['frei_seit'] <=> $b['frei_seit'] ?: strnatcmp($a['id'], $b['id']));
        return array_keys($m);
    }

    /** @return ?array{kampf:string,matte:string} der erste startbare Kampf im Ablauf */
    public static function naechster(array $z, int $jetzt): ?array
    {
        $frei = self::freieMatten($z);
        if (!$frei) return null;
        foreach ($z['reihenfolge'] as $id) {
            $k = $z['kaempfe'][$id] ?? null;
            if (!$k || $k['status'] !== 'geplant') continue;
            $m = $k['matte'] === null ? $frei[0] : (in_array($k['matte'], $frei, true) ? $k['matte'] : null);
            if ($m === null || self::vorrundeOffen($z, $k) || self::hindernis($z, $k, $jetzt)) continue;
            return ['kampf' => $id, 'matte' => $m];
        }
        return null;
    }

    /** Platzierung je Gewichtsklasse, dazu ob noch Kämpfe offen sind. */
    public static function ranglisten(array $z): array
    {
        $aus = [];
        foreach ($z['klassen'] as $g => $_) {
            $personen = array_filter($z['personen'], fn($p) => $p['klasse'] === $g);
            $kaempfe = array_filter($z['kaempfe'], fn($k) => $k['klasse'] === $g && $k['zaehlt'] && $k['status'] !== 'gestrichen');
            $fertig = array_values(array_filter($kaempfe, fn($k) => $k['status'] === 'bestaetigt'));
            if (!$kaempfe) continue;
            $aus[$g] = ['offen' => count($kaempfe) - count($fertig),
                'plaetze' => Rangfolge::nordisch($personen, $fertig, $z['turnier']['regeln']['rangkriterien_nordisch'])];
        }
        return $aus;
    }
}
