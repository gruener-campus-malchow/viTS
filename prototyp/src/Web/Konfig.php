<?php
declare(strict_types=1);
namespace Vits\Web;

/** Datenordner und Einstellungen. Zugangsdaten stehen nur in konfig.json im Datenordner, nie im Quelltext. */
final class Konfig
{
    /** Reihenfolge: Umgebungsvariable, Ordner "vits-daten" neben dem Programm, Ordner "daten" im Programm */
    public static function ordner(): string
    {
        $wurzel = dirname(__DIR__, 2);
        $o = getenv('VITS_DATEN') ?: (is_dir(dirname($wurzel) . '/vits-daten') ? dirname($wurzel) . '/vits-daten' : $wurzel . '/daten');
        if (!is_dir($o)) @mkdir($o, 0700, true);
        if (!is_dir("$o/turniere")) @mkdir("$o/turniere", 0700);
        if (!is_file("$o/.htaccess")) @file_put_contents("$o/.htaccess", "Require all denied\n");
        if (!is_file("$o/probe.txt")) @file_put_contents("$o/probe.txt", 'vits-daten-sichtbar');
        return $o;
    }

    public static function lesen(): array
    {
        $f = self::ordner() . '/konfig.json';
        $k = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
        return (is_array($k) ? $k : []) + ['adresse' => '', 'smtp' => []];
    }

    public static function schreiben(array $k): void
    {
        $f = self::ordner() . '/konfig.json';
        $neu = $f . '.' . bin2hex(random_bytes(4));
        file_put_contents($neu, json_encode($k, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        chmod($neu, 0600);
        rename($neu, $f);
    }
}
