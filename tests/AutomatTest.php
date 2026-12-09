<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Core\Response;
use MeinSlip\Domain\Automat\AdminZugang;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Einstellungen;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Testdaten;

final class AutomatTest extends Testfall
{
    private function anbieterin(string $status = Anbieterinnen::ALTER_GEPRUEFT): int
    {
        return (new Anbieterinnen($this->db))->anlegen([
            'pseudonym' => 'Mila' . random_int(1, 99999),
            'alter_status' => $status,
            'aktiv' => 1,
        ]);
    }

    private function stueck(int $anbieterin, string $text = 'Hallo'): int
    {
        return (new Stuecke($this->db))->anlegen([
            'anbieterin_id' => $anbieterin,
            'artikelnummer' => '',
            'preis_cent' => 4000,
            'nachricht_text' => $text,
        ]);
    }

    public function testCodeIstZufaelligUndFormGeprueft(): void
    {
        $a = Stuecke::neuerCode();
        $this->assertSame(22, strlen($a));
        $this->assertTrue(Stuecke::codeFormGueltig($a));
        $this->assertNotSame($a, Stuecke::neuerCode());
        $this->assertFalse(Stuecke::codeFormGueltig('../../etc/passwd'));
        $this->assertFalse(Stuecke::codeFormGueltig('0000000000000000000000'));
    }

    private function konto(string $email = 'k@example.invalid'): int
    {
        return (new Kaeuferkonten($this->db))->registrieren($email, 'geheim123', true);
    }

    public function testCodeLaesstSichNurEinmalEinloesen(): void
    {
        $stuecke = new Stuecke($this->db);
        $id = $this->stueck($this->anbieterin());
        $stuecke->statusSetzen($id, Stuecke::IM_AUTOMAT);
        $eins = $this->konto('eins@example.invalid');
        $zwei = $this->konto('zwei@example.invalid');

        $this->assertTrue($stuecke->einloesen($id, $eins));
        $this->assertFalse($stuecke->einloesen($id, $zwei), 'Zweites Einloesen muss scheitern');

        $stueck = $stuecke->finden($id);
        $this->assertSame(Stuecke::VERKAUFT, $stueck['status']);
        $this->assertTrue(Stuecke::gehoert($stueck, $eins));
        $this->assertFalse(Stuecke::gehoert($stueck, $zwei));
        $this->assertFalse(Stuecke::gehoert($stueck, null));
    }

    public function testRegistrierungVerlangtVolljaehrigkeitUndEindeutigeEmail(): void
    {
        $konten = new Kaeuferkonten($this->db);
        $id = $konten->registrieren('A@Example.invalid', 'geheim123', true);
        $this->assertSame($id, $konten->pruefen('a@example.invalid', 'geheim123', '1.1.1.1'));
        $token = $konten->sitzungStarten($id);
        $this->assertSame($id, (int) $konten->sitzung($token)['id']);
        try {
            $konten->registrieren('a@example.invalid', 'geheim123', true);
            $this->assertTrue(false, 'Doppelte E-Mail angenommen');
        } catch (AutomatFehler) {
        }
        $this->expectException(AutomatFehler::class);
        $konten->registrieren('b@example.invalid', 'geheim123', false);
    }

    public function testBilderWerdenNeuKodiertUndZaehlenAlsInhalt(): void
    {
        $id = $this->stueck($this->anbieterin(), '');
        $bild = Testdaten::testbild([200, 100, 80]);
        $medien = new Medien($this->db);
        $mid = $medien->hinzufuegen($id, ['tmp_name' => $bild, 'error' => UPLOAD_ERR_OK, 'size' => filesize($bild), 'name' => 'x.png'], static fn (): bool => true);
        $medium = $medien->finden($mid);
        $this->assertSame('image/jpeg', $medium['typ']);
        $this->assertNotNull(Medien::pfad((string) $medium['datei']));
        $this->assertTrue(Stuecke::hatInhalt((new Stuecke($this->db))->finden($id)));

        $text = tempnam(sys_get_temp_dir(), 'tx');
        file_put_contents($text, '<?php echo 1;');
        try {
            $medien->hinzufuegen($id, ['tmp_name' => $text, 'error' => UPLOAD_ERR_OK, 'size' => 13], static fn (): bool => true);
            $this->assertTrue(false, 'PHP-Datei angenommen');
        } catch (AutomatFehler) {
        }
        $medien->alleLoeschen($id);
        @unlink($bild);
        @unlink($text);
    }

    public function testEntwurfIstNichtEinloesbar(): void
    {
        $stuecke = new Stuecke($this->db);
        $id = $this->stueck($this->anbieterin());
        $this->assertFalse($stuecke->einloesen($id, $this->konto()));
        $this->assertFalse(Stuecke::einloesbar($stuecke->finden($id)));
    }

    public function testUngepruefteAnbieterinKommtNichtInDenAutomaten(): void
    {
        $id = $this->stueck($this->anbieterin(Anbieterinnen::ALTER_OFFEN));
        $this->expectException(AutomatFehler::class);
        (new Stuecke($this->db))->statusSetzen($id, Stuecke::IM_AUTOMAT);
    }

    public function testStueckOhneInhaltKommtNichtInDenAutomaten(): void
    {
        $id = $this->stueck($this->anbieterin(), '');
        $this->expectException(AutomatFehler::class);
        (new Stuecke($this->db))->statusSetzen($id, Stuecke::IM_AUTOMAT);
    }

    public function testArtikelnummernLaufenHoch(): void
    {
        $a = $this->anbieterin();
        $stuecke = new Stuecke($this->db);
        $this->assertSame('MS-0001', $stuecke->finden($this->stueck($a))['artikelnummer']);
        $this->assertSame('MS-0002', $stuecke->finden($this->stueck($a))['artikelnummer']);
    }

    public function testMehrWirdNurEinmalErfasst(): void
    {
        $id = $this->stueck($this->anbieterin());
        $anfragen = new Anfragen($this->db);
        $this->assertTrue($anfragen->erfassen($id, Anfragen::MEHR));
        $this->assertFalse($anfragen->erfassen($id, Anfragen::MEHR));
        $this->assertTrue($anfragen->erfassen($id, Anfragen::ANTWORT, 'Bitte', '', $this->konto()));
        $this->assertCount(2, $anfragen->alle($id));
    }

    public function testTestdatenSindMarkiertUndLoeschbar(): void
    {
        (new Testdaten($this->db))->anlegen();
        $this->assertSame(3, (int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE ist_test = 1'));
        $this->assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE ist_test = 0'));
        (new Testdaten($this->db))->loeschen();
        $this->assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke'));
        $this->assertSame(0, (int) $this->db->wert('SELECT COUNT(*) FROM automat_anbieterinnen'));
    }

    public function testEinstellungenUndPreis(): void
    {
        $e = new Einstellungen($this->db);
        $this->assertSame(4000, $e->preisCent());
        $this->assertFalse($e->veroeffentlicht());
        $e->speichern(['preis_cent' => '3990', 'veroeffentlicht' => '1', 'unbekannt' => 'x']);
        $this->assertSame(3990, $e->preisCent());
        $this->assertTrue($e->veroeffentlicht());
        $this->assertSame(4000, Einstellungen::euroZuCent('40'));
        $this->assertSame(3990, Einstellungen::euroZuCent('39,90 €'));
        $this->assertNull(Einstellungen::euroZuCent('abc'));
    }

    public function testAdminAnmeldungUndSperre(): void
    {
        $zugang = new AdminZugang($this->db);
        $zugang->anlegen('chef@example.invalid', 'ein-langes-passwort');
        $token = $zugang->anmelden('chef@example.invalid', 'ein-langes-passwort', '1.2.3.4');
        $this->assertSame('chef@example.invalid', $zugang->sitzung($token)['email']);
        $zugang->abmelden($token);
        $this->assertNull($zugang->sitzung($token));

        for ($i = 0; $i < 8; $i++) {
            try {
                $zugang->anmelden('chef@example.invalid', 'falsch', '5.6.7.8');
            } catch (AutomatFehler) {
            }
        }
        $this->expectExceptionMessage('Zu viele Fehlversuche');
        $zugang->anmelden('chef@example.invalid', 'ein-langes-passwort', '5.6.7.8');
    }

    public function testTeilauslieferungFuerAudio(): void
    {
        $pfad = tempnam(sys_get_temp_dir(), 'au');
        file_put_contents($pfad, str_repeat('x', 1000));
        $teil = Response::dateiBereich($pfad, 'audio/mpeg', 'bytes=0-99');
        $this->assertSame(206, $teil->status);
        $this->assertSame('bytes 0-99/1000', $teil->kopfzeilen['Content-Range']);
        $this->assertSame(200, Response::dateiBereich($pfad, 'audio/mpeg', null)->status);
        $this->assertSame(416, Response::dateiBereich($pfad, 'audio/mpeg', 'bytes=5000-')->status);
        unlink($pfad);
    }
}
