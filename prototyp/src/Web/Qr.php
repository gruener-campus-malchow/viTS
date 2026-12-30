<?php
declare(strict_types=1);
namespace Vits\Web;

/** QR-Codes als PNG, ohne fremden Dienst und ohne Grafikbibliothek. Gleiches Verfahren wie qr.js im Mockup: Bytes, Fehlerkorrektur M, Version 1 bis 10. */
final class Qr
{
    private const T = [[26,10,1],[44,16,1],[70,26,1],[100,18,2],[134,24,2],[172,16,4],[196,18,4],[242,22,4],[292,22,5],[346,26,5]];

    /** @return list<list<int>> */
    public static function matrix(string $text): array
    {
        $len = strlen($text);
        $v = 0;
        foreach (self::T as $i => [$g, $e, $b]) if ($len + ($i < 9 ? 2 : 3) <= $g - $e * $b) { $v = $i + 1; break; }
        if (!$v) throw new \LengthException('Text zu lang für den QR-Code');
        [$ges, $ec, $bl] = self::T[$v - 1];
        $n = 17 + 4 * $v;
        $nd = $ges - $ec * $bl;
        $bits = '0100' . str_pad(decbin($len), $v < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($text) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        $bits .= str_repeat('0', min(4, $nd * 8 - strlen($bits)));
        $bits = str_pad($bits, intdiv(strlen($bits) + 7, 8) * 8, '0');
        $d = array_map('bindec', str_split($bits, 8));
        for ($f = 0xEC; count($d) < $nd; $f ^= 0xFD) $d[] = $f;
        // Fehlerkorrektur nach Reed und Solomon je Block, danach verschränkt
        $mul = function (int $a, int $b): int { $r = 0; for ($i = 7; $i >= 0; $i--) { $r = ($r << 1) ^ (($r >> 7) * 0x11D); $r ^= (($b >> $i) & 1) * $a; } return $r; };
        $g = array_fill(0, $ec, 0); $g[$ec - 1] = 1;
        for ($i = 0, $w = 1; $i < $ec; $i++, $w = $mul($w, 2)) for ($j = 0; $j < $ec; $j++) { $g[$j] = $mul($g[$j], $w); if ($j + 1 < $ec) $g[$j] ^= $g[$j + 1]; }
        $kurz = intdiv($nd, $bl); $lang = $nd % $bl; $B = []; $R = [];
        for ($i = 0, $k = 0; $i < $bl; $i++) {
            $l = $kurz + ($i >= $bl - $lang ? 1 : 0);
            $b = array_slice($d, $k, $l); $k += $l;
            $r = array_fill(0, $ec, 0);
            foreach ($b as $x) { $f = $x ^ array_shift($r); $r[] = 0; foreach ($g as $j => $c) $r[$j] ^= $mul($c, $f); }
            $B[] = $b; $R[] = $r;
        }
        $alle = [];
        for ($i = 0; $i <= $kurz; $i++) foreach ($B as $b) if ($i < count($b)) $alle[] = $b[$i];
        for ($i = 0; $i < $ec; $i++) foreach ($R as $r) $alle[] = $r[$i];
        // Feste Muster
        $M = $F = array_fill(0, $n, array_fill(0, $n, 0));
        $s = function (int $x, int $y, $w) use (&$M, &$F, $n): void { if ($x >= 0 && $y >= 0 && $x < $n && $y < $n) { $M[$y][$x] = $w ? 1 : 0; $F[$y][$x] = 1; } };
        for ($i = 0; $i < $n; $i++) { $s(6, $i, $i % 2 === 0); $s($i, 6, $i % 2 === 0); }
        foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) for ($y = -4; $y <= 4; $y++) for ($x = -4; $x <= 4; $x++) { $e = max(abs($x), abs($y)); $s($cx + $x, $cy + $y, $e !== 2 && $e !== 4); }
        $A = $v === 1 ? [] : ($v < 7 ? [6, $n - 7] : [6, intdiv($n - 1, 2), $n - 7]);
        foreach ($A as $y) foreach ($A as $x) if (!(($x === 6 && $y === 6) || ($x === 6 && $y === $n - 7) || ($x === $n - 7 && $y === 6))) for ($j = -2; $j <= 2; $j++) for ($i = -2; $i <= 2; $i++) $s($x + $i, $y + $j, max(abs($i), abs($j)) !== 1);
        $form = function (int $k) use ($s, $n): void {
            $r = $k; for ($i = 0; $i < 10; $i++) $r = ($r << 1) ^ (($r >> 9) * 0x537);
            $b = ($k << 10 | $r) ^ 0x5412; $q = fn(int $i) => ($b >> $i) & 1;
            for ($i = 0; $i < 6; $i++) $s(8, $i, $q($i));
            $s(8, 7, $q(6)); $s(8, 8, $q(7)); $s(7, 8, $q(8));
            for ($i = 9; $i < 15; $i++) $s(14 - $i, 8, $q($i));
            for ($i = 0; $i < 8; $i++) $s($n - 1 - $i, 8, $q($i));
            for ($i = 8; $i < 15; $i++) $s(8, $n - 15 + $i, $q($i));
            $s(8, $n - 8, 1);
        };
        $form(0);
        if ($v > 6) { $r = $v; for ($i = 0; $i < 12; $i++) $r = ($r << 1) ^ (($r >> 11) * 0x1F25); $b = $v << 12 | $r; for ($i = 0; $i < 18; $i++) { $x = $n - 11 + $i % 3; $y = intdiv($i, 3); $s($x, $y, ($b >> $i) & 1); $s($y, $x, ($b >> $i) & 1); } }
        $i = 0;
        for ($r = $n - 1; $r > 0; $r -= 2) {
            if ($r === 6) $r = 5;
            for ($k = 0; $k < $n; $k++) for ($j = 0; $j < 2; $j++) {
                $x = $r - $j; $y = (($r + 1) & 2) === 0 ? $n - 1 - $k : $k;
                if (!$F[$y][$x] && $i < count($alle) * 8) { $M[$y][$x] = ($alle[$i >> 3] >> (7 - ($i & 7))) & 1; $i++; }
            }
        }
        // Die Maske mit den wenigsten störenden Mustern
        $K = [fn($x, $y) => ($x + $y) % 2, fn($x, $y) => $y % 2, fn($x, $y) => $x % 3, fn($x, $y) => ($x + $y) % 3, fn($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2,
            fn($x, $y) => $x * $y % 2 + $x * $y % 3, fn($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2, fn($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2];
        $um = function (int $k) use (&$M, $F, $K, $n): void { for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) if (!$F[$y][$x] && $K[$k]($x, $y) === 0) $M[$y][$x] ^= 1; };
        [$best, $min] = [0, PHP_INT_MAX];
        for ($k = 0; $k < 8; $k++) { $form($k); $um($k); $w = self::wert($M, $n); $um($k); if ($w < $min) [$best, $min] = [$k, $w]; }
        $form($best); $um($best);
        return $M;
    }

    private static function wert(array $M, int $n): int
    {
        $w = $sum = 0;
        $z = array_map('implode', $M);
        for ($x = 0; $x < $n; $x++) $z[] = implode('', array_column($M, $x));
        foreach ($z as $l) {
            preg_match_all('/0{5,}|1{5,}/', $l, $m);
            foreach ($m[0] as $q) $w += strlen($q) - 2;
            for ($k = 0; $k <= $n - 11; $k++) if (in_array(substr($l, $k, 11), ['10111010000', '00001011101'], true)) $w += 40;
        }
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
            $sum += $M[$y][$x];
            if ($x && $y && $M[$y][$x] === $M[$y - 1][$x] && $M[$y][$x] === $M[$y][$x - 1] && $M[$y][$x] === $M[$y - 1][$x - 1]) $w += 3;
        }
        return $w + intdiv((int)abs($sum * 20 - $n * $n * 10), $n * $n) * 10;
    }

    public static function png(string $text, int $modul = 8): string
    {
        $M = self::matrix($text);
        $n = count($M) + 8; // vier Module Rand gehören zum Code
        $roh = '';
        for ($y = 0; $y < $n; $y++) {
            $z = '';
            for ($x = 0; $x < $n; $x++) $z .= str_repeat(($M[$y - 4][$x - 4] ?? 0) ? "\0" : "\xFF", $modul);
            $roh .= str_repeat("\0" . $z, $modul);
        }
        $teil = fn(string $t, string $d) => pack('N', strlen($d)) . $t . $d . pack('N', crc32($t . $d));
        return "\x89PNG\r\n\x1a\n" . $teil('IHDR', pack('NNCCCCC', $n * $modul, $n * $modul, 8, 0, 0, 0, 0)) . $teil('IDAT', gzcompress($roh, 9)) . $teil('IEND', '');
    }
}
