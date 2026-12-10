<?php

declare(strict_types=1);

/**
 * Einziger Einstiegspunkt der Anwendung.
 *
 * Auf dem Webhosting zeigt das Dokumentenstammverzeichnis der Domain auf
 * dieses Verzeichnis. Alles ausserhalb von public/ ist damit nicht ueber das
 * Web erreichbar — zusaetzlich abgesichert durch .htaccess.
 *
 * Diese Datei richtet nur ein und liefert aus. Die Routen des Automaten
 * stehen in app/Http/Automat/.
 */

use MeinSlip\Core\Autoloader;
use MeinSlip\Core\Env;
use MeinSlip\Core\Lang;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Core\View;
use MeinSlip\Http\Automat\AdminRouten;
use MeinSlip\Http\Automat\AnbieterinProfilRouten;
use MeinSlip\Http\Automat\AnbieterinRouten;
use MeinSlip\Http\Automat\ProfilRouten;
use MeinSlip\Http\Automat\Kontext as AutomatKontext;
use MeinSlip\Http\Automat\MailRouten;
use MeinSlip\Http\Automat\AnbieterinShopRouten;
use MeinSlip\Http\Automat\ApiRouten;
use MeinSlip\Http\Automat\MitarbeiterRouten;
use MeinSlip\Http\Automat\ShopRouten;
use MeinSlip\Http\Automat\OeffentlicheRouten;
use MeinSlip\Http\MarktRouten;
use MeinSlip\Http\MedienRouten;
use MeinSlip\Http\MeldeRouten;
use MeinSlip\Http\NachrichtenRouten;
use MeinSlip\Http\Routen;
use MeinSlip\Http\TerminRouten;
use MeinSlip\Http\VerifizierungsRouten;
use MeinSlip\Http\VerwaltungsRouten;

$wurzel = dirname(__DIR__);

// Produktiv hat die Anwendung keine externen Abhaengigkeiten. Ist Composer
// vorhanden, wird dessen Klassenlader genutzt, sonst der eigene — so laeuft
// sie auf jedem Webhosting ohne vendor-Verzeichnis.
require $wurzel . '/app/Core/Autoloader.php';
Autoloader::starten($wurzel);

require $wurzel . '/app/Support/hilfen.php';

Env::laden($wurzel . '/.env');
Lang::einrichten($wurzel . '/resources/lang', Env::get('APP_SPRACHE', 'de-DE') ?? 'de-DE');

$debug = Env::bool('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : E_ALL & ~E_DEPRECATED);

$router = new Router();
$ansicht = new View($wurzel . '/resources/views');

// Zuerst der Verkaufsautomat: oeffentliche Seiten, QR-Codes und /admin.
// Der Router nimmt den ersten Treffer, deshalb gehoert '/' damit dem
// Automaten.
$automat = new AutomatKontext($wurzel, $ansicht);
(new OeffentlicheRouten($automat))->registrieren($router);
(new AdminRouten($automat))->registrieren($router);
(new MailRouten($automat))->registrieren($router);
(new AnbieterinRouten($automat))->registrieren($router);
(new AnbieterinShopRouten($automat))->registrieren($router);
(new ProfilRouten($automat))->registrieren($router);
(new AnbieterinProfilRouten($automat))->registrieren($router);
(new ApiRouten($automat))->registrieren($router);
(new MitarbeiterRouten($automat))->registrieren($router);
(new ShopRouten($automat))->registrieren($router);

// Der fruehere Marktplatz bleibt im Code, ist aber abgeschaltet. Erst mit
// MARKTPLATZ_AKTIV=true in der .env werden seine Routen wieder erreichbar.
if (Env::bool('MARKTPLATZ_AKTIV', false)) {
    (new Routen($wurzel, $ansicht))->registrieren($router);
    (new MarktRouten($wurzel, $ansicht))->registrieren($router);
    (new NachrichtenRouten($wurzel, $ansicht))->registrieren($router);
    (new TerminRouten($wurzel, $ansicht))->registrieren($router);
    (new MedienRouten($wurzel, $ansicht))->registrieren($router);
    (new VerifizierungsRouten($wurzel, $ansicht))->registrieren($router);
    (new MeldeRouten($wurzel, $ansicht))->registrieren($router);
    (new VerwaltungsRouten($wurzel, $ansicht))->registrieren($router);
}

try {
    // Sofort-Speichern bekommt statt Weiterleitung und Meldung eine kurze Antwort.
    $antwort = AutomatKontext::sofortAntwort($router->behandeln(Request::ausGlobalen()));
} catch (Throwable $fehler) {
    error_log('[MeinSlip] ' . $fehler->getMessage() . ' @ ' . $fehler->getFile() . ':' . $fehler->getLine());

    $antwort = $debug
        ? Response::text((string) $fehler, 500)
        : Response::html('<h1>' . te('allgemein.fehler_allgemein') . '</h1>', 500);
}

$antwort->senden();
