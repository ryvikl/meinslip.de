<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anmeldecodes;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;

final class AnmeldecodesTest extends Testfall
{
    private const JETZT = '2026-06-15 10:00:00';

    private function konto(): int
    {
        return (new Kaeuferkonten($this->db))->registrieren('kunde@example.invalid', 'geheim-12345', true);
    }

    public function testCodeMeldetAnUndGiltNurEinmal(): void
    {
        $id = $this->konto();
        $codes = new Anmeldecodes($this->db);

        $code = $codes->anfordern(' Kunde@Example.invalid ', '1.2.3.4', self::JETZT);

        self::assertSame(1, preg_match('~^\d{6}$~', (string) $code));
        self::assertSame(['kaeufer' => $id, 'anbieterin' => null], $codes->einloesen('kunde@example.invalid', (string) $code, '2026-06-15 10:05:00'));

        $this->expectException(AutomatFehler::class);
        $codes->einloesen('kunde@example.invalid', (string) $code, '2026-06-15 10:06:00');
    }

    public function testOhneKontoGibtEsKeinenCode(): void
    {
        self::assertNull((new Anmeldecodes($this->db))->anfordern('niemand@example.invalid', '1.2.3.4', self::JETZT));
        self::assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM automat_anmeldecodes'));
    }

    public function testAbgelaufenerCodeGiltNicht(): void
    {
        $this->konto();
        $codes = new Anmeldecodes($this->db);
        $code = (string) $codes->anfordern('kunde@example.invalid', '1.2.3.4', self::JETZT);

        $this->expectException(AutomatFehler::class);
        $codes->einloesen('kunde@example.invalid', $code, '2026-06-15 10:16:00');
    }

    public function testNachFuenfFalschenEingabenIstDerCodeVerbrannt(): void
    {
        $this->konto();
        $codes = new Anmeldecodes($this->db);
        $code = (string) $codes->anfordern('kunde@example.invalid', '1.2.3.4', self::JETZT);
        $falsch = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            try {
                $codes->einloesen('kunde@example.invalid', $falsch, self::JETZT);
                self::fail('Falscher Code wurde angenommen.');
            } catch (AutomatFehler) {
            }
        }

        $this->expectException(AutomatFehler::class);
        $codes->einloesen('kunde@example.invalid', $code, self::JETZT);
    }

    public function testHoechstensDreiCodesJeAdresse(): void
    {
        $this->konto();
        $codes = new Anmeldecodes($this->db);

        for ($i = 0; $i < 3; $i++) {
            self::assertNotNull($codes->anfordern('kunde@example.invalid', '1.2.3.' . $i, self::JETZT));
        }
        self::assertNull($codes->anfordern('kunde@example.invalid', '1.2.3.9', self::JETZT));
    }
}
