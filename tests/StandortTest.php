<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Postleitzahlen;
use MeinSlip\Domain\Automat\Shop;

final class StandortTest extends Testfall
{
    private function anbieterin(string $name): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
    }

    /** @param array<string,mixed> $mehr */
    private function artikel(int $anbieterin, string $titel, array $mehr = []): int
    {
        return (new Shop($this->db))->anlegen($anbieterin, ['titel' => $titel, 'preis' => '30', 'status' => Shop::ONLINE] + $mehr);
    }

    public function testPostleitzahlenFindenUndVorschlagen(): void
    {
        $p = new Postleitzahlen();

        self::assertSame('München', $p->zuPlz('80331', 'DE')[0]['ort']);
        self::assertSame([], $p->zuPlz('80331', 'CH'));
        self::assertSame('CH', $p->finden('8001 Zürich')['land']);
        self::assertSame('Zürich', $p->finden('zuerich')['ort']);
        self::assertNull($p->finden('Gibtesnicht'));

        $vor = $p->vorschlaege('803', 'DE');
        self::assertTrue($vor !== [] && str_starts_with($vor[0]['plz'], '803'));
        self::assertSame([], $p->vorschlaege('8'));
        self::assertSame('Salzburg', $p->vorschlaege('Salzbu', 'AT')[0]['ort']);
    }

    public function testStandortWirdGeprueft(): void
    {
        $o = Shop::standort(['land' => 'DE', 'plz' => '80331', 'uebergabe' => true]);
        self::assertSame(['DE', '80331', 'München', 1], [$o['land'], $o['plz'], $o['ort'], $o['uebergabe']]);
        self::assertSame(481345, $o['lat_e4']);

        self::assertNull(Shop::standort([])['plz']);

        foreach ([['plz' => '00000', 'land' => 'DE'], ['uebergabe' => true]] as $falsch) {
            try {
                Shop::standort($falsch);
                self::fail('Haette abgelehnt werden muessen.');
            } catch (AutomatFehler) {
                self::assertTrue(true);
            }
        }
    }

    public function testSucheNachUmkreisUndUebergabe(): void
    {
        $a = $this->anbieterin('Mila');
        $this->artikel($a, 'Spitze in München', ['land' => 'DE', 'plz' => '80331', 'uebergabe' => true]);
        $this->artikel($a, 'Seide in Augsburg', ['land' => 'DE', 'plz' => '86150']);
        $this->artikel($a, 'Baumwolle in Hamburg', ['land' => 'DE', 'plz' => '20095', 'uebergabe' => true]);
        $this->artikel($a, 'Ohne Ort');
        $shop = new Shop($this->db);
        $muenchen = (new Postleitzahlen())->finden('80331');

        $nah = $shop->suchen(false, '', false, $muenchen, 100);
        self::assertSame(['Spitze in München', 'Seide in Augsburg'], array_column($nah, 'titel'));

        $uebergabe = $shop->suchen(false, '', true, $muenchen, 100);
        self::assertSame(['Spitze in München'], array_column($uebergabe, 'titel'));

        self::assertCount(2, $shop->suchen(false, '', true));
        self::assertSame(['Seide in Augsburg'], array_column($shop->suchen(false, 'seide'), 'titel'));
        self::assertCount(4, $shop->suchen(false, 'mila'));
    }
}
