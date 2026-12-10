<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Fassungen;
use PHPUnit\Framework\TestCase;

/**
 * Kleine Fassungen eines Bildes: richtige Größe, nur erlaubte Kanten,
 * und nie ein Ausfall, wenn etwas nicht geht.
 */
final class FassungenTest extends TestCase
{
    private string $ordner;

    protected function setUp(): void
    {
        $this->ordner = sys_get_temp_dir() . '/ms-fassungen-' . bin2hex(random_bytes(6));
        mkdir($this->ordner, 0770, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->ordner . '/*') ?: [] as $datei) {
            unlink($datei);
        }
        rmdir($this->ordner);
    }

    private function foto(int $breite, int $hoehe): string
    {
        $pfad = $this->ordner . '/' . bin2hex(random_bytes(16)) . '.jpg';
        $bild = imagecreatetruecolor($breite, $hoehe);
        imagefilledrectangle($bild, 0, 0, $breite - 1, $hoehe - 1, (int) imagecolorallocate($bild, 200, 80, 120));
        imagejpeg($bild, $pfad, 90);
        imagedestroy($bild);

        return $pfad;
    }

    public function testNurErlaubteKantenWerdenAngenommen(): void
    {
        $this->assertSame(160, Fassungen::kante('160'));
        $this->assertSame(480, Fassungen::kante('480'));
        $this->assertSame(960, Fassungen::kante(960));
        $this->assertSame(0, Fassungen::kante('161'));
        $this->assertSame(0, Fassungen::kante('../160'));
        $this->assertSame(0, Fassungen::kante(null));
        $this->assertSame(0, Fassungen::kante(['160']));
    }

    public function testFassungHatDieLangeKanteUndBleibtLiegen(): void
    {
        $original = $this->foto(1600, 1200);
        $klein = Fassungen::pfad($original, 160);

        $this->assertTrue($original !== $klein);
        $this->assertTrue(is_file($klein));
        $masse = getimagesize($klein);
        $this->assertSame(160, $masse[0]);
        $this->assertSame(120, $masse[1]);
        $this->assertTrue(filesize($klein) < filesize($original));

        // Der zweite Abruf nimmt die liegende Datei und rechnet nicht neu.
        $zeit = filemtime($klein);
        $this->assertSame($klein, Fassungen::pfad($original, 160));
        $this->assertSame($zeit, filemtime($klein));
    }

    public function testKleinesOriginalWirdNichtAufgeblasen(): void
    {
        $original = $this->foto(300, 200);
        $fassung = Fassungen::pfad($original, 480);
        $masse = getimagesize($fassung);

        $this->assertSame(300, $masse[0]);
        $this->assertSame(200, $masse[1]);
    }

    public function testOhneErlaubteKanteOderBeiFehlernKommtDasOriginal(): void
    {
        $original = $this->foto(800, 800);
        $this->assertSame($original, Fassungen::pfad($original, 0));
        $this->assertSame($original, Fassungen::pfad($original, 200));

        $kaputt = $this->ordner . '/' . bin2hex(random_bytes(16)) . '.jpg';
        file_put_contents($kaputt, 'kein Bild');
        $this->assertSame($kaputt, Fassungen::pfad($kaputt, 160));
        $this->assertSame([], glob($this->ordner . '/*.tmp') ?: []);
    }

    public function testErzeugenUndLoeschenNehmenAlleFassungenMit(): void
    {
        $original = $this->foto(1600, 1600);
        Fassungen::erzeugen($original);
        $this->assertSame(4, count(glob($this->ordner . '/*.jpg') ?: []));

        Fassungen::loeschen($original);
        $this->assertSame([$original], glob($this->ordner . '/*.jpg') ?: []);
    }

    public function testScharfesFotoWirdNachgefragtUndVorschauNieGespeichert(): void
    {
        $original = $this->foto(800, 600);
        $_GET = [];
        unset($_SERVER['HTTP_IF_NONE_MATCH']);

        $erste = \MeinSlip\Http\Automat\Kontext::bildAntwort($original, \MeinSlip\Http\Automat\Kontext::BILD_SCHARF);
        $this->assertSame(200, $erste->status);
        $this->assertSame('private, no-cache', $erste->kopfzeilen['Cache-Control']);
        $kennung = $erste->kopfzeilen['ETag'];

        // Der Browser fragt mit der Kennung nach: nichts Neues, also keine Bytes.
        $_SERVER['HTTP_IF_NONE_MATCH'] = $kennung;
        $zweite = \MeinSlip\Http\Automat\Kontext::bildAntwort($original, \MeinSlip\Http\Automat\Kontext::BILD_SCHARF);
        $this->assertSame(304, $zweite->status);
        $this->assertSame('', $zweite->inhalt);

        // Die Vorschau für Gäste kommt immer ganz und ohne Kennung, auch wenn
        // der Browser noch die Kennung des scharfen Fotos mitschickt.
        $gast = \MeinSlip\Http\Automat\Kontext::bildAntwort($original, \MeinSlip\Http\Automat\Kontext::BILD_VORSCHAU);
        $this->assertSame(200, $gast->status);
        $this->assertSame('private, no-store', $gast->kopfzeilen['Cache-Control']);
        $this->assertTrue(!isset($gast->kopfzeilen['ETag']));

        unset($_SERVER['HTTP_IF_NONE_MATCH']);
    }
}
