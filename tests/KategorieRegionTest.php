<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;

/** Artikel-Kategorien zum Filtern und die Region im Profil aus der PLZ-Liste. */
final class KategorieRegionTest extends Testfall
{
    private function anbieterin(): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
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

    public function testKategorieWirdGespeichertUndFiltertDieSuche(): void
    {
        $a = $this->anbieterin();
        $shop = new Shop($this->db);
        $slip = $shop->anlegen($a, ['titel' => 'Spitzenslip', 'preis' => '30', 'status' => Shop::ONLINE, 'kategorie' => 'slips']);
        $socken = $shop->anlegen($a, ['titel' => 'Sportsocken', 'preis' => '15', 'status' => Shop::ONLINE, 'kategorie' => 'socken']);
        $ohne = $shop->anlegen($a, ['titel' => 'Ohne Kategorie', 'preis' => '20', 'status' => Shop::ONLINE]);

        self::assertSame('slips', $shop->finden($slip)['kategorie']);
        self::assertNull($shop->finden($ohne)['kategorie']);
        self::assertTrue($this->abgelehnt(fn () => $shop->anlegen($a, ['titel' => 'Falsch', 'preis' => '20', 'kategorie' => 'gibtsnicht'])));

        $ids = static fn (array $liste): array => array_map(static fn (array $r): int => (int) $r['id'], $liste);
        self::assertSame([$slip], $ids($shop->suchen(false, '', false, null, 50, 60, 'slips')));
        self::assertSame([$socken], $ids($shop->suchen(false, 'sport', false, null, 50, 60, 'socken')));
        self::assertCount(3, $shop->suchen(false));
        // Eine unbekannte Kategorie filtert nicht, statt alles auszublenden.
        self::assertCount(3, $shop->suchen(false, '', false, null, 50, 60, 'gibtsnicht'));

        $shop->aendern($slip, ['titel' => 'Spitzenslip', 'preis' => '30', 'status' => Shop::ONLINE, 'kategorie' => 'strings']);
        self::assertSame('strings', $shop->finden($slip)['kategorie']);
    }

    public function testRegionKommtAusDerPostleitzahl(): void
    {
        $a = $this->anbieterin();
        $profil = new Profil($this->db);
        $zeile = fn (): array => (array) $this->db->eine('SELECT land, plz, ort, schlagworte FROM automat_anbieterinnen WHERE id = ?', [$a]);

        $profil->aendern($a, ['plz' => '80331', 'land' => 'DE', 'ort' => 'irgendwas', 'schlagworte' => 'Spitze, Seide, spitze']);
        self::assertSame(['land' => 'DE', 'plz' => '80331', 'ort' => 'München', 'schlagworte' => 'Spitze, Seide'], $zeile());

        self::assertTrue($this->abgelehnt(fn () => $profil->aendern($a, ['plz' => '00000', 'land' => 'DE'])));
        self::assertSame('München', $zeile()['ort']);

        // Ohne PLZ bleibt der eingetragene Ort stehen (aeltere Profile), leer raeumt ihn weg.
        $profil->aendern($a, ['plz' => '', 'ort' => 'Raum Köln']);
        self::assertSame(['land' => null, 'plz' => null, 'ort' => 'Raum Köln', 'schlagworte' => null], $zeile());
        $profil->aendern($a, []);
        self::assertNull($zeile()['ort']);
    }
}
