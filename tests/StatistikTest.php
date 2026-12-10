<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Statistik;

final class StatistikTest extends Testfall
{
    private const VID = '11111111-1111-4111-8111-111111111111';
    private const SID = '22222222-2222-4222-8222-222222222222';

    /** Ereigniskennungen sind im Browser Zufalls-UUIDs; hier reicht eine feste je Kuerzel. */
    private static function id(string $kurz): string
    {
        return substr(md5($kurz), 0, 8) . '-0000-4000-8000-000000000000';
    }

    /** @param list<array<string,mixed>> $ereignisse */
    private function stapel(array $ereignisse, string $sid = self::SID, string $vid = self::VID): array
    {
        return [
            'vid' => $vid, 'sid' => $sid,
            'meta' => ['herkunft' => 'https://www.instagram.com/p/abc?x=1', 'abfrage' => '?utm_source=insta&utm_campaign=start', 'breite' => 390, 'sprache' => 'de-DE'],
            'ereignisse' => $ereignisse,
        ];
    }

    public function testPfadWirdVonGeheimemBefreit(): void
    {
        self::assertSame('/s/*', Statistik::pfad('/s/ABCD-1234?x=1'));
        self::assertSame('/kaufen', Statistik::pfad('/kaufen?utm_source=a'));
        self::assertSame('/', Statistik::pfad(''));
    }

    public function testBotsWerdenErkannt(): void
    {
        self::assertTrue(Statistik::istBot('Mozilla/5.0 (compatible; Googlebot/2.1)'));
        self::assertTrue(Statistik::istBot(''));
        self::assertFalse(Statistik::istBot('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1'));
    }

    public function testErfassenLegtSitzungAnUndZaehltNichtsDoppelt(): void
    {
        $s = new Statistik($this->db);
        $ereignisse = [
            ['id' => self::id('a1'), 'art' => 'seite', 'pfad' => '/'],
            ['id' => self::id('a2'), 'art' => 'klick', 'pfad' => '/', 'text' => 'Automat finden', 'ziel' => '/automat', 'tag' => 'a'],
            ['id' => self::id('a3'), 'art' => 'aktiv', 'pfad' => '/', 'ms' => 4000],
            ['id' => self::id('a4'), 'art' => 'unsinn', 'pfad' => '/'],
        ];

        self::assertSame(3, $s->erfassen($this->stapel($ereignisse), 'meinslip.de', null, '2026-06-15 10:00:00'));
        // Derselbe Stapel noch einmal, etwa weil der Browser ihn wiederholt.
        self::assertSame(0, $s->erfassen($this->stapel($ereignisse), 'meinslip.de', null, '2026-06-15 10:00:05'));
        self::assertSame(1, $s->erfassen($this->stapel([['id' => self::id('b1'), 'art' => 'seite', 'pfad' => '/kaufen']]), 'meinslip.de', null, '2026-06-15 10:01:00'));

        $z = $this->db->eine('SELECT * FROM web_sitzungen WHERE kennung = ?', [self::SID]);
        self::assertSame(2, (int) $z['seitenaufrufe']);
        self::assertSame(1, (int) $z['klicks']);
        self::assertSame(4000, (int) $z['aktiv_ms']);
        self::assertSame('/', $z['einstieg']);
        self::assertSame('/kaufen', $z['ausstieg']);
        self::assertSame('insta', $z['utm_quelle']);
        self::assertSame('handy', $z['geraet']);
        // Vom Verweis bleibt nur der Host, nie der Pfad.
        self::assertSame('instagram.com', preg_replace('~^www\.~', '', (string) $z['herkunft']));
    }

    public function testUngueltigeKennungWirdVerworfen(): void
    {
        $s = new Statistik($this->db);

        self::assertSame(0, $s->erfassen($this->stapel([['id' => self::id('a1'), 'art' => 'seite', 'pfad' => '/']], 'kaputt'), '', null));
        self::assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM web_ereignisse'));
    }

    public function testUebersichtUndWiderruf(): void
    {
        $s = new Statistik($this->db);
        $jetzt = new \DateTimeImmutable('2026-06-15 12:00:00', new \DateTimeZone('Europe/Berlin'));
        $s->erfassen($this->stapel([
            ['id' => self::id('a1'), 'art' => 'seite', 'pfad' => '/'],
            ['id' => self::id('a2'), 'art' => 'scroll', 'pfad' => '/', 'pct' => 50],
            ['id' => self::id('a3'), 'art' => 'seite', 'pfad' => '/kaufen'],
        ]), '', null, '2026-06-15 08:00:00');
        $s->erfassen($this->stapel([['id' => self::id('c1'), 'art' => 'seite', 'pfad' => '/']], '33333333-3333-4333-8333-333333333333', '44444444-4444-4444-8444-444444444444'), '', null, '2026-06-14 08:00:00');
        $s->reichweite('/kaufen?x=1', '2026-06-15');
        $s->reichweite('/kaufen', '2026-06-15');

        $u = $s->uebersicht(7, $jetzt);

        self::assertSame(2, (int) $u['jetzt']['besucher']);
        self::assertSame(3, (int) $u['jetzt']['aufrufe']);
        self::assertSame(1, (int) $u['jetzt']['absprung']);
        self::assertCount(7, $u['verlauf']);
        self::assertSame(2, $u['trichter']['start']);
        self::assertSame(1, $u['trichter']['kaufen']);
        self::assertArrayHasKey('stoebern', $u['trichter']);
        self::assertArrayHasKey('shop', $u['trichter']);
        self::assertSame(1, $u['scroll'][50]);
        self::assertSame(0, $u['scroll'][75]);
        self::assertSame(2, $u['reichweite']);

        $s->vergessen(self::VID);

        self::assertSame(1, (int) $this->db->wert('SELECT COUNT(*) FROM web_sitzungen'));
        self::assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM web_ereignisse WHERE besucher = ?', [self::VID]));
    }

    public function testAufraeumenLoeschtAltes(): void
    {
        $s = new Statistik($this->db);
        $s->erfassen($this->stapel([['id' => self::id('a1'), 'art' => 'seite', 'pfad' => '/']]), '', null, '2024-01-01 08:00:00');

        $s->aufraeumen('2026-06-15 08:00:00');

        self::assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM web_sitzungen'));
        self::assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM web_ereignisse'));
    }
}
