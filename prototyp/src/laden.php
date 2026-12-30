<?php
declare(strict_types=1);
// Lädt Klassen nach Namensraum. Kein Composer nötig, damit einfacher Webspace genügt.
spl_autoload_register(function (string $k): void {
    if (str_starts_with($k, 'Vits\\')) require __DIR__ . '/' . strtr(substr($k, 5), '\\', '/') . '.php';
    elseif (str_starts_with($k, 'PHPMailer\\PHPMailer\\')) require __DIR__ . '/../lib/PHPMailer/' . substr($k, 20) . '.php';
});
