<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Shop;

final class ShopChatTest extends Testfall
{
    private function anbieterin(string $name = 'Mila', string $status = Anbieterinnen::ALTER_GEPRUEFT): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => $status, 'aktiv' => 1]);
    }

    public function testPreisEingabe(): void
    {
        self::assertSame(3500, Shop::preisInCent('35'));
        self::assertSame(3490, Shop::preisInCent('34,90'));
        self::assertSame(2550, Shop::preisInCent('25.5 €'));
        foreach (['', 'zwölf', '0,50', '1001', '-5'] as $falsch) {
            try {
                Shop::preisInCent($falsch);
                self::assertTrue(false, 'angenommen: ' . $falsch);
            } catch (AutomatFehler) {
                self::assertTrue(true);
            }
        }
    }

    public function testSlugIstEindeutigUndSicher(): void
    {
        $shop = new Shop($this->db);
        $a = $shop->slugFuer($this->anbieterin('Lena Rosé'));
        $b = $shop->slugFuer($this->anbieterin('Lena-Rose'));
        self::assertSame('lena-rose', $a);
        self::assertNotSame($a, $b);
        self::assertSame('bild-shop', Shop::slugAus('Bild'));
    }

    public function testNurGepruefteAnbieterinnenUndOnlineArtikelSindSichtbar(): void
    {
        $shop = new Shop($this->db);
        $ok = $this->anbieterin('Mila');
        $offen = $this->anbieterin('Nora', Anbieterinnen::ALTER_OFFEN);
        $online = $shop->anlegen($ok, ['titel' => 'Slip eins', 'preis' => '30', 'status' => Shop::ONLINE]);
        $entwurf = $shop->anlegen($ok, ['titel' => 'Slip zwei', 'preis' => '30', 'status' => Shop::ENTWURF]);
        $fremd = $shop->anlegen($offen, ['titel' => 'Slip drei', 'preis' => '30', 'status' => Shop::ONLINE]);

        self::assertNotNull($shop->oeffentlicherArtikel($online, false));
        self::assertNull($shop->oeffentlicherArtikel($entwurf, false));
        self::assertNull($shop->oeffentlicherArtikel($fremd, false));
        self::assertCount(1, $shop->shops(false));
    }

    public function testChatUngelesenUndSperre(): void
    {
        $chat = new Chat($this->db);
        $anb = $this->anbieterin();
        $kaeufer = (new Kaeuferkonten($this->db))->registrieren('k@example.invalid', 'geheim123', true);
        $u = $chat->unterhaltung($kaeufer, $anb);
        self::assertSame($u, $chat->unterhaltung($kaeufer, $anb));

        $chat->senden($u, Chat::KAEUFER, 'Hallo');
        self::assertSame(1, $chat->ungelesen(Chat::ANBIETERIN, $anb));
        self::assertSame(0, $chat->ungelesen(Chat::KAEUFER, $kaeufer));
        $chat->gelesen($u, Chat::ANBIETERIN);
        self::assertSame(0, $chat->ungelesen(Chat::ANBIETERIN, $anb));

        $chat->sperren($u, true);
        $this->expectException(AutomatFehler::class);
        $chat->senden($u, Chat::KAEUFER, 'Noch was');
    }

    public function testLeereUndZuLangeNachrichtenWerdenAbgewiesen(): void
    {
        $chat = new Chat($this->db);
        $kaeufer = (new Kaeuferkonten($this->db))->registrieren('l@example.invalid', 'geheim123', true);
        $u = $chat->unterhaltung($kaeufer, $this->anbieterin());
        foreach (['   ', str_repeat('a', Chat::MAX_ZEICHEN + 1)] as $text) {
            try {
                $chat->senden($u, Chat::KAEUFER, $text);
                self::assertTrue(false);
            } catch (AutomatFehler) {
                self::assertTrue(true);
            }
        }
    }
}
