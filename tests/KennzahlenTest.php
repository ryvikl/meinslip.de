<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Kennzahlen;
use MeinSlip\Domain\Automat\Stuecke;

final class KennzahlenTest extends Testfall
{
    private function stueck(int $anbieterin, string $status, ?string $verkauftAm = null, bool $test = false): int
    {
        $id = (new Stuecke($this->db))->anlegen([
            'anbieterin_id' => $anbieterin,
            'artikelnummer' => '',
            'preis_cent' => 4000,
            'nachricht_text' => 'Hallo',
        ], $test);
        $this->db->ausfuehren('UPDATE automat_stuecke SET status = ?, verkauft_am = ? WHERE id = ?', [$status, $verkauftAm, $id]);

        return $id;
    }

    public function testUebersichtZaehltVerkaeufeNachTagUndLaesstTestdatenWeg(): void
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1]);
        $jetzt = new \DateTimeImmutable('2026-06-15 12:00:00', new \DateTimeZone('Europe/Berlin'));

        $this->stueck($a, Stuecke::VERKAUFT, '2026-06-15 08:00:00');
        $this->stueck($a, Stuecke::VERKAUFT, '2026-06-10 08:00:00');
        // 23:30 UTC ist in Deutschland schon der naechste Tag.
        $this->stueck($a, Stuecke::VERKAUFT, '2026-06-01 23:30:00');
        // Liegt im Zeitraum davor.
        $this->stueck($a, Stuecke::VERKAUFT, '2026-05-01 10:00:00');
        $this->stueck($a, Stuecke::IM_AUTOMAT);
        $this->stueck($a, Stuecke::VERKAUFT, '2026-06-15 09:00:00', true);

        $k = (new Kennzahlen($this->db))->uebersicht(false, 30, $jetzt);

        self::assertSame(4, $k['verkauft']);
        self::assertSame(16000, $k['umsatz_cent']);
        self::assertSame(1, $k['im_automat']);
        self::assertSame(3, $k['verkauft_30']);
        self::assertSame(1, $k['verkauft_davor']);
        self::assertCount(30, $k['tage']);
        self::assertSame('2026-06-15', $k['tage'][29]['tag']);
        self::assertSame(1, $k['tage'][29]['anzahl']);

        $proTag = array_column($k['tage'], 'anzahl', 'tag');
        self::assertSame(1, $proTag['2026-06-02']);
        self::assertSame(0, $proTag['2026-06-01']);
        self::assertSame('Mila', $k['anbieterinnen'][0]['pseudonym']);

        $mitTest = (new Kennzahlen($this->db))->uebersicht(true, 30, $jetzt);
        self::assertSame(5, $mitTest['verkauft']);
        self::assertSame(2, $mitTest['tage'][29]['anzahl']);
    }
}
