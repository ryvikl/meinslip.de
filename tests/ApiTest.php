<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\ApiSchluessel;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\NichtGefunden;
use MeinSlip\Domain\Automat\Schnittstelle;
use MeinSlip\Domain\Automat\Shop;

final class ApiTest extends Testfall
{
    private function shop(string $name = 'Mila', string $alter = Anbieterinnen::ALTER_GEPRUEFT): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => $alter, 'aktiv' => 1]);
    }

    private function schnittstelle(int $shop): Schnittstelle
    {
        return new Schnittstelle($this->db, ['id' => $shop, 'pseudonym' => 'Mila'], 'https://example.invalid');
    }

    public function testSchluesselFuehrtZumShopUndLiegtNurAlsHashVor(): void
    {
        $shop = $this->shop();
        $s = new ApiSchluessel($this->db);
        $neu = $s->anlegen($shop, 'ChatGPT');

        $this->assertTrue(str_starts_with($neu['token'], ApiSchluessel::VORSATZ));
        $this->assertSame($shop, (int) $s->shopZu($neu['token'])['id']);
        $this->assertNull($s->shopZu('msk_' . str_repeat('0', 48)));
        $this->assertNull($s->shopZu(null));
        $this->assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM automat_api_schluessel WHERE token_hash = ? OR anfang = ?', [$neu['token'], $neu['token']]));
        $this->assertNotNull($s->von($shop)[0]['zuletzt_benutzt_am']);
    }

    public function testGeloeschterSchluesselGiltNichtMehr(): void
    {
        $shop = $this->shop();
        $fremd = $this->shop('Lena');
        $s = new ApiSchluessel($this->db);
        $neu = $s->anlegen($shop, 'Skript');

        $s->loeschen($fremd, $neu['id']);
        $this->assertNotNull($s->shopZu($neu['token']), 'Ein fremder Shop darf den Schlüssel nicht löschen.');

        $s->loeschen($shop, $neu['id']);
        $this->assertNull($s->shopZu($neu['token']));
    }

    public function testGesperrterShopKommtNichtRein(): void
    {
        $shop = $this->shop('Zu', Anbieterinnen::ALTER_ABGELEHNT);
        $s = new ApiSchluessel($this->db);
        $neu = $s->anlegen($shop, 'Alt');

        $this->assertNull($s->shopZu($neu['token']));
    }

    public function testHoechstzahlUndName(): void
    {
        $shop = $this->shop();
        $s = new ApiSchluessel($this->db);
        for ($i = 0; $i < ApiSchluessel::MAX_JE_SHOP; $i++) {
            $s->anlegen($shop, 'Nr ' . $i);
        }
        try {
            $s->anlegen($shop, 'Zu viel');
            $this->fail('Die Höchstzahl wurde nicht geprüft.');
        } catch (AutomatFehler) {
        }
        $this->expectException(AutomatFehler::class);
        $s->anlegen($this->shop('Lena'), '  ');
    }

    public function testArtikelAnlegenUndTeilweiseAendern(): void
    {
        $api = $this->schnittstelle($this->shop());
        $neu = $api->artikelAnlegen(['titel' => 'Schwarzer Slip', 'preis' => 35, 'kategorie' => 'slips', 'unbekannt' => 'x']);

        $this->assertSame(Shop::ENTWURF, $neu['status']);
        $this->assertSame(3500, $neu['preis_cent']);
        $this->assertTrue(str_ends_with($neu['url'], '/' . $neu['id']));

        $danach = $api->artikelAendern($neu['id'], ['preis' => '29,90', 'status' => Shop::ONLINE]);
        $this->assertSame(2990, $danach['preis_cent']);
        $this->assertSame(Shop::ONLINE, $danach['status']);
        $this->assertSame('Schwarzer Slip', $danach['titel']);
        $this->assertSame('slips', $danach['kategorie']);
        $this->assertCount(1, $api->artikelListe());
    }

    public function testFormularregelnGeltenAuchHier(): void
    {
        $api = $this->schnittstelle($this->shop());

        $this->expectException(AutomatFehler::class);
        $api->artikelAnlegen(['titel' => 'ab', 'preis' => '35']);
    }

    public function testFremderArtikelIstNichtDa(): void
    {
        $mila = $this->schnittstelle($this->shop());
        $lena = $this->schnittstelle($this->shop('Lena'));
        $id = $lena->artikelAnlegen(['titel' => 'Roter String', 'preis' => '30'])['id'];

        try {
            $mila->artikel($id);
            $this->fail('Fremder Artikel war lesbar.');
        } catch (NichtGefunden) {
        }
        try {
            $mila->artikelAendern($id, ['titel' => 'Gekapert']);
            $this->fail('Fremder Artikel war änderbar.');
        } catch (NichtGefunden) {
        }
        $this->assertSame('Roter String', $lena->artikel($id)['titel']);
        $this->assertSame([], $mila->artikelListe());
    }

    public function testBeitragAnlegen(): void
    {
        $shop = $this->shop();
        $api = $this->schnittstelle($shop);
        $neu = $api->beitragAnlegen(['text' => ' Neu im Shop! ', 'nur_follower' => true]);

        $zeile = $this->db->eine('SELECT * FROM automat_beitraege WHERE id = ?', [$neu['id']]);
        $this->assertSame('Neu im Shop!', $zeile['text']);
        $this->assertSame($shop, (int) $zeile['anbieterin_id']);
        $this->assertSame(1, (int) $zeile['nur_follower']);

        $this->expectException(AutomatFehler::class);
        $api->beitragAnlegen(['text' => '']);
    }
}
