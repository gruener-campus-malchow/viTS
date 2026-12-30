<?php
declare(strict_types=1);
namespace Vits\Kern;

/** Nordisches Turnier: jede gegen jeden, Runde für Runde (Kreisverfahren). */
final class Auslosung
{
    /**
     * @param list<string> $lose Personen in der Reihenfolge ihrer Losnummern
     * @return list<array{runde:int,rot:string,blau:string}>
     */
    public static function nordisch(array $lose): array
    {
        if (count($lose) < 2) return [];
        // Zwei Personen: Best of Three. Der dritte Kampf kommt nur bei 1:1 dazu (siehe Handlungen).
        if (count($lose) === 2) {
            return [['runde' => 1, 'rot' => $lose[0], 'blau' => $lose[1]], ['runde' => 2, 'rot' => $lose[1], 'blau' => $lose[0]]];
        }
        $kreis = array_values($lose);
        if (count($kreis) % 2) $kreis[] = null; // Freilos
        $n = count($kreis);
        $rot = [];
        $aus = [];
        for ($runde = 1; $runde < $n; $runde++) {
            for ($i = 0; $i < $n / 2; $i++) {
                [$a, $b] = [$kreis[$i], $kreis[$n - 1 - $i]];
                if ($a === null || $b === null) continue;
                // Rot und Blau möglichst gleich verteilen
                if (($rot[$a] ?? 0) > ($rot[$b] ?? 0)) [$a, $b] = [$b, $a];
                $rot[$a] = ($rot[$a] ?? 0) + 1;
                $aus[] = ['runde' => $runde, 'rot' => $a, 'blau' => $b];
            }
            array_splice($kreis, 1, 0, [array_pop($kreis)]);
        }
        return $aus;
    }
}
