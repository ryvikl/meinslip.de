<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Postleitzahlen;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;

final class ProfilTest extends Testfall
{
    private function anbieterin(string $name = 'Mila', bool $test = false): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], $test);
    }

    private function kaeufer(string $mail = 'kunde@example.invalid'): int
    {
        return (new Kaeuferkonten($this->db))->registrieren($mail, 'geheim-12345', true);
    }

    public function testAngabenUndStatus(): void
    {
        $id = $this->anbieterin();
        $p = new Profil($this->db);

        $p->aendern($id, ['vorstellung' => ' Hallo ', 'ort' => "Raum\n Köln", 'schlagworte' => 'Spitze, #Seide, spitze, ' . str_repeat('x', 40), 'pause' => true]);
        $p->statusSetzen($id, '  Neu am   Freitag ');

        $a = (new Anbieterinnen($this->db))->finden($id);
        self::assertSame('Hallo', $a['vorstellung']);
        self::assertSame('Raum Köln', $a['ort']);
        self::assertSame('Neu am Freitag', $a['status_text']);
        self::assertSame(1, (int) $a['pause']);
        self::assertSame(['Spitze', 'Seide', str_repeat('x', 24)], Profil::schlagworte($a['schlagworte']));

        $p->statusSetzen($id, '   ');
        self::assertNull((new Anbieterinnen($this->db))->finden($id)['status_text']);
    }

    public function testBeitragHerzUndFolgen(): void
    {
        $a = $this->anbieterin();
        $k = $this->kaeufer();
        $p = new Profil($this->db);

        $b = $p->beitragAnlegen($a, 'Hallo zusammen');
        self::assertTrue($p->herz($b, $k));
        self::assertTrue($p->folgen($k, $a));

        $liste = $p->beitraege($a, $k);
        self::assertSame(1, (int) $liste[0]['herzen']);
        self::assertSame(1, (int) $liste[0]['meins']);
        self::assertSame(['beitraege' => 1, 'artikel' => 0, 'verkauft' => 0, 'follower' => 1], $p->zahlen($a));
        self::assertSame([$k], array_map(static fn (array $f): int => (int) $f['id'], $p->follower($a)));
        self::assertSame([$a], array_map(static fn (array $g): int => (int) $g['id'], $p->gefolgt($k)));

        self::assertFalse($p->herz($b, $k));
        self::assertFalse($p->folgen($k, $a));
        self::assertSame(0, $p->zahlen($a)['follower']);
        self::assertSame([], $p->follower($a));
    }

    public function testLeererBeitragWirdAbgelehnt(): void
    {
        $this->expectException(AutomatFehler::class);
        (new Profil($this->db))->beitragAnlegen($this->anbieterin(), '   ');
    }

    public function testFremderBeitragLaesstSichNichtLoeschen(): void
    {
        $a = $this->anbieterin();
        $andere = $this->anbieterin('Lena');
        $p = new Profil($this->db);
        $b = $p->beitragAnlegen($a, 'Meins');

        $p->beitragLoeschen($b, $andere);
        self::assertNotNull($p->beitrag($b));

        $p->beitragLoeschen($b, $a);
        self::assertNull($p->beitrag($b));
    }

    public function testTimelineZeigtNurSichtbareUndFiltertNachFolgen(): void
    {
        $a = $this->anbieterin();
        $b = $this->anbieterin('Lena');
        $test = $this->anbieterin('Probe', true);
        $k = $this->kaeufer();
        $p = new Profil($this->db);
        $p->beitragAnlegen($a, 'eins');
        $p->beitragAnlegen($b, 'zwei');
        $p->beitragAnlegen($test, 'nur Vorschau');
        $p->folgen($k, $b);

        self::assertCount(2, $p->timeline(false));
        self::assertCount(3, $p->timeline(true));
        $folge = $p->timeline(false, $k, $k);
        self::assertCount(1, $folge);
        self::assertSame('zwei', $folge[0]['text']);
    }

    public function testWischenMerktUndBlendetAus(): void
    {
        $a = $this->anbieterin();
        $k = $this->kaeufer();
        $shop = new Shop($this->db);
        $eins = $shop->anlegen($a, ['titel' => 'Eins', 'beschreibung' => '', 'preis' => '20,00', 'versand' => '', 'status' => Shop::ONLINE]);
        $zwei = $shop->anlegen($a, ['titel' => 'Zwei', 'beschreibung' => '', 'preis' => '25,00', 'versand' => '', 'status' => Shop::ONLINE]);
        $p = new Profil($this->db);

        self::assertCount(2, $p->stapel(false, $k));
        $p->wischen($k, $eins, true);
        $p->wischen($k, $zwei, false);

        self::assertCount(0, $p->stapel(false, $k));
        self::assertCount(2, $p->stapel(false, null));
        self::assertSame('Eins', $p->merkliste($k)[0]['titel']);
        self::assertCount(1, $p->merkliste($k));

        $p->stapelZuruecksetzen($k);
        self::assertCount(1, $p->stapel(false, $k));
        self::assertSame('Zwei', $p->stapel(false, $k)[0]['titel']);
    }

    public function testEigenerShopFehltImStapel(): void
    {
        $eigen = $this->anbieterin('Mila');
        $fremd = $this->anbieterin('Lena');
        $k = $this->kaeufer();
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET kaeufer_id = ? WHERE id = ?', [$k, $eigen]);
        $shop = new Shop($this->db);
        $shop->anlegen($eigen, ['titel' => 'Meins', 'beschreibung' => '', 'preis' => '20,00', 'versand' => '', 'status' => Shop::ONLINE]);
        $shop->anlegen($fremd, ['titel' => 'Fremd', 'beschreibung' => '', 'preis' => '25,00', 'versand' => '', 'status' => Shop::ONLINE]);
        $p = new Profil($this->db);

        // Über das Konto: Der verbundene Shop bleibt draußen.
        self::assertSame(['Fremd'], array_column($p->stapel(false, $k), 'titel'));
        // Nur als Shop angemeldet: Die Route nennt den Shop selbst.
        self::assertSame(['Fremd'], array_column($p->stapel(false, null, 20, null, 50, null, $eigen), 'titel'));
        // Gäste und andere Konten sehen beide.
        self::assertCount(2, $p->stapel(false, null));
        self::assertCount(2, $p->stapel(false, $this->kaeufer('andere@example.invalid')));
    }

    public function testStapelImUmkreis(): void
    {
        $a = $this->anbieterin();
        $k = $this->kaeufer();
        $shop = new Shop($this->db);
        $orte = new Postleitzahlen();
        $shop->anlegen($a, ['titel' => 'München', 'beschreibung' => '', 'preis' => '20,00', 'versand' => '', 'status' => Shop::ONLINE, 'plz' => '80331']);
        $shop->anlegen($a, ['titel' => 'Köln', 'beschreibung' => '', 'preis' => '20,00', 'versand' => '', 'status' => Shop::ONLINE, 'plz' => '50667']);
        $shop->anlegen($a, ['titel' => 'Ohne Ort', 'beschreibung' => '', 'preis' => '20,00', 'versand' => '', 'status' => Shop::ONLINE]);
        $p = new Profil($this->db);

        self::assertSame(['wo' => '', 'umkreis' => 50], $p->umkreis($k));
        $p->umkreisSetzen($k, '80331', 25, $orte);
        $wahl = $p->umkreis($k);
        self::assertSame(25, $wahl['umkreis']);
        self::assertTrue(str_starts_with($wahl['wo'], '80331 '));

        $mitte = $orte->finden($wahl['wo']);
        $nah = $p->stapel(false, $k, 20, $mitte, $wahl['umkreis'], $orte);
        self::assertSame(['München'], array_column($nah, 'titel'));
        self::assertTrue((float) $nah[0]['entfernung'] < 5);
        self::assertCount(3, $p->stapel(false, $k));

        // Fehlt der Ort am Stück, zählt die Postleitzahl des Shops.
        $this->db->ausfuehren("UPDATE automat_anbieterinnen SET land = 'DE', plz = '80331' WHERE id = ?", [$a]);
        self::assertSame(['Ohne Ort', 'München'], array_column($p->stapel(false, $k, 20, $mitte, 25, $orte), 'titel'));

        $p->umkreisSetzen($k, '', 25, $orte);
        self::assertSame('', $p->umkreis($k)['wo']);
    }

    public function testUnbekannterOrtWirdAbgelehnt(): void
    {
        $k = $this->kaeufer();
        $this->expectException(AutomatFehler::class);
        (new Profil($this->db))->umkreisSetzen($k, 'Xyzzyhausen', 50);
    }
}
