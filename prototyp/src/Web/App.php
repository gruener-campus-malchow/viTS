<?php
declare(strict_types=1);
namespace Vits\Web;

use Vits\Kern\{Ablehnung, Handlungen, Planung};
use Vits\Speicher\{Konten, Protokoll, Datei};

/** Die Schnittstelle: JSON über HTTP. Prüft Anmeldung und Rechte, ruft den Kern auf und speichert. Regeln stehen hier keine. */
final class App
{
    private const TAG = 86400;
    private Konten $k;
    private array $konfig;
    private ?array $ich = null;
    private string $ordner;

    public function __construct()
    {
        $this->ordner = Konfig::ordner();
        $this->konfig = Konfig::lesen();
        $this->k = new Konten($this->ordner . '/konten.sqlite');
    }

    public function antworten(string $methode, string $pfad): void
    {
        try {
            $d = [];
            if ($methode === 'POST') {
                // Nur eigene Seiten können diesen Kopf setzen, das schützt vor Aufrufen von fremden Seiten
                if (($_SERVER['HTTP_X_VITS'] ?? '') !== '1') Handlungen::ab('herkunft', 'Aufruf abgelehnt.', 'Request refused.', 403);
                $roh = (string)file_get_contents('php://input', false, null, 0, 1 << 20);
                $d = $roh === '' ? [] : json_decode($roh, true, 32);
                if (!is_array($d)) Handlungen::ab('eingabe', 'Unlesbare Eingabe.', 'Unreadable input.', 400);
            }
            $this->ich = $this->sitzung();
            $x = $this->weg($methode, array_values(array_filter(explode('/', $pfad), fn($t) => $t !== '')), $d);
            $this->json(200, $x);
        } catch (Ablehnung $a) {
            $this->json($a->http, ['fehler' => ['kennung' => $a->kennung, 'de' => $a->de, 'en' => $a->en, 'rueckfrage' => $a->rueckfrage]]);
        } catch (\Throwable $e) {
            error_log('viTS: ' . $e);
            $voll = $e instanceof \PDOException && str_contains($e->getMessage(), 'locked');
            $this->json($voll ? 503 : 500, ['fehler' => ['kennung' => 'server', 'de' => 'Der Server konnte das gerade nicht speichern. Bitte noch einmal versuchen.', 'en' => 'The server could not save this. Please try again.', 'rueckfrage' => false]]);
        }
    }

    private function json(int $code, array $x): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo Datei::json($x);
    }

    private function weg(string $m, array $p, array $d): array
    {
        $eins = $m . ' ' . implode('/', array_slice($p, 0, 2));
        switch ($eins) {
            case 'GET ich': return $this->werBinIch();
            case 'POST einrichten': return $this->einrichten($d);
            case 'POST einladung/ansehen': return $this->einladungAnsehen($d);
            case 'POST einladung/annehmen': return $this->einladungAnnehmen($d);
            case 'POST kopplung/anfordern': return $this->kopplungAnfordern();
            case 'POST kopplung/abfragen': return $this->kopplungAbfragen($d);
            case 'POST kopplung/ansehen': return $this->kopplungAnsehen($d);
            case 'POST kopplung/bestaetigen': return $this->kopplungBestaetigen($d);
            case 'POST abmelden':
                if ($this->ich) $this->k->los('DELETE FROM sitzung WHERE id = ?', [$this->ich['sitzung']]);
                $this->cookie('', 1);
                return [];
            case 'POST sprache':
                $this->anmeldung();
                $this->k->los('UPDATE konto SET sprache = ? WHERE id = ?', [($d['sprache'] ?? '') === 'en' ? 'en' : 'de', $this->ich['konto']]);
                return [];
            case 'GET geraete': $this->anmeldung();
                return ['geraete' => $this->k->alle('SELECT id, geraet, rolle, matte, turnier, quelle, erstellt, gesehen, id = ? AS dieses FROM sitzung WHERE konto = ? AND bis > ? ORDER BY gesehen DESC', [$this->ich['sitzung'], $this->ich['konto'], time()])];
            case 'POST geraete/abmelden': $this->anmeldung();
                // Ein Laptop mit nur einer Rolle darf andere Geräte der Person nicht abmelden
                if ($this->ich['rolle'] !== null) Handlungen::ab('recht', 'Das geht nur mit deinem eigenen Gerät.', 'Only possible from your own device.', 403);
                $this->k->los('DELETE FROM sitzung WHERE id = ? AND konto = ?', [(string)($d['id'] ?? ''), $this->ich['konto']]);
                return [];
            case 'GET server': $this->adminrecht();
                $s = $this->konfig['smtp'];
                return ['adresse' => $this->konfig['adresse'], 'vermutet' => $this->adresse(), 'smtp' => ['passwort' => '', 'passwort_da' => ($s['passwort'] ?? '') !== ''] + $s];
            case 'POST server': return $this->serverSpeichern($d);
            case 'POST server/testmail': return $this->testmail();
            case 'POST turniere': return $this->turnierAnlegen($d);
        }
        if (($p[0] ?? '') === 't' && isset($p[1])) return $this->turnier($m, $p[1], array_slice($p, 2), $d);
        Handlungen::ab('unbekannt', 'Diese Adresse gibt es nicht.', 'No such address.', 404);
    }

    // ---------- Anmeldung ----------

    private function sitzung(): ?array
    {
        $c = $_COOKIE['vits'] ?? '';
        if (!is_string($c) || $c === '') return null;
        $s = $this->k->eine('SELECT s.id AS sitzung, s.konto, s.turnier, s.rolle, s.matte, s.geraet, s.gesehen, k.name, k.email, k.sprache, k.verwaltung FROM sitzung s JOIN konto k ON k.id = s.konto WHERE s.schluessel = ? AND s.bis > ?', [self::hash($c), time()]);
        if ($s && time() - $s['gesehen'] > 60) $this->k->los('UPDATE sitzung SET gesehen = ? WHERE id = ?', [time(), $s['sitzung']]);
        // Die Serververwaltung gilt nur auf Geräten ohne Einschränkung auf ein Turnier
        if ($s) $s['verwaltung'] = $s['verwaltung'] && $s['turnier'] === null && $s['rolle'] === null;
        return $s;
    }

    private function anmelden(string $konto, ?string $turnier, ?string $rolle, ?string $matte, string $quelle, int $dauer): void
    {
        $this->k->los('DELETE FROM sitzung WHERE bis < ?', [time()]);
        // Wer sich neu anmeldet, ersetzt die alte Anmeldung dieses Browsers
        if ($this->ich) $this->k->los('DELETE FROM sitzung WHERE id = ?', [$this->ich['sitzung']]);
        $t = self::zufall();
        $this->k->los('INSERT INTO sitzung VALUES (?,?,?,?,?,?,?,?,?,?,?)', [bin2hex(random_bytes(8)), self::hash($t), $konto, $turnier, $rolle, $matte, self::geraet(), $quelle, time(), time(), time() + $dauer]);
        $this->cookie($t, time() + $dauer);
    }

    private function cookie(string $wert, int $bis): void
    {
        setcookie('vits', $wert, ['expires' => $bis, 'path' => $this->basis(), 'secure' => self::https(), 'httponly' => true, 'samesite' => 'Lax']);
    }

    private function anmeldung(): void
    {
        if (!$this->ich) Handlungen::ab('anmelden', 'Bitte zuerst anmelden.', 'Please sign in first.', 401);
    }

    /** Neue Turniere, Server und Postfach: das Einrichtungskonto und jede Turnierleitung. Die Oberfläche zeigt das nur im Admin-Modus. */
    private function adminrecht(): void
    {
        $this->anmeldung();
        if (!$this->werBinIch()['ich']['admin']) Handlungen::ab('recht', 'Das darf nur die Turnierleitung.', 'Only the tournament office may do this.', 403);
    }

    private function werBinIch(): array
    {
        if (!$this->ich) {
            $leer = !$this->k->eine('SELECT 1 FROM konto WHERE verwaltung = 1');
            $offen = $leer || is_file($this->ordner . '/einrichtung.txt');
            if ($offen) $this->einrichtungscode();
            return ['ich' => null, 'einrichten' => $offen];
        }
        $t = [];
        foreach ($this->k->alle('SELECT pfad, name, datum FROM turnier ORDER BY angelegt DESC') as $x) {
            if ($r = $this->rollen($x['pfad'], $this->protokoll($x['pfad'])->zustand())) $t[] = $x + ['rollen' => $r];
        }
        $i = $this->ich;
        $admin = $i['verwaltung'] || array_filter($t, fn($x) => in_array('turnierleitung', $x['rollen'], true));
        return ['ich' => ['admin' => (bool)$admin, 'konto' => $i['konto'], 'name' => $i['name'], 'sprache' => $i['sprache'], 'verwaltung' => $i['verwaltung'], 'rolle' => $i['rolle'], 'turnier' => $i['turnier'], 'matte' => $i['matte']],
            'turniere' => $t, 'postfach' => (new Post($this->k, $this->konfig['smtp']))->echt(), 'regeln' => self::regeln()];
    }

    private function einrichtungscode(): string
    {
        $f = $this->ordner . '/einrichtung.txt';
        // Eine leere Datei anzulegen genügt, um wieder hineinzukommen: Sie bekommt hier einen frischen Code
        if (!is_file($f) || filesize($f) < 24) { file_put_contents($f, self::zufall()); @chmod($f, 0600); }
        return trim((string)file_get_contents($f));
    }

    /** Erstes Konto. Der Code steht in einer Datei auf dem Server, die nur sieht, wer dort Zugriff hat. */
    private function einrichten(array $d): array
    {
        $f = $this->ordner . '/einrichtung.txt';
        if (!is_file($f) || !hash_equals($this->einrichtungscode(), trim((string)($d['code'] ?? '')))) Handlungen::ab('code', 'Der Einrichtungscode stimmt nicht.', 'The setup code is wrong.', 403);
        $name = Handlungen::text($d['name'] ?? '', 80, 'Name');
        $email = self::email($d['email'] ?? '');
        $this->k->los('INSERT INTO konto (id, name, email, verwaltung) VALUES (?,?,?,1) ON CONFLICT(email) DO UPDATE SET verwaltung = 1, name = excluded.name', [self::kennung(), $name, $email]);
        unlink($f);
        $this->anmelden($this->k->eine('SELECT id FROM konto WHERE email = ?', [$email])['id'], null, null, null, 'einrichtung', 30 * self::TAG);
        return [];
    }

    private function einladung(array $d): array
    {
        return $this->k->eine('SELECT e.*, k.name, t.name AS turniername FROM einladung e JOIN konto k ON k.id = e.konto JOIN turnier t ON t.pfad = e.turnier WHERE e.schluessel = ? AND e.bis > ?', [self::hash((string)($d['code'] ?? '')), time()])
            ?? Handlungen::ab('einladung', 'Diese Einladung ist abgelaufen oder wurde ersetzt. Bitte die Turnierleitung um eine neue.', 'This invitation has expired or was replaced. Please ask the tournament office for a new one.', 410);
    }

    private function einladungAnsehen(array $d): array
    {
        $e = $this->einladung($d);
        return ['name' => $e['name'], 'turnier' => $e['turniername'], 'rollen' => $this->protokoll($e['turnier'])->zustand()['rollen'][$e['konto']] ?? []];
    }

    private function einladungAnnehmen(array $d): array
    {
        $e = $this->einladung($d);
        // Wer hier schon mit demselben Konto und mehr Rechten angemeldet ist, verliert diese nicht
        $mehr = $this->ich && $this->ich['konto'] === $e['konto'] && $this->ich['turnier'] === null && $this->ich['rolle'] === null;
        if (!$mehr) $this->anmelden($e['konto'], $e['turnier'], null, null, 'einladung', 14 * self::TAG);
        $this->k->los('UPDATE einladung SET genutzt = ? WHERE schluessel = ?', [time(), $e['schluessel']]);
        return ['turnier' => $e['turnier']];
    }

    // ---------- Laptop per Smartphone anmelden ----------

    private function kopplungAnfordern(): array
    {
        $this->k->los('DELETE FROM kopplung WHERE bis < ?', [time()]);
        if ($this->k->eine('SELECT COUNT(*) AS n FROM kopplung')['n'] > 300) Handlungen::ab('zu_viele', 'Gerade warten zu viele Geräte. Bitte in ein paar Minuten noch einmal.', 'Too many devices are waiting. Try again in a few minutes.', 429);
        $a = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) $code .= $a[random_int(0, 30)];
        $g = self::zufall();
        $this->k->los('INSERT INTO kopplung (code, schluessel, geraet, bis) VALUES (?,?,?,?)', [$code, self::hash($g), self::geraet(), time() + 300]);
        return ['code' => $code, 'geheim' => $g, 'link' => $this->adresse() . '#koppeln/' . $code, 'qr' => 'data:image/png;base64,' . base64_encode(Qr::png($this->adresse() . '#koppeln/' . $code)), 'sekunden' => 300];
    }

    private function kopplungAbfragen(array $d): array
    {
        $x = $this->k->eine('SELECT * FROM kopplung WHERE schluessel = ? AND bis > ?', [self::hash((string)($d['geheim'] ?? '')), time()]);
        if (!$x) return ['zustand' => 'abgelaufen'];
        if ($x['konto'] === null) return ['zustand' => 'wartet'];
        if (!$this->k->los('DELETE FROM kopplung WHERE code = ? AND konto IS NOT NULL', [$x['code']])) return ['zustand' => 'abgelaufen'];
        // Ein Gerät mit fester Rolle gilt einen Turniertag, ein eigenes Gerät zwei Wochen
        $this->anmelden($x['konto'], $x['turnier'], $x['rolle'], $x['matte'], 'gekoppelt', $x['rolle'] ? (int)(0.75 * self::TAG) : 14 * self::TAG);
        return ['zustand' => 'angemeldet', 'turnier' => $x['turnier']];
    }

    private function kopplung(array $d): array
    {
        $this->anmeldung();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['code'] ?? '')));
        // Acht Zeichen, fünf Minuten gültig: Raten lohnt nicht, wird aber trotzdem gebremst
        return $this->k->eine('SELECT * FROM kopplung WHERE code = ? AND bis > ? AND konto IS NULL', [$code, time()])
            ?? (function () { usleep(400000); Handlungen::ab('kopplung', 'Diesen Code gibt es nicht oder er ist abgelaufen. Am Laptop erscheint alle fünf Minuten ein neuer.', 'This code does not exist or has expired. The laptop shows a new one every five minutes.', 404); })();
    }

    private function kopplungAnsehen(array $d): array
    {
        $x = $this->kopplung($d);
        return ['code' => $x['code'], 'geraet' => $x['geraet']];
    }

    /** Das neue Gerät bekommt höchstens die Rechte des Geräts, das bestätigt. */
    private function kopplungBestaetigen(array $d): array
    {
        $x = $this->kopplung($d);
        $t = $d['turnier'] ?? null;
        $rolle = $d['rolle'] ?? null;
        $matte = null;
        if ($t === null) {
            if ($this->ich['turnier'] !== null || $this->ich['rolle'] !== null || $rolle !== null) Handlungen::ab('recht', 'Bitte ein Turnier wählen.', 'Please choose a tournament.', 403);
        } else {
            $z = $this->protokoll((string)$t)->zustand();
            $r = $this->rollen((string)$t, $z);
            if (!$r || ($rolle !== null && !in_array($rolle, $r, true)) || ($rolle === null && $this->ich['rolle'] !== null)) Handlungen::ab('recht', 'Diese Rolle hast du in dem Turnier nicht.', 'You do not have this role in the tournament.', 403);
            if ($rolle === 'matte') {
                $matte = $this->ich['matte'] ?? $d['matte'] ?? null;
                if (!is_string($matte) || !isset($z['matten'][$matte])) Handlungen::ab('eingabe', 'Bitte eine Matte wählen.', 'Please choose a mat.');
            }
        }
        if (!$this->k->los('UPDATE kopplung SET konto = ?, turnier = ?, rolle = ?, matte = ? WHERE code = ? AND konto IS NULL', [$this->ich['konto'], $t, $rolle, $matte, $x['code']])) Handlungen::ab('kopplung', 'Der Code wurde schon benutzt.', 'This code was already used.', 409);
        return [];
    }

    // ---------- Server ----------

    private function serverSpeichern(array $d): array
    {
        $this->adminrecht();
        $a = rtrim(Handlungen::text($d['adresse'] ?? '', 200, 'Adresse', false), '/');
        if ($a !== '' && (!preg_match('~^https?://[^\s?#]+$~', $a) || !filter_var($a, FILTER_VALIDATE_URL))) Handlungen::ab('eingabe', 'Die Adresse muss mit https:// oder http:// beginnen.', 'The address must start with https:// or http://.');
        $s = (array)($d['smtp'] ?? []);
        $neu = [];
        if (($host = Handlungen::text($s['host'] ?? '', 200, 'Server', false)) !== '') {
            if (!preg_match('/^[A-Za-z0-9.-]+$/', $host)) Handlungen::ab('eingabe', 'Der Mailserver darf nur aus dem Namen bestehen, zum Beispiel smtp.example.org.', 'Enter only the host name, for example smtp.example.org.');
            $art = $s['sicherheit'] ?? '';
            if (!in_array($art, ['ssl', 'tls', 'keine'], true)) Handlungen::ab('eingabe', 'Verschlüsselung wählen.', 'Choose encryption.');
            $neu = ['host' => $host, 'port' => Handlungen::zahl($s['port'] ?? 465, 1, 65535), 'sicherheit' => $art, 'benutzer' => Handlungen::text($s['benutzer'] ?? '', 200, 'Benutzer', false),
                'absender' => self::email($s['absender'] ?? ''), 'absender_name' => Handlungen::text($s['absender_name'] ?? '', 80, 'Absender', false)];
            $alt = $this->konfig['smtp'];
            // Leeres Feld behält das gespeicherte Passwort, aber nur für denselben Weg. Sonst ließe es sich an einen fremden Server umleiten.
            $neu['passwort'] = (string)($s['passwort'] ?? '');
            if ($neu['passwort'] === '' && $neu['benutzer'] !== '' && ($alt['passwort'] ?? '') !== '') {
                foreach (['host', 'port', 'sicherheit', 'benutzer'] as $f) if ($neu[$f] !== $alt[$f]) Handlungen::ab('passwort', 'Server oder Benutzer sind neu. Bitte auch das Passwort neu eingeben.', 'Server or user changed. Please enter the password again.');
                $neu['passwort'] = $alt['passwort'];
            }
        }
        Konfig::schreiben(['adresse' => $a, 'smtp' => $neu] + $this->konfig);
        return [];
    }

    private function testmail(): array
    {
        $this->adminrecht();
        $b = $this->ich['sprache'] === 'en' ? ['viTS test message', 'This message confirms that sending email works.'] : ['Testnachricht von viTS', 'Wenn du das liest, funktioniert der Mailversand.'];
        return (new Post($this->k, $this->konfig['smtp']))->senden(null, $this->ich['email'], $this->ich['name'], $b[0], Post::html([$b[1]], null, null, '', []), $b[1]);
    }

    // ---------- Turniere ----------

    private function protokoll(string $pfad): Protokoll
    {
        if (!preg_match('/^[a-z0-9-]{2,40}$/', $pfad) || !$this->k->eine('SELECT 1 FROM turnier WHERE pfad = ?', [$pfad])) Handlungen::ab('unbekannt', 'Dieses Turnier gibt es nicht.', 'No such tournament.', 404);
        return new Protokoll($this->ordner . "/turniere/$pfad.sqlite");
    }

    /** Rollen dieses Geräts in diesem Turnier */
    private function rollen(string $pfad, array $z): array
    {
        if (!$this->ich || !$this->zugang($pfad)) return [];
        $r = $z['rollen'][$this->ich['konto']] ?? [];
        return $this->ich['rolle'] === null ? $r : array_values(array_intersect($r, [$this->ich['rolle']]));
    }

    /**
     * Eine Einladung öffnet nur ihr Turnier. Dazu kommen Turniere, die dieselbe Person als Turnierleitung von dort aus angelegt hat.
     * Alles andere bleibt zu, sonst brächte ein weitergegebener Link mehr als gedacht.
     */
    private function zugang(string $pfad): bool
    {
        $aus = $this->ich['turnier'];
        if ($aus === null || $aus === $pfad) return true;
        if (!in_array($this->ich['rolle'], [null, 'turnierleitung'], true)) return false;
        for ($i = 0; $i < 50; $i++) {
            $h = $this->k->eine('SELECT aus FROM herkunft WHERE pfad = ? AND konto = ?', [$pfad, $this->ich['konto']]);
            if (!$h) return false;
            if ($h['aus'] === $aus) return true;
            $pfad = $h['aus'];
        }
        return false;
    }

    private function turnierAnlegen(array $d): array
    {
        $this->adminrecht();
        $name = Handlungen::text($d['name'] ?? '', 80, 'Name');
        $datum = Handlungen::datum($d['datum'] ?? '');
        $ort = Handlungen::text($d['ort'] ?? '', 80, 'Ort', false);
        $matten = Handlungen::zahl($d['matten'] ?? 2, 1, 12);
        $kurz = strtr(mb_strtolower($name), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $pfad = trim(substr(trim((string)preg_replace('/[^a-z0-9]+/', '-', $kurz), '-'), 0, 24), '-') . '-' . substr(bin2hex(random_bytes(4)), 0, 5);
        $pfad = ltrim($pfad, '-');
        $r = self::regeln();
        $this->k->los('INSERT INTO turnier VALUES (?,?,?,?)', [$pfad, $name, $datum, time()]);
        if ($this->ich['turnier'] !== null) $this->k->los('INSERT INTO herkunft VALUES (?,?,?)', [$pfad, $this->ich['konto'], $this->ich['turnier']]);
        $p = $this->protokoll($pfad);
        $ich = $this->ich['konto'];
        $jetzt = self::jetzt();
        $p->handeln('anlegen', 'anlegen', $ich, $this->ich['sitzung'], $jetzt, function () use ($name, $datum, $ort, $pfad, $r, $matten, $ich) {
            $e = [['turnier_angelegt', ['name' => $name, 'ort' => $ort, 'datum' => $datum, 'pfad' => $pfad, 'mindestpause' => $r['mindestpause_min'], 'regeln' => $r]],
                ['rollen_zugeordnet', ['konto' => $ich, 'rollen' => ['turnierleitung', 'sprecher', 'matte', 'kampfgericht']]]];
            for ($i = 1; $i <= $matten; $i++) $e[] = ['matte_festgelegt', ['id' => "m$i", 'name' => "Matte $i", 'aktiv' => true]];
            return $e;
        });
        if (!empty($d['beispiel'])) {
            $p->handeln('beispiel-1', 'beispiel', $ich, null, $jetzt, fn($z) => (new Handlungen($z, $jetzt, $z['stand']))->altersklasse(['name' => 'U14', 'stil' => 'FS', 'geschlecht' => 'm', 'gewichtsklassen' => ['44 kg', '48 kg', '52 kg'], 'regelsatz' => $r['altersklassen']['U14']]));
            $p->handeln('beispiel-2', 'beispiel', $ich, null, $jetzt, function ($z) use ($jetzt) {
                $l = [];
                foreach ([['g1', 'Levin Marquart, Tamo Ehlers, Joris Wendland, Milan Petzold'], ['g2', 'Arvid Sommerkorn, Bela Ostrand, Nuri Falkenau'], ['g3', 'Tilo Hagemann, Ruben Osterloh']] as [$g, $n]) {
                    foreach (explode(', ', $n) as $i => $x) { [$v, $na] = explode(' ', $x); $l[] = ['vorname' => $v, 'nachname' => $na, 'verein' => ['KSV Musterhausen', 'SV Ostermoor', 'RSC Beispielstadt', 'AC Adlerfeld'][$i], 'geschlecht' => 'm', 'klasse' => $g]; }
                }
                return (new Handlungen($z, $jetzt, $z['stand']))->melden(['personen' => $l]);
            });
        }
        return ['pfad' => $pfad];
    }

    private function turnier(string $m, string $pfad, array $p, array $d): array
    {
        $pr = $this->protokoll($pfad);
        $was = $m . ' ' . implode('/', $p);
        if ($was === 'GET oeffentlich') return $this->oeffentlich($pr);
        $this->anmeldung();
        $z = $pr->zustand();
        $r = $this->rollen($pfad, $z);
        if (!$r) Handlungen::ab('recht', 'In diesem Turnier hast du keine Rolle.', 'You have no role in this tournament.', 403);
        $leitung = in_array('turnierleitung', $r, true);
        $nur = function () use ($leitung): void { if (!$leitung) Handlungen::ab('recht', 'Das darf nur die Turnierleitung.', 'Only the tournament office may do this.', 403); };
        switch ($was) {
            case 'GET stand':
                $jetzt = self::jetzt();
                $x = ['jetzt' => $jetzt, 'live' => $pr->live(), 'naechster' => array_intersect($r, ['turnierleitung', 'sprecher']) ? Planung::naechster($z, $jetzt) : null, 'stand' => $z['stand']];
                if ((int)($_GET['seit'] ?? -1) !== $z['stand']) {
                    $namen = array_column($this->k->alle('SELECT id, name FROM konto'), 'name', 'id');
                    foreach ($z['kaempfe'] as &$k) if (!empty($k['bestaetigt_von'])) $k['bestaetigt_von'] = $namen[$k['bestaetigt_von']] ?? '?';
                    unset($k, $z['rollen']);
                    // Geburtsdatum und Gewicht sieht nur die Turnierleitung
                    if (!$leitung) foreach ($z['personen'] as &$q) unset($q['geburtsdatum'], $q['gewicht']);
                    unset($q);
                    $x += ['zustand' => $z, 'rollen' => $r];
                }
                return $x;
            case 'GET team': $nur();
                $l = [];
                foreach ($z['rollen'] as $id => $rr) {
                    $k = $this->k->eine('SELECT id, name, email, sprache FROM konto WHERE id = ?', [$id]);
                    if (!$k) continue;
                    $e = $this->k->eine('SELECT bis, genutzt, erstellt FROM einladung WHERE konto = ? AND turnier = ? ORDER BY erstellt DESC, rowid DESC', [$id, $pfad]);
                    $po = $this->k->eine('SELECT zustand, fehler FROM post WHERE an = ? AND turnier = ? ORDER BY id DESC', [$k['email'], $pfad]);
                    $l[] = $k + ['rollen' => $rr, 'einladung' => $e, 'post' => $po, 'ich' => $id === $this->ich['konto']];
                }
                return ['team' => $l, 'postfach' => (new Post($this->k, $this->konfig['smtp']))->echt()];
            case 'POST team/eintragen': $nur(); return $this->teamEintragen($pr, $pfad, $d);
            case 'POST team/einladen': $nur(); return $this->einladen($pr, $pfad, $z, $d);
            case 'POST personen/vorschau': $nur();
                // Rückfragen kommen erst beim Einlesen selbst
                $plan = (new Handlungen($z, self::jetzt(), $z['stand'], ['gemischt', 'nicht_drb']))->listenplan($d);
                return ['zeilen' => $plan['zeilen'], 'neue_klassen' => $plan['neue_klassen']];
            case 'GET post': $nur();
                return ['post' => $this->k->alle('SELECT id, an, betreff, html, zustand, fehler, zeit FROM post WHERE turnier = ? ORDER BY id DESC LIMIT 100', [$pfad])];
            case 'GET protokoll': $nur();
                return ['format' => 'vits-protokoll-1', 'turnier' => $pfad, 'geprueft' => $pr->pruefen() === null, 'ereignisse' => $pr->ereignisse()];
            case 'POST live':
                $matte = (string)($d['matte'] ?? '');
                if (!in_array('matte', $r, true) || !isset($z['matten'][$matte]) || ($this->ich['matte'] ?? $matte) !== $matte) Handlungen::ab('recht', 'Das darf nur die Matte.', 'Only the mat may do this.', 403);
                $l = [];
                foreach (['rot', 'blau', 'rest', 'runde', 'rot_v', 'blau_v'] as $f) $l[$f] = Handlungen::zahl($d[$f] ?? 0, 0, 36000);
                $pr->liveSetzen($matte, $l + ['kampf' => substr((string)($d['kampf'] ?? ''), 0, 12), 'laeuft' => (bool)($d['laeuft'] ?? false), 'pause' => (bool)($d['pause'] ?? false)], self::jetzt());
                return [];
        }
        if ($m === 'POST') return $this->handlung($pr, $p, $d, $r);
        Handlungen::ab('unbekannt', 'Diese Adresse gibt es nicht.', 'No such address.', 404);
    }

    private function handlung(Protokoll $pr, array $p, array $d, array $r): array
    {
        $id = count($p) === 3 ? $p[1] : null;
        $weg = Handlungen::WEGE[$id === null ? implode('/', $p) : "{$p[0]}/*/{$p[2]}"] ?? null;
        if (!$weg) Handlungen::ab('unbekannt', 'Diese Adresse gibt es nicht.', 'No such address.', 404);
        [$f, $rollen] = $weg;
        if (!array_intersect($rollen, $r)) Handlungen::ab('recht', 'Dafür fehlt dir die Rolle.', 'Your role does not allow this.', 403);
        $aktion = $d['aktion'] ?? '';
        if (!is_string($aktion) || !preg_match('/^[\w-]{16,64}$/', $aktion)) Handlungen::ab('eingabe', 'Die Kennung der Aktion fehlt.', 'Missing action id.', 400);
        $jetzt = self::jetzt();
        $x = $pr->handeln($aktion, implode('/', $p), $this->ich['konto'], $this->ich['sitzung'], $jetzt, function (array $z) use ($f, $id, $d, $jetzt, $rollen) {
            // Rechte noch einmal am frischen Stand prüfen: Eine Rolle kann gerade entzogen worden sein
            if (!array_intersect($rollen, $this->rollen($z['turnier']['pfad'], $z))) Handlungen::ab('recht', 'Dafür fehlt dir die Rolle.', 'Your role does not allow this.', 403);
            $h = new Handlungen($z, $jetzt, (int)($d['stand'] ?? 0), array_filter((array)($d['zugestimmt'] ?? []), 'is_string'), $this->ich['sitzung'], $f === 'laden' || $f === 'ergebnis' ? $this->ich['matte'] : null);
            return $id === null ? $h->$f($d) : $h->$f($d, $id);
        });
        if ($f === 'einstellungen') {
            $t = $pr->zustand()['turnier'];
            $this->k->los('UPDATE turnier SET name = ?, datum = ? WHERE pfad = ?', [$t['name'], $t['datum'], $t['pfad']]);
        }
        return $x;
    }

    // ---------- Team und Einladungen ----------

    private function teamEintragen(Protokoll $pr, string $pfad, array $d): array
    {
        $rollen = array_values(array_intersect(Handlungen::ROLLEN, (array)($d['rollen'] ?? [])));
        if (isset($d['konto'])) {
            $id = (string)$d['konto'];
            if (!isset($pr->zustand()['rollen'][$id])) Handlungen::ab('unbekannt', 'Diese Person ist nicht im Team.', 'Not a team member.', 404);
        } else {
            $email = self::email($d['email'] ?? '');
            $name = Handlungen::text($d['name'] ?? '', 80, 'Name');
            if (!$rollen) Handlungen::ab('eingabe', 'Bitte mindestens eine Rolle wählen.', 'Choose at least one role.');
            $this->k->los('INSERT INTO konto (id, name, email, sprache) VALUES (?,?,?,?) ON CONFLICT(email) DO NOTHING', [self::kennung(), $name, $email, ($d['sprache'] ?? '') === 'en' ? 'en' : 'de']);
            $id = $this->k->eine('SELECT id FROM konto WHERE email = ?', [$email])['id'];
        }
        $pr->handeln(self::zufall(), 'team', $this->ich['konto'], $this->ich['sitzung'], self::jetzt(), function (array $z) use ($id, $rollen) {
            $leitungen = array_filter($z['rollen'], fn($r) => in_array('turnierleitung', $r, true));
            unset($leitungen[$id]);
            if (!$leitungen && !in_array('turnierleitung', $rollen, true)) Handlungen::ab('letzte_leitung', 'Mindestens eine Person muss die Turnierleitung behalten.', 'At least one person must keep the tournament office role.');
            return [['rollen_zugeordnet', ['konto' => $id, 'rollen' => $rollen]]];
        });
        if (!$rollen) $this->k->los('DELETE FROM einladung WHERE konto = ? AND turnier = ?', [$id, $pfad]);
        return ['konto' => $id];
    }

    /** Neue Einladung, die alte gilt dann nicht mehr. Mit „zeigen“ kommt der Code auf den Bildschirm statt in die E-Mail. */
    private function einladen(Protokoll $pr, string $pfad, array $z, array $d): array
    {
        $id = (string)($d['konto'] ?? '');
        $k = $this->k->eine('SELECT * FROM konto WHERE id = ?', [$id]);
        if (!$k || !isset($z['rollen'][$id])) Handlungen::ab('unbekannt', 'Diese Person ist nicht im Team.', 'Not a team member.', 404);
        $code = self::zufall();
        $bis = time() + 7 * self::TAG;
        $this->k->los('DELETE FROM einladung WHERE konto = ? AND turnier = ?', [$id, $pfad]);
        $this->k->los('INSERT INTO einladung VALUES (?,?,?,?,?,NULL)', [self::hash($code), $id, $pfad, $bis, time()]);
        $link = $this->adresse() . '#einladung/' . $code;
        $png = Qr::png($link);
        $pr->handeln(self::zufall(), 'einladung', $this->ich['konto'], $this->ich['sitzung'], self::jetzt(), fn() => [['einladung_versandt', ['konto' => $id, 'bis' => $bis, 'weg' => empty($d['zeigen']) ? 'email' : 'bildschirm']]]);
        if (!empty($d['zeigen'])) return ['link' => $link, 'qr' => 'data:image/png;base64,' . base64_encode($png), 'name' => $k['name']];
        $en = $k['sprache'] === 'en';
        $namen = $en ? ['turnierleitung' => 'Tournament office', 'sprecher' => 'Announcer', 'matte' => 'Mat', 'kampfgericht' => 'Referees', 'zuschauen' => 'Spectator']
            : ['turnierleitung' => 'Turnierleitung', 'sprecher' => 'Hallensprecher*in', 'matte' => 'Matte', 'kampfgericht' => 'Kampfgericht', 'zuschauen' => 'Zuschauen'];
        $rollen = implode(', ', array_map(fn($r) => $namen[$r], $z['rollen'][$id]));
        $t = $z['turnier']['name'];
        [$betreff, $vor, $knopf, $qr, $nach] = $en
            ? ["Your role in the tournament \"$t\"", ["Hello {$k['name']},", "you are part of the tournament \"$t\". Your role: $rollen."], 'Sign in', 'Reading this on a computer? Scan this code with your phone:',
                ['To use a laptop, open ' . $this->adresse() . ' there and scan the code it shows with your signed-in phone.', 'This link is personal and works for 7 days. Please do not forward it.']]
            : ["Deine Rolle im Turnier „{$t}“", ["Hallo {$k['name']},", "du bist beim Turnier „{$t}“ dabei. Deine Rolle: $rollen."], 'Anmelden', 'Du liest das am Computer? Dann scanne diesen Code mit dem Smartphone:',
                ['Wenn du an einem Laptop arbeiten willst, öffne dort ' . $this->adresse() . ' und scanne den angezeigten Code mit deinem angemeldeten Smartphone.', 'Der Link ist persönlich und gilt 7 Tage. Bitte nicht weitergeben.']];
        return (new Post($this->k, $this->konfig['smtp']))->senden($pfad, $k['email'], $k['name'], $betreff, Post::html($vor, $link, $knopf, $qr, $nach), implode("\n\n", [...$vor, "$knopf: $link", ...$nach]), $png);
    }

    // ---------- Publikum ----------

    /** Ohne Anmeldung, nur Öffentliches: Vorname, erster Buchstabe, Verein. Keine Gründe, keine Verläufe, keine internen Kennungen. */
    private function oeffentlich(Protokoll $pr): array
    {
        $z = $pr->zustand();
        if ((int)($_GET['seit'] ?? -1) === $z['stand']) return ['stand' => $z['stand'], 'live' => $pr->live(), 'jetzt' => self::jetzt()];
        $aus = ['stand' => $z['stand'], 'jetzt' => self::jetzt(), 'live' => $pr->live()];
        $o = ['stand' => $z['stand'], 'turnier' => array_intersect_key($z['turnier'], array_flip(['name', 'ort', 'datum', 'pfad', 'mindestpause'])) + ['regeln' => ['siegarten' => $z['turnier']['regeln']['siegarten']]],
            'pause' => $z['pause'], 'klassen' => $z['klassen'], 'matten' => $z['matten'], 'reihenfolge' => $z['reihenfolge'], 'ranglisten' => $z['ranglisten'] ?? []];
        $o['altersklassen'] = $z['altersklassen'];
        foreach ($z['personen'] as $id => $p) $o['personen'][$id] = ['id' => $id, 'vorname' => $p['vorname'], 'nachname' => $p['nachname'] === '?' ? '' : mb_substr($p['nachname'], 0, 1) . '.', 'verein' => $p['verein'], 'klasse' => $p['klasse'], 'status' => $p['status'] === 'aktiv' ? 'aktiv' : 'ausgeschieden'];
        foreach ($o['ranglisten'] as &$l) foreach ($l['plaetze'] as &$q) if ($q['platz'] === null) $q['durch'] = 'ausgeschieden';
        unset($l, $q);
        foreach ($z['kaempfe'] as $id => $k) {
            if ($k['status'] === 'gestrichen') continue;
            $o['kaempfe'][$id] = array_intersect_key($k, array_flip(['id', 'nr', 'klasse', 'runde', 'rot', 'blau', 'status', 'matte', 'aufruf', 'zaehlt']))
                + ['ergebnis' => $k['ergebnis'] ? array_intersect_key($k['ergebnis'], array_flip(['sieger', 'siegart', 'kuerzel', 'rot', 'blau', 'pp'])) : null];
        }
        return $aus + ['zustand' => $o + ['personen' => [], 'kaempfe' => []]];
    }

    // ---------- Hilfen ----------

    private static function regeln(): array
    {
        return json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/regeln/ringen.json'), true, 16, JSON_THROW_ON_ERROR);
    }

    private static function jetzt(): int { return (int)(microtime(true) * 1000); }
    private static function hash(string $t): string { return hash('sha256', $t); }
    private static function kennung(): string { return 'u' . bin2hex(random_bytes(6)); }
    private static function zufall(): string { return rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '='); }

    private static function email(mixed $e): string
    {
        $e = is_string($e) ? trim($e) : '';
        if (!filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($e) > 200) Handlungen::ab('email', 'Die E-Mail-Adresse ist ungültig.', 'Invalid email address.');
        return $e;
    }

    private static function geraet(): string
    {
        $u = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $such = function (array $l) use ($u): string { foreach ($l as $m => $n) if (str_contains($u, $m)) return $n; return '?'; };
        return $such(['Edg/' => 'Edge', 'Firefox/' => 'Firefox', 'FxiOS' => 'Firefox', 'Chrome/' => 'Chrome', 'CriOS' => 'Chrome', 'Safari/' => 'Safari']) . ', ' . $such(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'CrOS' => 'Chromebook', 'Linux' => 'Linux']);
    }

    private static function https(): bool
    {
        return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    private function basis(): string
    {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
        // Liegt das Programm samt „public“ im Webordner, blendet .htaccess „public“ aus
        if (str_ends_with($b, '/public/') && !str_starts_with($_SERVER['REQUEST_URI'] ?? '', $b)) $b = substr($b, 0, -7);
        return $b;
    }

    /** Adresse für Links in E-Mails und QR-Codes: gespeichert oder aus dem Aufruf */
    private function adresse(): string
    {
        if ($this->konfig['adresse'] !== '') return $this->konfig['adresse'] . '/';
        $h = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $h)) $h = 'localhost';
        return (self::https() ? 'https' : 'http') . "://$h" . $this->basis();
    }
}
