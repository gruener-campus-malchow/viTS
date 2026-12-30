<?php
declare(strict_types=1);
namespace Vits\Web;

use PHPMailer\PHPMailer\PHPMailer;
use Vits\Speicher\Konten;

/** E-Mail über ein SMTP-Postfach. Ohne Postfach landet alles nur im Testpostfach auf dem Server, nichts wird verschickt. */
final class Post
{
    public function __construct(private Konten $k, private array $smtp) {}

    public function echt(): bool
    {
        return ($this->smtp['host'] ?? '') !== '';
    }

    /** @return array{zustand:string,fehler:?string} zustand: test, gesendet oder fehler */
    public function senden(?string $turnier, string $an, string $name, string $betreff, string $html, string $text, ?string $png = null): array
    {
        [$zustand, $fehler, $ablage] = ['test', null, null];
        if (!$this->echt()) {
            $ablage = str_replace('cid:qr', 'data:image/png;base64,' . base64_encode((string)$png), $html);
        } else {
            $m = new PHPMailer(true);
            try {
                $m->isSMTP();
                $m->Host = $this->smtp['host'];
                $m->Port = (int)$this->smtp['port'];
                $m->SMTPSecure = ['ssl' => PHPMailer::ENCRYPTION_SMTPS, 'tls' => PHPMailer::ENCRYPTION_STARTTLS][$this->smtp['sicherheit']] ?? '';
                $m->SMTPAuth = ($this->smtp['benutzer'] ?? '') !== '';
                $m->Username = $this->smtp['benutzer'] ?? '';
                $m->Password = $this->smtp['passwort'] ?? '';
                $m->Timeout = 15;
                $m->CharSet = 'UTF-8';
                $m->XMailer = ' ';
                $m->setFrom($this->smtp['absender'], $this->smtp['absender_name'] ?: 'viTS');
                $m->addAddress($an, $name);
                $m->Subject = $betreff;
                $m->isHTML();
                $m->Body = $html;
                $m->AltBody = $text;
                if ($png !== null) $m->addStringEmbeddedImage($png, 'qr', 'qr-code.png', 'base64', 'image/png');
                $m->send();
                $zustand = 'gesendet';
            } catch (\Throwable $e) {
                [$zustand, $fehler] = ['fehler', mb_substr(strip_tags($e->getMessage()), 0, 300)];
            }
        }
        $this->k->los('INSERT INTO post (turnier, an, betreff, html, zustand, fehler, zeit) VALUES (?,?,?,?,?,?,?)', [$turnier, $an, $betreff, $ablage, $zustand, $fehler, time()]);
        return ['zustand' => $zustand, 'fehler' => $fehler];
    }

    /** Schlichte Mail: Absätze, ein Knopf, QR-Code. Alles wird maskiert. */
    public static function html(array $absaetze, ?string $link, ?string $knopf, string $qrText, array $danach): string
    {
        $h = fn(string $t) => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        $p = fn(string $t) => '<p style="margin:0 0 16px">' . nl2br($h($t)) . '</p>';
        $s = implode('', array_map($p, $absaetze));
        if ($link) {
            $s .= '<p style="margin:0 0 24px"><a href="' . $h($link) . '" style="display:inline-block;padding:14px 26px;background:#f07d1e;color:#1b1913;font-weight:bold;text-decoration:none;border-radius:24px">' . $h((string)$knopf) . '</a></p>'
                . $p($qrText) . '<p style="margin:0 0 16px"><img src="cid:qr" width="240" height="240" alt="QR-Code"></p><p style="margin:0 0 16px;font-size:13px;word-break:break-all">' . $h($link) . '</p>';
        }
        return '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0;padding:24px;background:#fff;color:#1b1913;font:16px/1.5 Arial,sans-serif"><div style="max-width:520px">' . $s . implode('', array_map($p, $danach)) . '</div></body></html>';
    }
}
