<?php
declare(strict_types=1);
namespace Vits\Kern;

/** Rechnet aus dem Verlauf eines Kampfes Punkte, Führung und Platzierungspunkte. Gleiche Regeln wie public/kern.js. */
final class Wertung
{
    /**
     * @param list<array<string,mixed>> $verlauf
     * @return array{rot:int,blau:int,verwarnungen:array{rot:int,blau:int},fuehrt:?string,grund:?string,ueberlegen:?string}
     */
    public static function auswerten(array $verlauf, array $regelsatz): array
    {
        $gueltig = array_values(array_filter($verlauf, fn($e) => empty($e['gestrichen'])));
        $p = ['rot' => 0, 'blau' => 0];
        $v = ['rot' => 0, 'blau' => 0];
        $hoehe = ['rot' => [], 'blau' => []];
        $letzte = null;
        foreach ($gueltig as $e) {
            $ecke = $e['ecke'] ?? '';
            if (!isset($p[$ecke])) continue;
            if ($e['art'] === 'punkte') {
                $p[$ecke] += (int)$e['wert'];
                $hoehe[$ecke][] = (int)$e['wert'];
                $letzte = $ecke;
            } elseif ($e['art'] === 'verwarnung') {
                $v[$ecke]++;
            }
        }
        [$fuehrt, $grund] = [null, null];
        if ($p['rot'] !== $p['blau']) {
            [$fuehrt, $grund] = [$p['rot'] > $p['blau'] ? 'rot' : 'blau', 'punkte'];
        } else {
            foreach ($regelsatz['gleichstand'] ?? [] as $k) {
                $x = match ($k) {
                    'hoechste_wertungen' => self::hoehere($hoehe['rot'], $hoehe['blau']),
                    'wenigste_verwarnungen' => $v['blau'] <=> $v['rot'],
                    'letzte_wertung' => $letzte === null ? 0 : ($letzte === 'rot' ? 1 : -1),
                    default => 0,
                };
                if ($x) { [$fuehrt, $grund] = [$x > 0 ? 'rot' : 'blau', $k]; break; }
            }
        }
        $ab = (int)($regelsatz['ueberlegenheit'] ?? 10);
        $ueberlegen = abs($p['rot'] - $p['blau']) >= $ab ? $fuehrt : null;
        return ['rot' => $p['rot'], 'blau' => $p['blau'], 'verwarnungen' => $v, 'fuehrt' => $fuehrt, 'grund' => $grund, 'ueberlegen' => $ueberlegen];
    }

    /** Die höchste Wertung zählt zuerst, bei gleicher Anzahl die nächstniedrigere. */
    private static function hoehere(array $a, array $b): int
    {
        rsort($a); rsort($b);
        for ($i = 0; $i < max(count($a), count($b)); $i++) {
            $x = ($a[$i] ?? 0) <=> ($b[$i] ?? 0);
            if ($x) return $x;
        }
        return 0;
    }

    /** @return array{rot:int,blau:int} */
    public static function platzierungspunkte(array $siegarten, string $siegart, ?string $sieger, int $rot, int $blau): array
    {
        $s = $siegarten[$siegart];
        if (!empty($s['beide']) || $sieger === null) return ['rot' => 0, 'blau' => 0];
        $verlierer = $sieger === 'rot' ? 'blau' : 'rot';
        $tp = ['rot' => $rot, 'blau' => $blau];
        return [$sieger => $s['sieger'], $verlierer => $tp[$verlierer] > 0 ? ($s['verlierer_mit_punkten'] ?? $s['verlierer']) : $s['verlierer']];
    }

    /** Kürzel wie auf dem Punktezettel: VSU1 und VPO1, wenn der Verlierer Punkte hat. */
    public static function kuerzel(string $siegart, ?string $sieger, int $rot, int $blau): string
    {
        $v = $sieger === 'rot' ? $blau : $rot;
        return in_array($siegart, ['VSU', 'VPO'], true) && $v > 0 ? $siegart . '1' : $siegart;
    }

    /** Unstimmigkeiten sperren nichts, das Ergebnis der Matte gilt. Das Kampfgericht sieht sie vor dem Bestätigen. */
    public static function hinweise(array $a, string $siegart, ?string $sieger): array
    {
        $h = [];
        if ($siegart === 'VPO' && $sieger !== $a['fuehrt']) $h[] = 'sieger_fuehrt_nicht';
        if ($siegart === 'VPO' && $a['ueberlegen'] !== null) $h[] = 'waere_ueberlegenheit';
        if ($siegart === 'VSU' && $a['ueberlegen'] !== $sieger) $h[] = 'keine_ueberlegenheit';
        if ($siegart === 'VCA' && $sieger && $a['verwarnungen'][$sieger === 'rot' ? 'blau' : 'rot'] < 3) $h[] = 'keine_drei_verwarnungen';
        return $h;
    }
}
