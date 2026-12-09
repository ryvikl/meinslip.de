<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Blockaden;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Glocke;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Kommentare;
use MeinSlip\Domain\Automat\Meldestelle;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;

final class GemeinschaftTest extends Testfall
{
    /** @return array{0:int,1:int,2:int,3:int} Anbieterin, Beitrag, Kaeufer mit Namen, Kaeufer ohne */
    private function buehne(): array
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
        $b = (new Profil($this->db))->beitragAnlegen($a, 'Neu im Shop');
        $konten = new Kaeuferkonten($this->db);

        return [$a, $b, $konten->registrieren('k@example.invalid', 'geheim-12345', true, 'jonas'), $konten->registrieren('o@example.invalid', 'geheim-12345', true)];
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

    public function testKommentierenBrauchtBenutzernamenUndLoeschenDieRichtigen(): void
    {
        [$a, $b, $k, $ohne] = $this->buehne();
        $andere = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Lena', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
        $c = new Kommentare($this->db);

        self::assertTrue($this->abgelehnt(fn () => $c->schreiben($b, $ohne, null, 'Hallo')));
        self::assertTrue($this->abgelehnt(fn () => $c->schreiben($b, $k, null, '   ')));
        self::assertTrue($this->abgelehnt(fn () => $c->schreiben($b, null, $andere, 'Fremd')));

        $eins = $c->schreiben($b, $k, null, 'Sehr schön');
        $zwei = $c->schreiben($b, null, $a, 'Danke dir');
        self::assertCount(2, $c->zuBeitrag($b));
        self::assertSame('jonas', $c->zuBeitrag($b)[0]['kaeufer_name']);
        self::assertSame(2, (int) (new Profil($this->db))->timeline(false)[0]['kommentare']);

        self::assertFalse($c->loeschen($zwei, $k, null));
        self::assertFalse($c->loeschen($eins, null, $andere));
        self::assertTrue($c->loeschen($eins, null, $a));
        self::assertCount(1, $c->zuBeitrag($b));
    }

    public function testKommentarLandetInDerGlocke(): void
    {
        [$a, $b, $k] = $this->buehne();
        (new Kommentare($this->db))->schreiben($b, $k, null, 'Wow');
        $liste = (new Glocke($this->db))->fuerAnbieterin($a);

        self::assertSame('kommentar', $liste[0]['art']);
        self::assertSame(['jonas'], $liste[0]['wer']);
        self::assertSame('/beitrag/' . $b . '#kommentare', $liste[0]['ziel']);
    }

    public function testBlockadeSperrtChatFolgenKommentareUndTimeline(): void
    {
        [$a, $b, $k] = $this->buehne();
        $profil = new Profil($this->db);
        $chat = new Chat($this->db);
        $u = $chat->unterhaltung($k, $a);
        $profil->folgen($k, $a);
        $block = new Blockaden($this->db);

        $block->setzen(Blockaden::ANBIETERIN, $k, $a);
        self::assertFalse($profil->folgt($k, $a));
        self::assertTrue($this->abgelehnt(fn () => $profil->folgen($k, $a)));
        self::assertTrue($this->abgelehnt(fn () => $chat->senden($u, Chat::KAEUFER, 'Hallo')));
        self::assertTrue($this->abgelehnt(fn () => (new Kommentare($this->db))->schreiben($b, $k, null, 'Hallo')));
        self::assertSame([], $profil->timeline(false, $k));
        self::assertCount(1, $profil->timeline(false));

        // Aufheben kann nur die Seite, die gesetzt hat.
        $block->aufheben(Blockaden::KAEUFER, $k, $a);
        self::assertTrue($block->zwischen($k, $a));
        $block->aufheben(Blockaden::ANBIETERIN, $k, $a);
        self::assertFalse($block->zwischen($k, $a));
        self::assertTrue($profil->folgen($k, $a));
    }

    public function testMeldungWirdEinmalGezaehltUndEntfernenLoescht(): void
    {
        [$a, $b, $k, $ohne] = $this->buehne();
        $c = (new Kommentare($this->db))->schreiben($b, $k, null, 'Kauf bei mir');
        $stelle = new Meldestelle($this->db);

        self::assertTrue($this->abgelehnt(fn () => $stelle->melden('kaeufer', $ohne, 'kommentar', $c, 'quatsch')));
        self::assertTrue($this->abgelehnt(fn () => $stelle->melden('kaeufer', $ohne, 'kommentar', 9999, 'spam')));
        $stelle->melden('kaeufer', $ohne, 'kommentar', $c, 'spam');
        $stelle->melden('kaeufer', $ohne, 'kommentar', $c, 'spam');
        $stelle->melden('anbieterin', $a, 'kommentar', $c, 'spam');
        self::assertSame(2, $stelle->offene());
        self::assertSame('jonas', $stelle->uebersicht()['offen'][0]['ziel']['wer']);

        $stelle->erledigen((int) $stelle->uebersicht()['offen'][0]['id'], true);
        self::assertSame(0, $stelle->offene());
        self::assertSame([], (new Kommentare($this->db))->zuBeitrag($b));
        self::assertNull($stelle->uebersicht()['erledigt'][0]['ziel']);
    }

    public function testGemeldeterArtikelGehtInDenEntwurfUndBeitragVerschwindet(): void
    {
        [$a, $b, $k] = $this->buehne();
        $shop = new Shop($this->db);
        $r = $shop->anlegen($a, ['titel' => 'Spitze', 'preis' => '30', 'status' => Shop::ONLINE]);
        $stelle = new Meldestelle($this->db);

        $stelle->melden('kaeufer', $k, 'artikel', $r, 'betrug');
        $stelle->melden('kaeufer', $k, 'beitrag', $b, 'verboten');
        $stelle->melden('kaeufer', $k, 'shop', $a, 'sonstiges');
        foreach ($stelle->uebersicht()['offen'] as $m) {
            $m['ziel_art'] === 'shop' ? $stelle->erledigen((int) $m['id'], false) : $stelle->erledigen((int) $m['id'], true);
        }

        self::assertSame(Shop::ENTWURF, $this->db->wert('SELECT status FROM automat_artikel WHERE id = ?', [$r]));
        self::assertNull((new Profil($this->db))->beitrag($b));
        self::assertSame(0, $stelle->offene());
    }
}
