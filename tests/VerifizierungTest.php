<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Verifizierung;

final class VerifizierungTest extends Testfall
{
    public function testKaeuferBrauchtNamenUndWirdBestaetigt(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $k = $konten->registrieren('kunde@example.invalid', 'geheim-12345', true);
        $v = new Verifizierung($this->db);

        try {
            $v->anfragen(Verifizierung::KAEUFER, $k);
            self::fail('Ohne Namen darf es keine Anfrage geben.');
        } catch (AutomatFehler) {
            self::assertSame(0, $v->offene());
        }

        $konten->nameSetzen($k, 'Jonas');
        try {
            $v->anfragen(Verifizierung::KAEUFER, $k);
            self::fail('Ohne Klarnamen und Geburtstag darf es keine Anfrage geben.');
        } catch (AutomatFehler) {
            self::assertSame(0, $v->offene());
        }
        $konten->profilAendern($k, ['benutzername' => 'Jonas', 'vorname' => 'Jonas', 'nachname' => 'Beispiel', 'geburtstag' => '1990-05-01']);
        $v->anfragen(Verifizierung::KAEUFER, $k);
        self::assertSame(1, $v->offene());
        self::assertSame('Jonas', $v->uebersicht()['offen'][0]['name']);

        $v->setzen(Verifizierung::KAEUFER, $k, true);
        self::assertSame(0, $v->offene());
        self::assertCount(1, $v->uebersicht()['bestaetigt']);

        $v->setzen(Verifizierung::KAEUFER, $k, false);
        self::assertSame([], $v->uebersicht()['bestaetigt']);
    }

    public function testHakenDerAnbieterinKommtImShopAn(): void
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
        $shop = new Shop($this->db);
        $shop->anlegen($a, ['titel' => 'Spitze', 'preis' => '30', 'status' => Shop::ONLINE]);
        $v = new Verifizierung($this->db);

        self::assertNull($shop->shops(false)[0]['verifiziert_am']);
        self::assertSame('', haken($shop->shops(false)[0]['verifiziert_am']));

        $v->anfragen(Verifizierung::ANBIETERIN, $a);
        $v->setzen(Verifizierung::ANBIETERIN, $a, true);

        self::assertNotNull($shop->shops(false)[0]['verifiziert_am']);
        self::assertNotNull($shop->neueste(false)[0]['verifiziert_am']);
        self::assertTrue(str_contains(haken($shop->shops(false)[0]['verifiziert_am']), 'haken-blau'));
    }

    public function testUnbekannteKontoartWirdAbgelehnt(): void
    {
        try {
            (new Verifizierung($this->db))->setzen('admin', 1, true);
            self::fail('Haette abgelehnt werden muessen.');
        } catch (AutomatFehler) {
            self::assertTrue(true);
        }
    }
}
