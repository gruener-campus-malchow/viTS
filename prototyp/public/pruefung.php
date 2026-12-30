<?php
// Prüft, ob dieser Webspace für viTS taugt. Bewusst einfaches PHP, damit die Seite auch auf alten Versionen läuft.
// Zeigt keine Pfade, Namen oder Zugangsdaten. Nach dem Einrichten darf die Datei gelöscht werden.
error_reporting(0);
$p = array();
function pruefe(&$p, $was, $gut, $ja, $nein, $muss = true) { $p[] = array($was, $gut ? 'gut' : ($muss ? 'schlecht' : 'achtung'), $gut ? $ja : $nein); }
$ok = version_compare(PHP_VERSION, '8.1.0', '>=');
pruefe($p, 'PHP-Version', $ok, PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '. Nötig ist mindestens 8.1, meist umstellbar im Kundenbereich des Anbieters.');
foreach (array('pdo_sqlite' => 'SQLite', 'mbstring' => 'Umlaute (mbstring)', 'json' => 'JSON', 'zlib' => 'Bilder für QR-Codes (zlib)', 'openssl' => 'Verschlüsselung für Mail (openssl)') as $e => $n) {
    pruefe($p, $n, extension_loaded($e), 'vorhanden', 'Die Erweiterung ' . $e . ' fehlt.');
}
$smtp = array();
if ($ok && extension_loaded('pdo_sqlite')) {
    require __DIR__ . '/../src/laden.php';
    try {
        $o = \Vits\Web\Konfig::ordner();
        $f = $o . '/pruefung-' . bin2hex(random_bytes(4)) . '.sqlite';
        $db = \Vits\Speicher\Datei::oeffnen($f);
        $v = $db->query('SELECT sqlite_version()')->fetchColumn();
        $db->exec('CREATE TABLE x (a INTEGER PRIMARY KEY)');
        $zwei = \Vits\Speicher\Datei::oeffnen($f);
        $zwei->exec('PRAGMA busy_timeout = 100');
        $db->exec('BEGIN IMMEDIATE');
        $gesperrt = false;
        try { $zwei->exec('BEGIN IMMEDIATE'); } catch (\Exception $e) { $gesperrt = true; }
        $db->exec('ROLLBACK');
        $wal = $db->query('PRAGMA journal_mode')->fetchColumn();
        $db = $zwei = null;
        foreach (array('', '-wal', '-shm') as $x) @unlink($f . $x);
        pruefe($p, 'Datenordner', true, 'beschreibbar', '');
        pruefe($p, 'SQLite-Version', version_compare($v, '3.24', '>='), $v, $v . ' ist zu alt, nötig ist 3.24.');
        pruefe($p, 'Schreibsperre', $gesperrt, 'Gleichzeitiges Schreiben wird sauber getrennt.', 'Zwei Zugriffe durften gleichzeitig schreiben. Hier wären Daten in Gefahr, vermutlich ein Netzlaufwerk.');
        pruefe($p, 'WAL-Modus', $wal === 'wal', 'aktiv, Lesen und Schreiben stören sich nicht.', 'nicht möglich. Es geht trotzdem, bei vielen Geräten etwas langsamer.', false);
        $k = \Vits\Web\Konfig::lesen();
        $smtp = $k['smtp'];
    } catch (\Exception $e) {
        pruefe($p, 'Datenordner', false, '', 'Der Datenordner ist nicht beschreibbar.');
    }
}
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
pruefe($p, 'HTTPS', $https, 'aktiv', 'Diese Seite läuft ohne HTTPS. Im Internet unbedingt einschalten, sonst sind Anmeldungen mitlesbar.', false);
$aus = array_map('trim', explode(',', (string)ini_get('disable_functions')));
$kann = function_exists('stream_socket_client') && !in_array('stream_socket_client', $aus);
pruefe($p, 'Verbindung nach außen', $kann, 'erlaubt', 'PHP darf keine Verbindungen öffnen, damit geht SMTP nicht.');
if (!empty($smtp['host']) && $kann) {
    $s = @stream_socket_client(($smtp['sicherheit'] === 'ssl' ? 'ssl://' : 'tcp://') . $smtp['host'] . ':' . (int)$smtp['port'], $nr, $txt, 8);
    $z = $s ? (string)fgets($s, 200) : '';
    if ($s) fclose($s);
    pruefe($p, 'Mailserver', strpos($z, '220') === 0, 'antwortet. Ob Benutzer und Passwort stimmen, zeigt die Testnachricht auf der Seite „Server“.', 'antwortet nicht. Server, Port und Verschlüsselung prüfen. Manche Anbieter sperren fremde Mailserver.');
} else {
    pruefe($p, 'Mailserver', false, '', 'Noch kein Postfach eingetragen. Bis dahin landen Nachrichten im Testpostfach.', false);
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?><!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>viTS: Webspace prüfen</title><link rel="stylesheet" href="stil.css"></head><body><div class="start"><div class="marke"><img src="symbol.svg" alt=""><b>viTS</b></div><h2>Webspace prüfen</h2>
<table><tbody id="t"><?php foreach ($p as $x) echo '<tr><td><span class="tag ' . ($x[1] === 'gut' ? 'g">passt' : ($x[1] === 'achtung' ? 'o">Hinweis' : 'r">fehlt')) . '</span></td><td><b>' . htmlspecialchars($x[0], ENT_QUOTES, 'UTF-8') . '</b><br>' . htmlspecialchars($x[2], ENT_QUOTES, 'UTF-8') . '</td></tr>'; ?></tbody></table>
<p style="margin-top:24px"><a class="btn" href="./">Zu viTS</a></p></div>
<script>
(async function () {
  // Sind die Daten von außen lesbar? Das kann nur der Browser prüfen.
  var offen = false;
  for (var a of ['../daten/probe.txt', 'daten/probe.txt', '../../vits-daten/probe.txt', '../vits-daten/probe.txt']) {
    try { var r = await fetch(a, {cache: 'no-store'}); if (r.ok && (await r.text()).trim() === 'vits-daten-sichtbar') offen = true; } catch (e) {}
  }
  var z = document.createElement('tr');
  z.innerHTML = '<td><span class="tag ' + (offen ? 'r">Gefahr' : 'g">passt') + '</span></td><td><b>Schutz der Daten</b><br>' + (offen ? 'Der Datenordner ist über das Internet lesbar. viTS so nicht benutzen: Die Domain muss auf den Ordner „public“ zeigen.' : 'Der Datenordner ist von außen nicht erreichbar.') + '</td>';
  document.getElementById('t').append(z);
})();
</script></body></html>
