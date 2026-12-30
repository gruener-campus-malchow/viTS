<?php
declare(strict_types=1);
namespace Vits\Speicher;

use Vits\Kern\{Planung, Zustand};

/** Ein Turnier = eine SQLite-Datei mit Ereignisprotokoll. Einträge werden nur angehängt und sind über Prüfsummen verkettet. */
final class Protokoll
{
    private \PDO $db;

    public function __construct(string $pfad)
    {
        $this->db = Datei::oeffnen($pfad);
        $this->db->exec('CREATE TABLE IF NOT EXISTS ereignis (seq INTEGER PRIMARY KEY, id TEXT NOT NULL UNIQUE, typ TEXT NOT NULL, daten TEXT NOT NULL,
                konto TEXT, geraet TEXT, zeit INTEGER NOT NULL, vorgaenger TEXT NOT NULL, pruefsumme TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS aktion (id TEXT PRIMARY KEY, konto TEXT, was TEXT NOT NULL, stand INTEGER NOT NULL);
            CREATE TABLE IF NOT EXISTS zustand (nr INTEGER PRIMARY KEY CHECK (nr = 1), stand INTEGER NOT NULL, json TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS live (matte TEXT PRIMARY KEY, json TEXT NOT NULL, zeit INTEGER NOT NULL);
            CREATE TRIGGER IF NOT EXISTS ereignis_fest_u BEFORE UPDATE ON ereignis BEGIN SELECT RAISE(ABORT, \'Ereignisse sind unveraenderlich\'); END;
            CREATE TRIGGER IF NOT EXISTS ereignis_fest_d BEFORE DELETE ON ereignis BEGIN SELECT RAISE(ABORT, \'Ereignisse sind unveraenderlich\'); END;');
    }

    public function stand(): int
    {
        return (int)$this->db->query('SELECT stand FROM zustand')->fetchColumn();
    }

    public function zustand(): array
    {
        $j = $this->db->query('SELECT json FROM zustand')->fetchColumn();
        return $j ? json_decode($j, true, 64, JSON_THROW_ON_ERROR) : Zustand::LEER;
    }

    /**
     * @param callable(array):list<array{0:string,1:array}> $handlung bekommt den Zustand und liefert Ereignisse
     * @return array{stand:int,doppelt:bool}
     */
    public function handeln(string $id, string $was, ?string $konto, ?string $geraet, int $zeit, callable $handlung): array
    {
        return Datei::schreiben($this->db, function () use ($id, $was, $konto, $geraet, $zeit, $handlung) {
            // Dieselbe Eingabe ein zweites Mal, etwa nach einem Funkloch: nichts passiert, die Antwort ist dieselbe
            $q = $this->db->prepare('SELECT stand, konto, was FROM aktion WHERE id = ?');
            $q->execute([$id]);
            if ($da = $q->fetch()) {
                if ($da['konto'] !== $konto || $da['was'] !== $was) throw new \Vits\Kern\Ablehnung('kennung_belegt', 'Diese Kennung wurde schon für etwas anderes verwendet.', 'This id was already used.', 409);
                return ['stand' => (int)$da['stand'], 'doppelt' => true];
            }
            $z = $this->zustand();
            $liste = $handlung($z);
            $vor = (string)($this->db->query('SELECT pruefsumme FROM ereignis ORDER BY seq DESC LIMIT 1')->fetchColumn() ?: '');
            $ein = $this->db->prepare('INSERT INTO ereignis VALUES (?,?,?,?,?,?,?,?,?)');
            foreach ($liste as $i => [$typ, $daten]) {
                $e = ['seq' => $z['stand'] + 1, 'id' => "$id.$i", 'typ' => $typ, 'daten' => $daten, 'konto' => $konto, 'geraet' => $geraet, 'zeit' => $zeit];
                $summe = self::summe($e, $vor);
                $ein->execute([$e['seq'], $e['id'], $typ, Datei::json($daten), $konto, $geraet, $zeit, $vor, $summe]);
                $vor = $summe;
                $z = Zustand::anwenden($z, $e);
            }
            if ($liste) {
                $z['ranglisten'] = Planung::ranglisten($z);
                $this->db->prepare('INSERT INTO zustand VALUES (1,?,?) ON CONFLICT(nr) DO UPDATE SET stand = excluded.stand, json = excluded.json')->execute([$z['stand'], Datei::json($z)]);
            }
            $this->db->prepare('INSERT INTO aktion VALUES (?,?,?,?)')->execute([$id, $konto, $was, $z['stand']]);
            return ['stand' => $z['stand'], 'doppelt' => false];
        });
    }

    /** @return list<array<string,mixed>> */
    public function ereignisse(): array
    {
        return array_map(fn($e) => ['daten' => json_decode($e['daten'], true)] + $e, $this->db->query('SELECT * FROM ereignis ORDER BY seq')->fetchAll());
    }

    /** Rechnet Kette und Stand neu. null = in Ordnung, sonst die erste fehlerhafte Nummer. */
    public function pruefen(): ?int
    {
        $z = Zustand::LEER;
        $vor = '';
        foreach ($this->ereignisse() as $e) {
            if ($e['vorgaenger'] !== $vor || self::summe($e, $vor) !== $e['pruefsumme']) return (int)$e['seq'];
            $vor = $e['pruefsumme'];
            $z = Zustand::anwenden($z, $e);
        }
        $z['ranglisten'] = Planung::ranglisten($z);
        return Datei::json($z) === $this->db->query('SELECT json FROM zustand')->fetchColumn() ? null : 0;
    }

    private static function summe(array $e, string $vor): string
    {
        return hash('sha256', Datei::json([$vor, (int)$e['seq'], $e['id'], $e['typ'], $e['daten'], $e['konto'], $e['geraet'], (int)$e['zeit']]));
    }

    // Zwischenstand einer laufenden Matte: nur zum Zusehen, gehört nicht ins Protokoll

    public function liveSetzen(string $matte, array $x, int $zeit): void
    {
        $this->db->prepare('INSERT INTO live VALUES (?,?,?) ON CONFLICT(matte) DO UPDATE SET json = excluded.json, zeit = excluded.zeit')->execute([$matte, Datei::json($x), $zeit]);
    }

    public function live(): array
    {
        $aus = [];
        foreach ($this->db->query('SELECT * FROM live') as $l) $aus[$l['matte']] = json_decode($l['json'], true) + ['zeit' => (int)$l['zeit']];
        return $aus;
    }
}
