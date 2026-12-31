<?php
declare(strict_types=1);
namespace Vits\Speicher;

/** Gemeinsame Datei: Konten, Anmeldungen, Einladungen, Turnierliste, Postausgang. Geheime Schlüssel liegen nur als Hash vor. */
final class Konten
{
    public readonly \PDO $db;

    public function __construct(string $pfad)
    {
        $this->db = Datei::oeffnen($pfad);
        $this->db->exec('CREATE TABLE IF NOT EXISTS konto (id TEXT PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE COLLATE NOCASE, sprache TEXT NOT NULL DEFAULT \'de\', verwaltung INTEGER NOT NULL DEFAULT 0);
            CREATE TABLE IF NOT EXISTS turnier (pfad TEXT PRIMARY KEY, name TEXT NOT NULL, datum TEXT NOT NULL, angelegt INTEGER NOT NULL);
            CREATE TABLE IF NOT EXISTS herkunft (pfad TEXT PRIMARY KEY REFERENCES turnier(pfad), konto TEXT NOT NULL, aus TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS sitzung (id TEXT PRIMARY KEY, schluessel TEXT NOT NULL UNIQUE, konto TEXT NOT NULL REFERENCES konto(id) ON DELETE CASCADE, turnier TEXT, rolle TEXT, matte TEXT,
                geraet TEXT NOT NULL, quelle TEXT NOT NULL, erstellt INTEGER NOT NULL, gesehen INTEGER NOT NULL, bis INTEGER NOT NULL);
            CREATE TABLE IF NOT EXISTS einladung (schluessel TEXT PRIMARY KEY, konto TEXT NOT NULL REFERENCES konto(id) ON DELETE CASCADE, turnier TEXT NOT NULL REFERENCES turnier(pfad), bis INTEGER NOT NULL, erstellt INTEGER NOT NULL, genutzt INTEGER);
            CREATE TABLE IF NOT EXISTS kopplung (code TEXT PRIMARY KEY, schluessel TEXT NOT NULL UNIQUE, geraet TEXT NOT NULL, bis INTEGER NOT NULL, konto TEXT, turnier TEXT, rolle TEXT, matte TEXT, quelle TEXT);
            CREATE TABLE IF NOT EXISTS post (id INTEGER PRIMARY KEY, turnier TEXT, an TEXT NOT NULL, betreff TEXT NOT NULL, html TEXT, zustand TEXT NOT NULL, fehler TEXT, zeit INTEGER NOT NULL)');
    }

    public function eine(string $sql, array $w = []): ?array
    {
        $q = $this->db->prepare($sql);
        $q->execute($w);
        return $q->fetch() ?: null;
    }

    public function alle(string $sql, array $w = []): array
    {
        $q = $this->db->prepare($sql);
        $q->execute($w);
        return $q->fetchAll();
    }

    public function los(string $sql, array $w = []): int
    {
        $q = $this->db->prepare($sql);
        $q->execute($w);
        return $q->rowCount();
    }
}
