<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Env;

/**
 * Audiodateien liegen ausserhalb von public/ unter storage/audio und werden
 * nur ueber eine Route ausgeliefert, die vorher das Einloese-Cookie oder die
 * Adminsitzung prueft. Dateinamen sind zufaellig, der Typ wird aus dem
 * Inhalt bestimmt, nie aus der Endung.
 */
final class Audio
{
    public const MAX_BYTES = 25 * 1024 * 1024;

    /** Erkannter Typ => [Endung, ausgelieferter Typ] */
    private const TYPEN = [
        'audio/mpeg' => ['mp3', 'audio/mpeg'],
        'audio/mp3' => ['mp3', 'audio/mpeg'],
        'audio/mp4' => ['m4a', 'audio/mp4'],
        'audio/x-m4a' => ['m4a', 'audio/mp4'],
        'audio/aac' => ['aac', 'audio/aac'],
        'audio/x-hx-aac-adts' => ['aac', 'audio/aac'],
        'video/mp4' => ['m4a', 'audio/mp4'],
        'audio/ogg' => ['ogg', 'audio/ogg'],
        'audio/webm' => ['webm', 'audio/webm'],
        'video/webm' => ['webm', 'audio/webm'],
        'audio/wav' => ['wav', 'audio/wav'],
        'audio/x-wav' => ['wav', 'audio/wav'],
        'audio/vnd.wave' => ['wav', 'audio/wav'],
    ];

    public static function verzeichnis(): string
    {
        $pfad = Env::get('AUDIO_PFAD', '') ?: 'storage/audio';

        return rtrim(Env::pfad($pfad), '/');
    }

    /**
     * Uebernimmt eine Datei und gibt [Dateiname, Typ] zurueck.
     *
     * @return array{0:string,1:string}
     */
    public static function speichern(string $quelle, bool $hochgeladen = true): array
    {
        if (!is_file($quelle)) {
            throw new AutomatFehler('Die Audiodatei ist nicht angekommen.');
        }
        $groesse = (int) filesize($quelle);
        if ($groesse === 0 || $groesse > self::MAX_BYTES) {
            throw new AutomatFehler('Die Audiodatei ist leer oder größer als 25 MB.');
        }

        $erkannt = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($quelle);
        if (!isset(self::TYPEN[$erkannt])) {
            throw new AutomatFehler('Dieses Format wird nicht unterstützt (' . $erkannt . '). Erlaubt: MP3, M4A, AAC, OGG, WebM, WAV.');
        }
        [$endung, $typ] = self::TYPEN[$erkannt];

        $verzeichnis = self::verzeichnis();
        if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0770, true) && !is_dir($verzeichnis)) {
            throw new AutomatFehler('Der Audiospeicher ist nicht beschreibbar.');
        }
        self::schutzdateiAnlegen($verzeichnis);

        $name = bin2hex(random_bytes(16)) . '.' . $endung;
        $ziel = $verzeichnis . '/' . $name;

        $ok = $hochgeladen ? move_uploaded_file($quelle, $ziel) : copy($quelle, $ziel);
        if (!$ok) {
            throw new AutomatFehler('Die Audiodatei konnte nicht gespeichert werden.');
        }
        @chmod($ziel, 0640);

        return [$name, $typ];
    }

    /** Absoluter Pfad oder null, wenn der Name nicht zu unseren Dateien passt. */
    public static function pfad(?string $name): ?string
    {
        if ($name === null || !preg_match('/^[a-f0-9]{32}\.(mp3|m4a|aac|ogg|webm|wav)$/', $name)) {
            return null;
        }
        $pfad = self::verzeichnis() . '/' . $name;

        return is_file($pfad) ? $pfad : null;
    }

    public static function loeschen(?string $name): void
    {
        $pfad = self::pfad($name);
        if ($pfad !== null) {
            @unlink($pfad);
        }
    }

    /** Falls storage/ doch einmal im Web landet: Apache liefert nichts aus. */
    private static function schutzdateiAnlegen(string $verzeichnis): void
    {
        $htaccess = $verzeichnis . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\n");
        }
    }
}
