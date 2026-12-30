<?php
declare(strict_types=1);
ini_set('display_errors', '0');
require __DIR__ . '/../src/laden.php';
(new Vits\Web\App())->antworten($_SERVER['REQUEST_METHOD'], (string)($_GET['p'] ?? ''));
