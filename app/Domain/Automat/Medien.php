<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;
use MeinSlip\Core\Env;
use MeinSlip\Domain\Media\Bilder;
use MeinSlip\Domain\Media\MedienFehler;

/**
 * Bilder und Videos zu einem Stueck. Privat gespeichert ausserhalb von
 * public/, ausgeliefert nur an das Konto, das den Code eingeloest hat.
 *
 * Bilder laufen durch Bilder::annehmen(): Neukodierung als JPEG, dabei fallen
 * EXIF-Daten samt GPS-Position weg. Videos lassen sich ohne ffmpeg nicht
 * bereinigen; der Adminbereich weist darauf hin.
 */
final class Medien
{
    public const BILD = 'bild';
    public const VIDEO = 'video';
    public const MAX_VIDEO_BYTES = 200 * 1024 * 1024;
    public const MAX_JE_STUECK = 12;

    private const VIDEO_TYPEN = [
        'video/mp4' => ['mp4', 'video/mp4'],
        'video/quicktime' => ['mov', 'video/quicktime'],
        'video/webm' => ['webm', 'video/webm'],
        'video/x-m4v' => ['m4v', 'video/mp4'],
    ];

    public function __construct(private readonly Database $db)
    {
    }

    public static function verzeichnis(): string
    {
        return rtrim(Env::pfad(Env::get('MEDIEN_PFAD', '') ?: 'storage/automat-medien'), '/');
    }

    /** @return list<array<string,mixed>> */
    public function zuStueck(int $stueckId): array
    {
        return $this->db->alle(
            'SELECT * FROM automat_medien WHERE stueck_id = ? ORDER BY art ASC, reihenfolge ASC, id ASC',
            [$stueckId]
        );
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_medien WHERE id = ?', [$id]);
    }

    /**
     * Nimmt einen $_FILES-Eintrag an.
     *
     * @param array<string,mixed> $datei
     * @param (callable(string):bool)|null $istHochgeladen nur fuer Tests
     */
    public function hinzufuegen(int $stueckId, array $datei, ?callable $istHochgeladen = null): int
    {
        $anzahl = (int) $this->db->wert('SELECT COUNT(*) FROM automat_medien WHERE stueck_id = ?', [$stueckId]);
        if ($anzahl >= self::MAX_JE_STUECK) {
            throw new AutomatFehler('Höchstens ' . self::MAX_JE_STUECK . ' Bilder und Videos pro Stück.');
        }
        $fehler = (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($fehler === UPLOAD_ERR_INI_SIZE || $fehler === UPLOAD_ERR_FORM_SIZE) {
            throw new AutomatFehler('Eine Datei ist größer, als der Server annimmt (upload_max_filesize / post_max_size).');
        }
        if ($fehler !== UPLOAD_ERR_OK) {
            throw new AutomatFehler('Eine Datei kam nicht vollständig an.');
        }

        $quelle = (string) ($datei['tmp_name'] ?? '');
        $hochgeladen = $istHochgeladen ?? static fn (string $p): bool => is_uploaded_file($p);
        if (!$hochgeladen($quelle)) {
            throw new AutomatFehler('Ungültiger Upload.');
        }
        $erkannt = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($quelle);
        $verzeichnis = $this->verzeichnisAnlegen();

        if (str_starts_with($erkannt, 'image/')) {
            if (in_array($erkannt, ['image/heic', 'image/heif'], true)) {
                throw new AutomatFehler('HEIC-Fotos vom iPhone bitte als JPEG exportieren (Einstellungen → Kamera → Formate → „Maximale Kompatibilität“).');
            }
            try {
                $ergebnis = (new Bilder($istHochgeladen))->annehmen($datei, $verzeichnis);
            } catch (MedienFehler $f) {
                throw new AutomatFehler('Das Bild ließ sich nicht verarbeiten (' . $f->schluessel() . '). Erlaubt: JPEG, PNG, WebP bis 8 MB.');
            }
            @unlink($ergebnis['vorschau_pfad']);

            return $this->eintragen($stueckId, self::BILD, basename($ergebnis['pfad']), 'image/jpeg', $anzahl);
        }

        if (!isset(self::VIDEO_TYPEN[$erkannt])) {
            throw new AutomatFehler('Dieses Format wird nicht unterstützt (' . $erkannt . '). Erlaubt: Bilder als JPEG/PNG/WebP, Videos als MP4, MOV oder WebM.');
        }
        if ((int) filesize($quelle) > self::MAX_VIDEO_BYTES) {
            throw new AutomatFehler('Das Video ist größer als 200 MB.');
        }
        [$endung, $typ] = self::VIDEO_TYPEN[$erkannt];
        $name = bin2hex(random_bytes(16)) . '.' . $endung;
        $ok = $istHochgeladen === null ? move_uploaded_file($quelle, $verzeichnis . '/' . $name) : copy($quelle, $verzeichnis . '/' . $name);
        if (!$ok) {
            throw new AutomatFehler('Das Video konnte nicht gespeichert werden.');
        }
        @chmod($verzeichnis . '/' . $name, 0640);

        return $this->eintragen($stueckId, self::VIDEO, $name, $typ, $anzahl);
    }

    public function loeschen(int $id): void
    {
        $medium = $this->finden($id);
        if ($medium === null) {
            return;
        }
        $this->db->ausfuehren('DELETE FROM automat_medien WHERE id = ?', [$id]);
        $pfad = self::pfad((string) $medium['datei']);
        if ($pfad !== null) {
            @unlink($pfad);
            @unlink($pfad . '.unscharf.jpg');
        }
    }

    public function alleLoeschen(int $stueckId): void
    {
        foreach ($this->zuStueck($stueckId) as $m) {
            $this->loeschen((int) $m['id']);
        }
    }

    /**
     * Stark verwischte Fassung eines Bildes fuer Gaeste. Sie wird einmal
     * gerechnet und daneben abgelegt. Aus 24 Pixeln Breite laesst sich
     * nichts zuruckrechnen, deshalb ist das mehr als ein Weichzeichner.
     */
    public static function unscharf(string $original): ?string
    {
        $ziel = $original . '.unscharf.jpg';
        if (is_file($ziel)) {
            return $ziel;
        }
        $roh = @file_get_contents($original);
        $bild = $roh === false ? false : @imagecreatefromstring($roh);
        if ($bild === false) {
            return null;
        }
        $b = imagesx($bild);
        $h = imagesy($bild);
        $klein = imagescale($bild, 24, max(1, (int) round(24 * $h / max(1, $b))));
        $gross = $klein === false ? false : imagescale($klein, 480, max(1, (int) round(480 * $h / max(1, $b))), IMG_BICUBIC);
        if ($gross === false) {
            return null;
        }
        for ($i = 0; $i < 6; $i++) {
            imagefilter($gross, IMG_FILTER_GAUSSIAN_BLUR);
        }

        return imagejpeg($gross, $ziel, 70) ? $ziel : null;
    }

    public static function pfad(string $name): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|mp4|mov|webm|m4v)$/', $name)) {
            return null;
        }
        $pfad = self::verzeichnis() . '/' . $name;

        return is_file($pfad) ? $pfad : null;
    }

    private function eintragen(int $stueckId, string $art, string $datei, string $typ, int $reihenfolge): int
    {
        return $this->db->einfuegen('automat_medien', [
            'stueck_id' => $stueckId,
            'art' => $art,
            'datei' => $datei,
            'typ' => $typ,
            'reihenfolge' => $reihenfolge,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    private function verzeichnisAnlegen(): string
    {
        $v = self::verzeichnis();
        if (!is_dir($v) && !mkdir($v, 0770, true) && !is_dir($v)) {
            throw new AutomatFehler('Der Medienspeicher ist nicht beschreibbar.');
        }
        if (!is_file($v . '/.htaccess')) {
            @file_put_contents($v . '/.htaccess', "Require all denied\n");
        }

        return $v;
    }
}
