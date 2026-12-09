<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Glocke;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;

final class GlockeTest extends Testfall
{
    private function anbieterin(string $name = 'Mila'): int
    {
        return (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
    }

    private function kaeufer(string $mail): int
    {
        return (new Kaeuferkonten($this->db))->registrieren($mail, 'geheim-12345', true);
    }

    public function testAnbieterinSiehtFollowerUndGebuendelteHerzen(): void
    {
        $a = $this->anbieterin();
        $k1 = $this->kaeufer('eins@example.invalid');
        $k2 = $this->kaeufer('zwei@example.invalid');
        $p = new Profil($this->db);
        $g = new Glocke($this->db);

        $b = $p->beitragAnlegen($a, 'Hallo zusammen');
        $p->herz($b, $k1);
        $p->herz($b, $k2);
        $p->folgen($k1, $a);

        $liste = $g->fuerAnbieterin($a);
        $arten = array_column($liste, 'art');
        sort($arten);
        self::assertSame(['folgt', 'herz'], $arten);
        $herz = array_values(array_filter($liste, static fn (array $e): bool => $e['art'] === 'herz'))[0];
        self::assertSame(2, $herz['anzahl']);
        self::assertSame(2, $g->neu(null, $a));

        // Nach dem Blick ist nichts mehr neu, die Eintraege bleiben stehen.
        $g->gesehen(null, $a, gmdate('Y-m-d H:i:s', time() + 5));
        self::assertSame(0, $g->neu(null, $a));
        self::assertCount(2, $g->fuerAnbieterin($a));

        // Herz zurueckgenommen: der Eintrag schrumpft mit.
        $p->herz($b, $k2);
        $herz = array_values(array_filter($g->fuerAnbieterin($a), static fn (array $e): bool => $e['art'] === 'herz'))[0];
        self::assertSame(1, $herz['anzahl']);
    }

    public function testKaeuferSiehtNurGefolgteShopsUndNurNeuesSeitDemFolgen(): void
    {
        $a = $this->anbieterin('Mila');
        $fremd = $this->anbieterin('Lena');
        $k = $this->kaeufer('kunde@example.invalid');
        $p = new Profil($this->db);
        $g = new Glocke($this->db);

        $alt = $p->beitragAnlegen($a, 'Von frueher');
        $this->db->ausfuehren('UPDATE automat_beitraege SET angelegt_am = ? WHERE id = ?', [gmdate('Y-m-d H:i:s', time() - 3600), $alt]);
        $p->folgen($k, $a);
        $p->beitragAnlegen($a, 'Ganz frisch');
        $p->beitragAnlegen($fremd, 'Nicht fuer dich');
        $p->statusSetzen($a, 'Neu am Freitag');

        $liste = $g->fuerKaeufer($k);
        $arten = array_column($liste, 'art');
        sort($arten);
        self::assertSame(['beitrag', 'status'], $arten);
        self::assertSame('Ganz frisch', array_values(array_filter($liste, static fn (array $e): bool => $e['art'] === 'beitrag'))[0]['titel']);
        self::assertSame(2, $g->neu($k, null));

        $p->folgen($k, $a);
        self::assertSame([], $g->fuerKaeufer($k));
    }

    public function testAltesFaelltHeraus(): void
    {
        $a = $this->anbieterin();
        $k = $this->kaeufer('kunde@example.invalid');
        (new Profil($this->db))->folgen($k, $a);
        $this->db->ausfuehren('UPDATE automat_folgen SET angelegt_am = ?', [gmdate('Y-m-d H:i:s', time() - 40 * 86400)]);

        self::assertSame([], (new Glocke($this->db))->fuerAnbieterin($a));
    }
}
