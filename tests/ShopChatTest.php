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

    public function testArchivNachVierzehnTagenOderWennDerArtikelWegIst(): void
    {
        $chat = new Chat($this->db);
        $shop = new Shop($this->db);
        $anb = $this->anbieterin();
        $konten = new Kaeuferkonten($this->db);
        $artikel = $shop->anlegen($anb, ['titel' => 'Slip eins', 'preis' => '30', 'status' => Shop::ONLINE]);

        // Ohne Artikel, frisch: vorn. Nach 15 Tagen Ruhe: Archiv.
        $frisch = $chat->unterhaltung($konten->registrieren('a@example.invalid', 'geheim123', true), $anb);
        $chat->senden($frisch, Chat::KAEUFER, 'Hallo');
        $alt = $chat->unterhaltung($konten->registrieren('b@example.invalid', 'geheim123', true), $anb);
        $chat->senden($alt, Chat::KAEUFER, 'Hallo');
        // Zum Artikel: vorn, solange er zu haben ist.
        $zumArtikel = $chat->unterhaltung($konten->registrieren('c@example.invalid', 'geheim123', true), $anb);
        $chat->senden($zumArtikel, Chat::KAEUFER, 'Noch da?', $artikel);
        foreach ([$frisch, $alt, $zumArtikel] as $u) {
            $chat->gelesen($u, Chat::ANBIETERIN);
        }
        $vor = gmdate('Y-m-d H:i:s', time() - 15 * 86400);
        $this->db->ausfuehren('UPDATE automat_unterhaltungen SET letzte_am = ? WHERE id = ?', [$vor, $alt]);

        $lage = function () use ($chat, $anb): array {
            $l = [];
            foreach ($chat->fuerAnbieterin($anb) as $u) {
                $l[(int) $u['id']] = (bool) $u['archiviert'];
            }

            return $l;
        };
        self::assertFalse($lage()[$frisch]);
        self::assertTrue($lage()[$alt]);
        self::assertFalse($lage()[$zumArtikel]);
        $bezug = array_values(array_filter($chat->fuerAnbieterin($anb), static fn (array $u): bool => (int) $u['id'] === $zumArtikel))[0]['bezug'];
        self::assertSame('Slip eins', $bezug['titel']);
        self::assertTrue($bezug['da']);

        // Artikel verkauft und seither Ruhe: Archiv.
        $this->db->ausfuehren('UPDATE automat_artikel SET status = ?, geaendert_am = ? WHERE id = ?', [Shop::VERKAUFT, gmdate('Y-m-d H:i:s', time() + 60), $artikel]);
        self::assertTrue($lage()[$zumArtikel]);

        // Ungelesenes bleibt vorn, auch im alten Chat.
        $chat->senden($alt, Chat::KAEUFER, 'Bist du noch da?');
        self::assertFalse($lage()[$alt]);

        $teile = Chat::aufteilen($chat->fuerAnbieterin($anb), true);
        self::assertSame(1, $teile['imArchiv']);
        self::assertSame(3, $teile['gesamt']);
        self::assertSame($zumArtikel, (int) $teile['liste'][0]['id']);
    }
}
