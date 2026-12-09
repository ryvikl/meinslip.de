<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Bewertungen;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Meldestelle;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Wuensche;

final class WunschBewertungTest extends Testfall
{
    /** @return array{0:int,1:int} */
    private function buehne(): array
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);

        return [$a, (new Kaeuferkonten($this->db))->registrieren('k@example.invalid', 'geheim-12345', true, 'jonas')];
    }

    private function abgelehnt(callable $tun): bool
    {
        try {
            $tun();
        } catch (AutomatFehler) {
            return true;
        }

        return false;
    }

    public function testWunschLaeuftVonAnfrageBisBewertung(): void
    {
        [$a, $k] = $this->buehne();
        $w = new Wuensche($this->db);
        $b = new Bewertungen($this->db);

        self::assertTrue($this->abgelehnt(fn () => $w->anfragen($k, $a, 'kurz')));
        [$id, $uid] = $w->anfragen($k, $a, 'Schwarze Spitze, zwei Tage getragen', '2 Tage', '45,50');
        self::assertSame(4550, (int) $w->finden($id)['budget_cent']);
        self::assertSame(1, $w->offene($a));
        self::assertTrue(str_contains((string) (new Chat($this->db))->nachrichten($uid)[0]['text'], 'Wunschbestellung'));

        self::assertTrue($this->abgelehnt(fn () => $w->annehmen($id, $a, '')));
        self::assertTrue($this->abgelehnt(fn () => $w->annehmen($id, $a + 99, '50')));
        self::assertTrue($this->abgelehnt(fn () => $w->erledigen($id, $a)));
        $w->annehmen($id, $a, '50', 'Mach ich gern');
        self::assertSame(Wuensche::ANGENOMMEN, $w->finden($id)['status']);
        self::assertSame(5000, (int) $w->finden($id)['preis_cent']);
        self::assertTrue($this->abgelehnt(fn () => $w->zurueckziehen($id, $k)));
        self::assertSame([], $b->offen($k, $a));

        $w->erledigen($id, $a);
        self::assertCount(3, (new Chat($this->db))->nachrichten($uid));
        self::assertSame('wunsch', $b->offen($k, $a)[0]['art']);

        self::assertTrue($this->abgelehnt(fn () => $b->abgeben($k, $a, 'wunsch', $id, 6)));
        $b->abgeben($k, $a, 'wunsch', $id, 4, 'Alles wie besprochen');
        self::assertTrue($this->abgelehnt(fn () => $b->abgeben($k, $a, 'wunsch', $id, 5)));
        self::assertSame(['anzahl' => 1, 'schnitt' => 4.0], $b->schnitt($a));
        self::assertSame('jonas', $b->fuer($a)[0]['name']);
    }

    public function testPauseUndSchalterNehmenKeineWuenscheAn(): void
    {
        [$a, $k] = $this->buehne();
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET wuensche_an = 0 WHERE id = ?', [$a]);

        self::assertTrue($this->abgelehnt(fn () => (new Wuensche($this->db))->anfragen($k, $a, 'Rote Seide, drei Tage getragen')));
    }

    public function testArtikelLaesstSichNurNachKaufanfrageUndVerkaufBewerten(): void
    {
        [$a, $k] = $this->buehne();
        $shop = new Shop($this->db);
        $r = $shop->anlegen($a, ['titel' => 'Spitze', 'preis' => '30', 'status' => Shop::ONLINE]);
        $chat = new Chat($this->db);
        $b = new Bewertungen($this->db);

        self::assertTrue($this->abgelehnt(fn () => $b->abgeben($k, $a, 'artikel', $r, 5)));
        $chat->senden($chat->unterhaltung($k, $a), Chat::KAEUFER, 'Nehme ich', $r, true);
        self::assertSame([], $b->offen($k, $a));
        $shop->statusSetzen($r, Shop::VERKAUFT);
        self::assertSame('Spitze', $b->offen($k, $a)[0]['titel']);

        $id = $b->abgeben($k, $a, 'artikel', $r, 5);
        self::assertSame([], $b->offen($k, $a));

        $stelle = new Meldestelle($this->db);
        $stelle->melden('anbieterin', $a, 'bewertung', $id, 'belaestigung');
        $stelle->erledigen((int) $stelle->uebersicht()['offen'][0]['id'], true);
        self::assertSame(0, $b->schnitt($a)['anzahl']);
    }
}
