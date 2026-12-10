<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Betreiber;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Standorte;
use MeinSlip\Domain\Automat\Stuecke;

/** Ein Shop-Artikel auf dem Weg durch den Automaten: anmelden, Eingang, einlegen, verkauft. */
final class AutomatArtikelTest extends Testfall
{
    private function shop(string $alter = Anbieterinnen::ALTER_GEPRUEFT): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => $alter, 'aktiv' => 1]);
    }

    private function automat(string $name = 'Köln'): int
    {
        return (new Standorte($this->db))->anlegen(['name' => $name, 'aktiv' => 1]);
    }

    /** @return array<string,mixed> */
    private function artikel(int $shop): array
    {
        $s = new Shop($this->db);

        return $s->finden($s->anlegen($shop, ['titel' => 'Roter String', 'preis' => '30', 'status' => Shop::ONLINE]));
    }

    public function testDerGanzeWeg(): void
    {
        $artikel = $this->artikel($this->shop());
        $automat = $this->automat();
        $s = new Stuecke($this->db);

        $id = $s->ausArtikel($artikel, $automat);
        $this->assertSame(Stuecke::ENTWURF, $s->finden($id)['status']);
        $this->assertSame($id, (int) $s->zuArtikel((int) $artikel['id'])['id']);
        $this->assertSame('Roter String', $s->finden($id)['artikel_titel']);

        $s->eingangBestaetigen($id);
        $this->assertSame(Stuecke::EINGEGANGEN, $s->finden($id)['status']);
        $this->assertNotNull($s->finden($id)['eingegangen_am']);

        $s->nachrichtSetzen($id, 'Viel Freude damit!');
        $s->einlegen($id, $automat);
        $this->assertSame(Stuecke::IM_AUTOMAT, $s->finden($id)['status']);
        $this->assertSame(Shop::ONLINE, (new Shop($this->db))->finden((int) $artikel['id'])['status']);

        $this->assertTrue($s->alsVerkauftMerken($id));
        $this->assertFalse($s->alsVerkauftMerken($id), 'Nur der erste Scan zählt.');
        $this->assertSame(Stuecke::VERKAUFT, $s->finden($id)['status']);
        $this->assertSame(Shop::VERKAUFT, (new Shop($this->db))->finden((int) $artikel['id'])['status']);
    }

    public function testOhneNachrichtKommtNichtsInDenAutomaten(): void
    {
        $artikel = $this->artikel($this->shop());
        $automat = $this->automat();
        $s = new Stuecke($this->db);
        $id = $s->ausArtikel($artikel, $automat);
        $s->eingangBestaetigen($id);

        $this->expectException(AutomatFehler::class);
        $s->einlegen($id, $automat);
    }

    public function testEinArtikelNurEinmalUndNurMitAutomat(): void
    {
        $artikel = $this->artikel($this->shop());
        $automat = $this->automat();
        $s = new Stuecke($this->db);
        $s->ausArtikel($artikel, $automat);

        try {
            $s->ausArtikel($artikel, $automat);
            $this->fail('Doppelt angemeldet.');
        } catch (AutomatFehler) {
        }
        $this->expectException(AutomatFehler::class);
        $s->ausArtikel($this->artikel($this->shop()), 9999);
    }

    public function testZurueckziehenNurSolangeNichtAngekommen(): void
    {
        $shop = $this->shop();
        $artikel = $this->artikel($shop);
        $automat = $this->automat();
        $s = new Stuecke($this->db);

        $id = $s->ausArtikel($artikel, $automat);
        $s->zurueckziehen($id, $shop);
        $this->assertNull($s->zuArtikel((int) $artikel['id']));

        $id = $s->ausArtikel($artikel, $automat);
        $s->eingangBestaetigen($id);
        $this->expectException(AutomatFehler::class);
        $s->zurueckziehen($id, $shop);
    }

    public function testMitarbeiterSehenNurIhreAutomaten(): void
    {
        $koeln = $this->automat();
        $berlin = $this->automat('Berlin');
        $konto = (new Kaeuferkonten($this->db))->registrieren('auffueller@example.invalid', 'geheim-12345', true);
        $b = new Betreiber($this->db);

        $b->zuweisen($koeln, 'Auffueller@example.invalid');
        $b->zuweisen($koeln, 'auffueller@example.invalid');
        $this->assertSame([$koeln], $b->standorteVon($konto));
        $this->assertTrue($b->darf($konto, $koeln));
        $this->assertFalse($b->darf($konto, $berlin));

        $s = new Stuecke($this->db);
        $shop = $this->shop();
        $s->ausArtikel($this->artikel($shop), $koeln);
        $s->ausArtikel($this->artikel($shop), $berlin);
        $this->assertCount(1, $s->fuerStandorte($b->standorteVon($konto)));

        $b->entfernen($koeln, $konto);
        $this->assertSame([], $b->standorteVon($konto));

        $this->expectException(AutomatFehler::class);
        $b->zuweisen($koeln, 'niemand@example.invalid');
    }
}
