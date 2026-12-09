<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;

final class KaeuferProfilTest extends Testfall
{
    private function abgelehnt(callable $tun): bool
    {
        try {
            $tun();
        } catch (AutomatFehler) {
            return true;
        }

        return false;
    }

    public function testBenutzernameIstEindeutigUndOhneLeerzeichen(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $a = $konten->registrieren('a@example.invalid', 'geheim-12345', true, 'jonas_88');
        $b = $konten->registrieren('b@example.invalid', 'geheim-12345', true);

        self::assertSame('jonas_88', $konten->sitzung($konten->sitzungStarten($a))['name']);
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($b, 'Jonas_88')));
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($b, 'zwei worte')));
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($b, 'ab')));
        self::assertTrue($this->abgelehnt(fn () => $konten->nameSetzen($b, '')));

        $konten->nameSetzen($a, 'Jonas_88');
        $konten->nameSetzen($b, 'lena.m');
        self::assertTrue(true);
    }

    public function testProfilSpeichertAllesUndPrueftAlterUndOrt(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $k = $konten->registrieren('k@example.invalid', 'geheim-12345', true, 'kunde1');

        $konten->profilAendern($k, [
            'benutzername' => 'kunde_eins', 'vorname' => 'Jonas', 'nachname' => 'Beispiel',
            'geburtstag' => '1990-05-01', 'land' => 'DE', 'plz' => '80331', 'ort' => 'München',
        ], null, '2026-12-09');
        $zeile = $this->db->eine('SELECT * FROM automat_kaeufer WHERE id = ?', [$k]);
        self::assertSame('kunde_eins', $zeile['name']);
        self::assertSame('Beispiel', $zeile['nachname']);
        self::assertSame('1990-05-01', $zeile['geburtstag']);
        self::assertSame('München', $zeile['ort']);

        self::assertTrue($this->abgelehnt(fn () => $konten->profilAendern($k, ['benutzername' => 'kunde_eins', 'geburtstag' => '2010-01-01'], null, '2026-12-09')));
        self::assertTrue($this->abgelehnt(fn () => $konten->profilAendern($k, ['benutzername' => 'kunde_eins', 'land' => 'DE', 'plz' => '00000', 'ort' => 'Nirgendwo'], null, '2026-12-09')));
    }

    public function testGeburtstagAusDreiFeldern(): void
    {
        self::assertSame('1990-03-07', Kaeuferkonten::geburtstagAus('7', '3', '1990'));
        self::assertSame('', Kaeuferkonten::geburtstagAus('', '', ''));
        self::assertSame('1988-12-01', Kaeuferkonten::geburtstagAus('', '', '', '1988-12-01'));
        self::assertSame('unvollstaendig', Kaeuferkonten::geburtstagAus('7', '', '1990'));
        self::assertSame('unvollstaendig', Kaeuferkonten::geburtstagAus('x', '3', '1990'));
    }
}
