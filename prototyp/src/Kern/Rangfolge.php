<?php
declare(strict_types=1);
namespace Vits\Kern;

/**
 * Platzierung im nordischen Turnier nach der Amtlichen Mitteilung zum Poolsystem (Stand 19.11.2025, S. 3):
 * erst Siege. Sind nach einem Kriterium genau zwei gleich, zählt der direkte Vergleich,
 * bei mehr als zwei das nächste Kriterium für alle.
 */
final class Rangfolge
{
    /**
     * @param array<string,array{los?:?int,status?:string}> $personen Personen der Klasse
     * @param list<array<string,mixed>> $kaempfe bestätigte Wertungskämpfe der Klasse
     * @return list<array<string,mixed>>
     */
    public static function nordisch(array $personen, array $kaempfe, array $kriterien): array
    {
        // Nichtangetretene und Disqualifizierte werden nicht platziert.
        // Bei Disqualifikation zählen nur die Kämpfe der Verbleibenden untereinander.
        $ohne = array_filter($personen, fn($p) => in_array($p['status'] ?? '', ['disqualifiziert', 'nicht_angetreten'], true));
        $dsq = array_filter($personen, fn($p) => ($p['status'] ?? '') === 'disqualifiziert');
        $kaempfe = array_filter($kaempfe, fn($k) => !isset($dsq[$k['rot']]) && !isset($dsq[$k['blau']]));
        $z = [];
        foreach ($personen as $id => $p) {
            $z[$id] = ['person' => (string)$id, 'siege' => 0, 'kaempfe' => 0, 'platzierungspunkte' => 0, 'schultersiege' => 0,
                'ueberlegenheitssiege' => 0, 'technische_punkte' => 0, 'abgegebene_punkte' => 0, 'los' => $p['los'] ?? PHP_INT_MAX];
        }
        foreach ($kaempfe as $k) {
            $e = $k['ergebnis'];
            foreach (['rot' => 'blau', 'blau' => 'rot'] as $ich => $er) {
                $id = $k[$ich];
                if (!isset($z[$id])) continue;
                $z[$id]['kaempfe']++;
                $z[$id]['platzierungspunkte'] += $e['pp'][$ich];
                $z[$id]['technische_punkte'] += $e[$ich];
                $z[$id]['abgegebene_punkte'] += $e[$er];
                if ($e['sieger'] === $ich) {
                    $z[$id]['siege']++;
                    if ($e['siegart'] === 'VFA') $z[$id]['schultersiege']++;
                    if ($e['siegart'] === 'VSU') $z[$id]['ueberlegenheitssiege']++;
                }
            }
        }
        $werten = array_diff_key($z, $ohne);
        $aus = [];
        $platz = 1;
        foreach (self::ordnen(array_values($werten), $kriterien, $kaempfe) as $r) $aus[] = ['platz' => $platz++] + $r;
        foreach (array_intersect_key($z, $ohne) as $r) $aus[] = ['platz' => null, 'durch' => $personen[$r['person']]['status']] + $r;
        return $aus;
    }

    private static function ordnen(array $gruppe, array $kriterien, array $kaempfe, string $durch = ''): array
    {
        if (count($gruppe) < 2) return array_map(fn($g) => $g + ['durch' => $durch], $gruppe);
        if (count($gruppe) === 2 && $durch !== '') {
            $d = self::direkt($gruppe[0]['person'], $gruppe[1]['person'], $kaempfe);
            if ($d) return array_map(fn($g) => $g + ['durch' => 'direkter_vergleich'], $d > 0 ? $gruppe : array_reverse($gruppe));
        }
        if (!$kriterien) return array_map(fn($g) => $g + ['durch' => $durch], $gruppe);
        $k = array_shift($kriterien);
        $klein = in_array($k, ['abgegebene_punkte', 'los'], true); // hier ist weniger besser
        $nach = [];
        foreach ($gruppe as $g) $nach[$g[$k]][] = $g;
        $klein ? ksort($nach) : krsort($nach);
        $aus = [];
        foreach ($nach as $teil) array_push($aus, ...self::ordnen($teil, $kriterien, $kaempfe, count($nach) > 1 || $durch === '' ? $k : $durch));
        return $aus;
    }

    private static function direkt(string $a, string $b, array $kaempfe): int
    {
        $s = 0;
        foreach ($kaempfe as $k) {
            if (!in_array($a, [$k['rot'], $k['blau']], true) || !in_array($b, [$k['rot'], $k['blau']], true)) continue;
            if ($sieger = $k['ergebnis']['sieger']) $s += $k[$sieger] === $a ? 1 : -1;
        }
        return $s;
    }
}
