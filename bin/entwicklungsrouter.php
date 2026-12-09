<?php

// Nur fuer den eingebauten PHP-Server (lokale Vorschau). Auf dem Webhosting
// uebernimmt das die .htaccess in public/.
//   php -S 127.0.0.1:8080 -t public bin/entwicklungsrouter.php

$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$datei = dirname(__DIR__) . '/public' . $pfad;
if ($pfad !== '/' && is_file($datei) && !str_ends_with($datei, '.php')) {
    return false;
}

require dirname(__DIR__) . '/public/index.php';
