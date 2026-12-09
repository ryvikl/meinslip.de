<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Stories;

final class StoriesTest extends Testfall
{
    private function story(int $anbieterinId, string $am): int
    {
        return $this->db->einfuegen('automat_stories', [
            'anbieterin_id' => $anbieterinId, 'bild' => 'gibtesnicht.jpg', 'vorschau' => 'gibtesnicht-v.jpg', 'text' => 'Hallo', 'angelegt_am' => $am,
        ]);
    }

    private function anbieterin(string $name): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
    }

    public function testOhneFotoGibtEsKeineStory(): void
    {
        try {
            (new Stories($this->db))->anlegen($this->anbieterin('Mila'), null, 'Nur Text');
            self::fail('Haette abgelehnt werden muessen.');
        } catch (AutomatFehler) {
            self::assertTrue(true);
        }
    }

    public function testNach24StundenIstDieStoryWeg(): void
    {
        $a = $this->anbieterin('Mila');
        $alt = $this->story($a, '2026-12-08 10:00:00');
        $neu = $this->story($a, '2026-12-09 09:00:00');
        $s = new Stories($this->db);
        $jetzt = '2026-12-09 12:00:00';

        self::assertCount(1, $s->von($a, null, $jetzt));
        self::assertNull($s->finden($alt, $jetzt));
        self::assertTrue($s->hat($a, $jetzt));
        self::assertSame(1, $s->aufraeumen($jetzt));
        self::assertSame(1, (int) $this->db->wert('SELECT COUNT(*) FROM automat_stories'));
        self::assertFalse($s->hat($a, '2026-12-11 12:00:00'));
        self::assertSame($neu, (int) $s->von($a, null, $jetzt)[0]['id']);
    }

    public function testLeisteZeigtUngeseheneUndGefolgteZuerst(): void
    {
        $mila = $this->anbieterin('Mila');
        $lena = $this->anbieterin('Lena');
        $k = (new Kaeuferkonten($this->db))->registrieren('k@example.invalid', 'geheim-12345', true, 'jonas');
        $jetzt = '2026-12-09 12:00:00';
        $m1 = $this->story($mila, '2026-12-09 10:00:00');
        $this->story($lena, '2026-12-09 11:00:00');
        (new Profil($this->db))->folgen($k, $mila);
        $s = new Stories($this->db);

        $leiste = $s->leiste(false, $k, $jetzt);
        self::assertSame(['Mila', 'Lena'], array_column($leiste, 'pseudonym'));
        self::assertTrue($leiste[0]['offen']);

        $s->gesehen($m1, $k);
        $s->gesehen($m1, $k);
        self::assertSame(1, (int) $s->von($mila, $k, $jetzt)[0]['blicke']);
        $leiste = $s->leiste(false, $k, $jetzt);
        self::assertSame(['Lena', 'Mila'], array_column($leiste, 'pseudonym'));
        self::assertFalse($leiste[1]['offen']);
    }

    public function testLoeschenNurDieEigene(): void
    {
        $mila = $this->anbieterin('Mila');
        $lena = $this->anbieterin('Lena');
        $id = $this->story($mila, gmdate('Y-m-d H:i:s'));
        $s = new Stories($this->db);

        $s->loeschen($id, $lena);
        self::assertNotNull($s->finden($id));
        $s->loeschen($id, $mila);
        self::assertNull($s->finden($id));
    }
}
