<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Core\Lang;
use MeinSlip\Core\Response;
use MeinSlip\Http\Automat\Kontext;
use PHPUnit\Framework\TestCase;

/**
 * Sofort-Speichern: Das Skript schickt Formulare im Hintergrund ab. Die
 * übliche Antwort (Meldung plus Weiterleitung) wird dafür zu einer kurzen
 * JSON-Antwort. Ohne Kennzeichen bleibt alles beim Alten.
 */
final class SofortTest extends TestCase
{
    protected function setUp(): void
    {
        Lang::einrichten(__DIR__ . '/../resources/lang', 'de-DE');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_SOFORT'] = '1';
        $_POST = [];
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_SOFORT'], $_SERVER['REQUEST_METHOD']);
        $_POST = [];
    }

    /** @return array{ok:bool,text:string,neu:bool} */
    private static function gelesen(Response $antwort): array
    {
        return json_decode($antwort->inhalt, true, 8, JSON_THROW_ON_ERROR);
    }

    public function testOhneKennzeichenBleibtDieAntwort(): void
    {
        unset($_SERVER['HTTP_X_SOFORT']);
        $weiter = Response::weiterleitung('/mein-bereich/profil', 303);

        self::assertFalse(Kontext::sofort());
        self::assertSame($weiter, Kontext::sofortAntwort($weiter));
    }

    public function testMeldungUndWeiterleitungWerdenZurKurzenAntwort(): void
    {
        Kontext::meldung('Artikel gespeichert.', 'ok', '/mein-bereich');
        $antwort = Kontext::sofortAntwort(Response::weiterleitung('/mein-bereich/artikel/5', 303));

        self::assertSame(200, $antwort->status);
        self::assertSame(['ok' => true, 'text' => 'Artikel gespeichert.', 'neu' => false], self::gelesen($antwort));
    }

    public function testFehlerKommtMitTextUnd422(): void
    {
        Kontext::meldung('Bitte einen Preis angeben.', 'fehler', '/mein-bereich');
        $antwort = Kontext::sofortAntwort(Response::weiterleitung('/mein-bereich/artikel/5', 303));

        self::assertSame(422, $antwort->status);
        self::assertSame(['ok' => false, 'text' => 'Bitte einen Preis angeben.', 'neu' => false], self::gelesen($antwort));
    }

    public function testAbgelaufeneSitzungLaedtDieSeiteNeu(): void
    {
        $antwort = Kontext::sofortAntwort(Response::weiterleitung('/konto/anmelden', 303));

        self::assertSame(422, $antwort->status);
        self::assertTrue(self::gelesen($antwort)['neu']);
    }

    public function testFehlerseiteOhneMeldungGiltAlsFehler(): void
    {
        $antwort = Kontext::sofortAntwort(Response::text('Nicht gefunden', 404));

        self::assertFalse(self::gelesen($antwort)['ok']);
    }

    public function testKennzeichenAlsFormularfeldZaehltAuch(): void
    {
        unset($_SERVER['HTTP_X_SOFORT']);
        $_POST['_sofort'] = '1';

        self::assertTrue(Kontext::sofort());
    }

    public function testEineMeldungGiltNurFuerEineAntwort(): void
    {
        Kontext::meldung('Nur einmal.', 'fehler');
        Kontext::sofortAntwort(Response::weiterleitung('/admin', 303));
        $zweite = Kontext::sofortAntwort(Response::weiterleitung('/admin', 303));

        self::assertTrue(self::gelesen($zweite)['ok']);
    }
}
