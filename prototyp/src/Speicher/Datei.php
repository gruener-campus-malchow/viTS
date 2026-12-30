<?php
declare(strict_types=1);
namespace Vits\Speicher;

/** Gemeinsame Einstellungen für alle SQLite-Dateien. */
final class Datei
{
    public static function oeffnen(string $pfad): \PDO
    {
        $neu = !is_file($pfad);
        $db = new \PDO('sqlite:' . $pfad, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
        if ($neu) @chmod($pfad, 0600);
        $db->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON;');
        // WAL ist auf Netzlaufwerken mancher Webspaces nicht möglich, dann bleibt der normale Modus
        try { $db->exec('PRAGMA journal_mode = WAL; PRAGMA synchronous = NORMAL;'); } catch (\PDOException) { $db->exec('PRAGMA journal_mode = DELETE'); }
        return $db;
    }

    /** Prüfen und Schreiben in einer Transaktion, das Schreibrecht gilt ab der ersten Zeile. */
    public static function schreiben(\PDO $db, callable $f): mixed
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $x = $f();
            $db->exec('COMMIT');
            return $x;
        } catch (\Throwable $e) {
            try { $db->exec('ROLLBACK'); } catch (\PDOException) {}
            throw $e;
        }
    }

    public static function json(mixed $x): string
    {
        return json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
