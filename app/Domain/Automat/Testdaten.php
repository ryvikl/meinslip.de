<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Testprofile und Testnachrichten fuer die Vorschau.
 *
 * Alles hier traegt ist_test = 1. Oeffentliche Besucher sehen solche
 * Datensaetze nie: Ein Test-QR-Code verhaelt sich fuer sie wie ein
 * unbekannter Code. Nur in der Vorschau (Adminsitzung oder Vorschau-Link)
 * funktionieren sie.
 */
final class Testdaten
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<string> Codes der angelegten Teststuecke */
    public function anlegen(): array
    {
        $anbieterinnen = new Anbieterinnen($this->db);
        $stuecke = new Stuecke($this->db);
        $preis = (new Einstellungen($this->db))->preisCent();

        $profile = [
            ['Mila', 'Ich bin Mila, 27, und trage am liebsten weiche Baumwolle. (Testprofil)'],
            ['Lena', 'Lena, 31. (Testprofil)'],
        ];
        $ids = [];
        foreach ($profile as [$name, $text]) {
            $vorhanden = $this->db->wert('SELECT id FROM automat_anbieterinnen WHERE pseudonym = ?', [$name]);
            $ids[] = $vorhanden !== null ? (int) $vorhanden : $anbieterinnen->anlegen([
                'pseudonym' => $name,
                'vorstellung' => $text,
                'alter_status' => Anbieterinnen::ALTER_GEPRUEFT,
                'alter_notiz' => 'Testprofil, keine echte Person.',
                'aktiv' => 1,
            ], true);
        }

        $nachrichten = [
            [$ids[0], "Hey du,\n\ndas hier habe ich einen ganzen Tag getragen, beim Spaziergang und abends auf dem Sofa. Ich hoffe, es gefällt dir so gut wie mir.\n\nMila\n\n(Testnachricht)"],
            [$ids[0], "Schön, dass du dich für mich entschieden hast. Noch ein Teststück aus der Vorschau.\n\nMila"],
            [$ids[1], "Hallo! Das ist eine Testnachricht von Lena."],
        ];

        $standort = $this->db->wert('SELECT id FROM automat_standorte WHERE ist_test = 1 ORDER BY id LIMIT 1');
        $standort = $standort !== null ? (int) $standort : (new Standorte($this->db))->anlegen([
            'name' => 'Testautomat Innenstadt',
            'adresse' => "Musterstraße 1\n12345 Musterstadt",
            'hinweis' => 'Nur ein Teststandort für die Vorschau.',
            'oeffnungszeiten' => 'Mo–Sa 8–22 Uhr',
            'aktiv' => 1,
        ], true);

        $codes = [];
        foreach ($nachrichten as $nummer => [$anbieterin, $text]) {
            $id = $stuecke->anlegen([
                'anbieterin_id' => $anbieterin,
                'standort_id' => $standort,
                'artikelnummer' => 'TEST-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
                'preis_cent' => $preis,
                'nachricht_text' => $text,
                'fach' => '',
                'notiz_intern' => 'Testdaten',
            ], true);
            if ($nummer === 1) {
                $wav = self::testton();
                [$name, $typ] = Audio::speichern($wav, false);
                @unlink($wav);
                $stuecke->audioSetzen($id, $name, $typ);
            }
            if ($nummer === 0) {
                $medien = new Medien($this->db);
                foreach ([[240, 150, 110], [120, 90, 140]] as $farbe) {
                    $bild = self::testbild($farbe);
                    $medien->hinzufuegen($id, ['tmp_name' => $bild, 'error' => UPLOAD_ERR_OK, 'size' => filesize($bild), 'name' => 'test.png'], static fn (): bool => true);
                    @unlink($bild);
                }
            }
            $stuecke->statusSetzen($id, Stuecke::IM_AUTOMAT);
            $codes[] = (string) $this->db->wert('SELECT code FROM automat_stuecke WHERE id = ?', [$id]);
        }

        // Shop-Artikel, damit die Shops in der Vorschau nicht leer sind.
        $shop = new Shop($this->db);
        $artikel = [
            [$ids[0], 'Schwarzer Spitzenslip (Test)', "Größe S, zwei Tage getragen.\n\nTestartikel aus der Vorschau.", '35', 'Versand 5 €, diskret verpackt', Shop::ONLINE, [[40, 30, 45], [200, 120, 150]]],
            [$ids[0], 'Rosa Baumwollhöschen (Test)', 'Weich und bequem. Testartikel.', '29,90', '', Shop::ONLINE, [[240, 160, 180]]],
            [$ids[0], 'Sportslip nach dem Training (Test)', 'Testartikel.', '45', '', Shop::RESERVIERT, [[90, 140, 200]]],
            [$ids[1], 'Roter String (Test)', 'Lenas Testartikel.', '39', 'Versand 4,50 €', Shop::ONLINE, [[200, 40, 60]]],
        ];
        foreach ($artikel as [$anbieterin, $titel, $text, $preisText, $versand, $status, $farben]) {
            $aid = $shop->anlegen($anbieterin, ['titel' => $titel, 'beschreibung' => $text, 'preis' => $preisText, 'versand' => $versand, 'status' => $status]);
            foreach ($farben as $farbe) {
                $bild = self::testbild($farbe);
                $shop->bildHinzufuegen($aid, ['tmp_name' => $bild, 'error' => UPLOAD_ERR_OK, 'size' => filesize($bild), 'name' => 'test.png'], static fn (): bool => true);
                @unlink($bild);
            }
        }

        return $codes;
    }

    /** Ein schlichtes Farbverlaufsbild als PNG, damit die Vorschau Bilder hat. */
    public static function testbild(array $farbe): string
    {
        $b = imagecreatetruecolor(800, 1000);
        for ($y = 0; $y < 1000; $y++) {
            $f = $y / 1000;
            $c = imagecolorallocate($b, (int) ($farbe[0] * (1 - $f) + 20 * $f), (int) ($farbe[1] * (1 - $f) + 17 * $f), (int) ($farbe[2] * (1 - $f) + 24 * $f));
            imageline($b, 0, $y, 799, $y, $c);
        }
        imagestring($b, 5, 330, 490, 'TESTBILD', imagecolorallocate($b, 255, 255, 255));
        $pfad = tempnam(sys_get_temp_dir(), 'bild') . '.png';
        imagepng($b, $pfad);
        imagedestroy($b);

        return $pfad;
    }

    /** Zwei Sekunden leiser Ton als WAV, damit die Vorschau eine Sprachnachricht hat. */
    public static function testton(): string
    {
        $rate = 8000;
        $proben = '';
        for ($i = 0; $i < $rate * 2; $i++) {
            $proben .= pack('v', (int) (3000 * sin(2 * M_PI * 440 * $i / $rate)));
        }
        $kopf = 'RIFF' . pack('V', 36 + strlen($proben)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16)
            . 'data' . pack('V', strlen($proben));
        $pfad = tempnam(sys_get_temp_dir(), 'ton');
        file_put_contents($pfad, $kopf . $proben);

        return $pfad;
    }

    /** Entfernt alle Testdaten samt Anfragen, Protokoll und Audiodateien. */
    public function loeschen(): int
    {
        return $this->db->transaktion(function (): int {
            $stuecke = $this->db->alle('SELECT id, audio_datei FROM automat_stuecke WHERE ist_test = 1');
            foreach ($stuecke as $s) {
                $this->db->ausfuehren('DELETE FROM automat_anfragen WHERE stueck_id = ?', [(int) $s['id']]);
                $this->db->ausfuehren('DELETE FROM automat_ereignisse WHERE stueck_id = ?', [(int) $s['id']]);
                (new Medien($this->db))->alleLoeschen((int) $s['id']);
                $this->db->ausfuehren('DELETE FROM automat_stuecke WHERE id = ?', [(int) $s['id']]);
                Audio::loeschen($s['audio_datei'] ?? null);
            }
            $shop = new Shop($this->db);
            foreach ($this->db->alle('SELECT id FROM automat_artikel WHERE ist_test = 1') as $r) {
                $shop->loeschen((int) $r['id']);
            }
            $testprofile = 'SELECT id FROM automat_anbieterinnen WHERE ist_test = 1';
            $this->db->ausfuehren("DELETE FROM automat_chat_nachrichten WHERE unterhaltung_id IN (SELECT id FROM automat_unterhaltungen WHERE anbieterin_id IN ({$testprofile}))");
            $this->db->ausfuehren("DELETE FROM automat_unterhaltungen WHERE anbieterin_id IN ({$testprofile})");
            $this->db->ausfuehren('DELETE FROM automat_standorte WHERE ist_test = 1 AND id NOT IN (SELECT standort_id FROM automat_stuecke WHERE standort_id IS NOT NULL)');
            $this->db->ausfuehren(
                'DELETE FROM automat_anbieterin_sitzungen WHERE anbieterin_id IN (SELECT id FROM automat_anbieterinnen WHERE ist_test = 1)'
            );
            $profile = $this->db->ausfuehren(
                'DELETE FROM automat_anbieterinnen WHERE ist_test = 1
                 AND id NOT IN (SELECT anbieterin_id FROM automat_stuecke)
                 AND id NOT IN (SELECT anbieterin_id FROM automat_artikel)'
            )->rowCount();

            return count($stuecke) + $profile;
        });
    }
}
