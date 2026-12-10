<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\AnbieterinZugang;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Verbund;
use MeinSlip\Domain\Automat\Wuensche;

/** Ein Konto fuer alles: Shop und Kaeuferkonto gehoeren zusammen. */
final class VerbundTest extends Testfall
{
    private const PASSWORT = 'ein-langes-passwort';

    private function shop(string $name, string $email): int
    {
        $id = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1]);
        $zugang = new AnbieterinZugang($this->db);
        $zugang->passwortSetzen($zugang->einladen($id, $email), self::PASSWORT, self::PASSWORT);

        return $id;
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

    public function testEinladungLegtDasKontoZumShopAn(): void
    {
        $shop = $this->shop('Mila Rosé', 'mila@example.invalid');
        $verbund = new Verbund($this->db);
        $konten = new Kaeuferkonten($this->db);

        $kontoId = $verbund->kontoZu($shop);
        self::assertNotNull($kontoId);
        self::assertSame('Mila Rosé', $konten->konto($kontoId)['name']);
        self::assertSame($shop, (int) $verbund->shopZu($kontoId)['id']);
        // Ein Passwort fuer beides.
        self::assertSame($kontoId, $konten->pruefen('mila@example.invalid', self::PASSWORT, 'test'));
    }

    public function testVorhandenesKontoWirdUebernommenUndAlteSitzungenEnden(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $alt = $konten->registrieren('lena@example.invalid', 'fremdes-passwort', true, 'lenchen');
        $sitzung = $konten->sitzungStarten($alt);

        $shop = $this->shop('Lena Noir', 'lena@example.invalid');

        self::assertSame($alt, (new Verbund($this->db))->kontoZu($shop));
        self::assertNull($konten->sitzung($sitzung));
        self::assertSame('Lena Noir', $konten->konto($alt)['name']);
        self::assertTrue($this->abgelehnt(fn () => $konten->pruefen('lena@example.invalid', 'fremdes-passwort', 'test')));
        self::assertSame($alt, $konten->pruefen('lena@example.invalid', self::PASSWORT, 'test2'));
    }

    public function testDerNameGehoertDemShop(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $anderer = $konten->registrieren('x@example.invalid', 'geheim-12345', true, 'Ivy');
        $shop = $this->shop('Ivy', 'ivy@example.invalid');
        $kontoId = (new Verbund($this->db))->kontoZu($shop);

        // Wer den Namen vorher trug, sucht sich einen neuen. Der Shop behaelt ihn.
        self::assertNull($konten->konto($anderer)['name']);
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($anderer, 'ivy')));
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($kontoId, 'neuername')));

        // Benennt das Team den Shop um, zieht das Konto mit.
        (new Anbieterinnen($this->db))->aendern($shop, ['pseudonym' => 'Ivy Lace', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1]);
        self::assertSame('Ivy Lace', $konten->konto($kontoId)['name']);

        // Private Angaben bleiben aenderbar, der Name nicht.
        $konten->profilAendern($kontoId, ['benutzername' => 'egal', 'vorname' => 'Iris'], null, '2026-12-10');
        self::assertSame('Ivy Lace', $konten->konto($kontoId)['name']);
        self::assertSame('Iris', $konten->konto($kontoId)['vorname']);
    }

    public function testNeuesPasswortGiltFuerBeidesUndBeendetSitzungen(): void
    {
        $shop = $this->shop('Zoe Seide', 'zoe@example.invalid');
        $konten = new Kaeuferkonten($this->db);
        $kontoId = (new Verbund($this->db))->kontoZu($shop);
        $sitzung = $konten->sitzungStarten($kontoId);

        (new AnbieterinZugang($this->db))->passwortAendern($shop, self::PASSWORT, 'noch-ein-langes-passwort', 'noch-ein-langes-passwort');

        self::assertNull($konten->sitzung($sitzung));
        self::assertSame($kontoId, $konten->pruefen('zoe@example.invalid', 'noch-ein-langes-passwort', 'test'));
    }

    public function testGesperrterShopOeffnetSichNichtUeberDasKonto(): void
    {
        $shop = $this->shop('Kira Nylon', 'kira@example.invalid');
        $verbund = new Verbund($this->db);
        $kontoId = $verbund->kontoZu($shop);

        (new AnbieterinZugang($this->db))->sperren($shop);

        self::assertNull($verbund->shopZu($kontoId));
        self::assertTrue($verbund->hatShop($kontoId));
    }

    public function testMitDemEigenenShopGehtNichts(): void
    {
        $eigener = $this->shop('Nora Samt', 'nora@example.invalid');
        $fremder = $this->shop('Tess Spitze', 'tess@example.invalid');
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET wuensche_an = 1');
        $kontoId = (new Verbund($this->db))->kontoZu($eigener);

        self::assertTrue($this->abgelehnt(fn () => (new Profil($this->db))->folgen($kontoId, $eigener)));
        self::assertTrue($this->abgelehnt(fn () => (new Chat($this->db))->unterhaltung($kontoId, $eigener)));
        self::assertTrue($this->abgelehnt(fn () => (new Wuensche($this->db))->anfragen($kontoId, $eigener, 'Ein Wunsch, lang genug beschrieben.')));

        // Bei anderen Shops ist die Verkaeuferin Kundin wie jede andere.
        self::assertTrue((new Profil($this->db))->folgen($kontoId, $fremder));
        self::assertTrue((new Chat($this->db))->unterhaltung($kontoId, $fremder) > 0);
    }

    public function testEinPostfachZeigtBeideSeiten(): void
    {
        $eigener = $this->shop('Nora Samt', 'nora@example.invalid');
        $fremder = $this->shop('Tess Spitze', 'tess@example.invalid');
        $kontoId = (new Verbund($this->db))->kontoZu($eigener);
        $kunde = (new Kaeuferkonten($this->db))->registrieren('kunde@example.invalid', 'geheim-12345', true, 'kunde1');
        $chat = new Chat($this->db);

        $chat->senden($chat->unterhaltung($kunde, $eigener), Chat::KAEUFER, 'Hallo Nora');
        $chat->senden($chat->unterhaltung($kontoId, $fremder), Chat::KAEUFER, 'Hallo Tess');

        $alle = $chat->fuerBeide($kontoId, $eigener);
        self::assertCount(2, $alle);
        $seiten = array_column($alle, 'basis', 'seite');
        self::assertSame('/mein-bereich/nachrichten', $seiten[Chat::ANBIETERIN]);
        self::assertSame('/konto/nachrichten', $seiten[Chat::KAEUFER]);
    }

    public function testNeueLoginAdresseZiehtDasKontoMit(): void
    {
        $shop = $this->shop('Mila Rosé', 'alt@example.invalid');
        $verbund = new Verbund($this->db);
        $kontoId = $verbund->kontoZu($shop);

        (new AnbieterinZugang($this->db))->einladen($shop, 'neu@example.invalid');

        self::assertSame($kontoId, $verbund->kontoZu($shop));
        self::assertSame('neu@example.invalid', (new Kaeuferkonten($this->db))->konto($kontoId)['email']);
    }

    public function testAusDemKontoWirdEinShop(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $kontoId = $konten->registrieren('nora@example.invalid', self::PASSWORT, true, 'nora_k');
        $v = new Verbund($this->db);

        self::assertSame(0, $v->offenePruefungen());
        $shopId = $v->eroeffnen($kontoId);

        $shop = $v->shopZu($kontoId);
        self::assertSame($shopId, (int) $shop['id']);
        self::assertSame('nora_k', $shop['pseudonym']);
        self::assertSame('nora@example.invalid', $shop['email']);
        // Erst nach der Altersprüfung taucht der Shop irgendwo auf.
        self::assertSame(Anbieterinnen::ALTER_OFFEN, $shop['alter_status']);
        self::assertSame([], (new Shop($this->db))->shops(false));
        self::assertSame(1, $v->offenePruefungen());
        // Dieselbe Anmeldung gilt auch am Shop-Eingang.
        self::assertSame($shopId, (new AnbieterinZugang($this->db))->anmelden('nora@example.invalid', self::PASSWORT, 'test'));
        // Der Name gehört jetzt dem Shop.
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($kontoId, 'anders')));
        self::assertTrue($this->abgelehnt(fn () => $v->eroeffnen($kontoId)));
    }

    public function testOhneBenutzernamenGibtEsKeinenShop(): void
    {
        $kontoId = (new Kaeuferkonten($this->db))->registrieren('ohne@example.invalid', self::PASSWORT, true);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET name = NULL WHERE id = ?', [$kontoId]);

        self::assertTrue($this->abgelehnt(fn () => (new Verbund($this->db))->eroeffnen($kontoId)));
    }

    public function testVergebenerShopNameWirdAbgelehnt(): void
    {
        $this->shop('Mila', 'mila@example.invalid');
        $kontoId = (new Kaeuferkonten($this->db))->registrieren('zweite@example.invalid', self::PASSWORT, true, 'zweite');
        $this->db->ausfuehren("UPDATE automat_kaeufer SET name = 'Mila' WHERE id = ?", [$kontoId]);

        self::assertTrue($this->abgelehnt(fn () => (new Verbund($this->db))->eroeffnen($kontoId)));
        self::assertFalse((new Verbund($this->db))->hatShop($kontoId));
    }
}
