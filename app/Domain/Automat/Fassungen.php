<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

/**
 * Kleine Fassungen eines gespeicherten Bildes.
 *
 * Gespeichert wird ein Foto mit bis zu 1600 Pixeln Kante. Ein Profilbild in
 * 40 Pixeln oder eine Kachel braucht davon einen Bruchteil. Jede Ansicht
 * nennt deshalb die Kante, die sie braucht, und bekommt eine passende Datei.
 *
 * Die Fassungen liegen neben dem Original als <name>.<kante>.jpg. Sie
 * entstehen nach dem Hochladen und sonst beim ersten Abruf; für ältere Bilder
 * braucht es darum keine Migration. Medien::pfad() nimmt nur den Namen des
 * Originals an, eine Fassung lässt sich also nie direkt anfragen: Wer sie
 * sehen darf, entscheidet weiter die Route am Original.
 */
final class Fassungen
{
    /** Erlaubte Kanten: Profilbild klein, Kachel, Beitrag in der Liste. */
    public const KANTEN = [160, 480, 960];

    private const QUALITAET = 80;

    /** Liest die gewünschte Kante; alles Unbekannte heißt »Original«. */
    public static function kante(mixed $wunsch): int
    {
        $zahl = is_string($wunsch) && ctype_digit($wunsch) ? (int) $wunsch : (is_int($wunsch) ? $wunsch : 0);

        return in_array($zahl, self::KANTEN, true) ? $zahl : 0;
    }

    /**
     * Pfad der Fassung. Fehlt sie, wird sie erzeugt; geht das nicht, kommt
     * das Original zurück. Ein Bild fällt dadurch nie aus.
     */
    public static function pfad(string $original, int $kante): string
    {
        if (!in_array($kante, self::KANTEN, true) || !str_ends_with($original, '.jpg')) {
            return $original;
        }
        $ziel = self::name($original, $kante);
        if (is_file($ziel)) {
            return $ziel;
        }

        return self::schreiben($original, $ziel, $kante) ? $ziel : $original;
    }

    /** Legt alle Fassungen an, gedacht für den Moment nach dem Hochladen. */
    public static function erzeugen(string $original): void
    {
        foreach (self::KANTEN as $kante) {
            self::pfad($original, $kante);
        }
    }

    /** Räumt die Fassungen weg, wenn das Original gelöscht wird. */
    public static function loeschen(string $original): void
    {
        foreach (self::KANTEN as $kante) {
            $ziel = self::name($original, $kante);
            if (is_file($ziel)) {
                @unlink($ziel);
            }
        }
    }

    private static function name(string $original, int $kante): string
    {
        return substr($original, 0, -4) . '.' . $kante . '.jpg';
    }

    private static function schreiben(string $original, string $ziel, int $kante): bool
    {
        if (!function_exists('imagecreatefromjpeg') || !is_file($original)) {
            return false;
        }
        $masse = @getimagesize($original);
        if ($masse === false || $masse[0] < 1 || $masse[1] < 1) {
            return false;
        }
        // Erst in eine Zwischendatei: Zwei Abrufe zur selben Zeit sehen sonst ein halbes Bild.
        $zwischen = $ziel . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $faktor = $kante / max($masse[0], $masse[1]);
        if ($faktor >= 1.0) {
            // Schon klein genug: Kopie ablegen, damit nicht jeder Abruf neu misst.
            $ok = @copy($original, $zwischen);
        } else {
            $quelle = @imagecreatefromjpeg($original);
            if (!$quelle instanceof \GdImage) {
                return false;
            }
            $breite = max(1, (int) round($masse[0] * $faktor));
            $hoehe = max(1, (int) round($masse[1] * $faktor));
            $bild = imagecreatetruecolor($breite, $hoehe);
            if (!$bild instanceof \GdImage) {
                imagedestroy($quelle);

                return false;
            }
            imagecopyresampled($bild, $quelle, 0, 0, 0, 0, $breite, $hoehe, $masse[0], $masse[1]);
            imageinterlace($bild, true);
            $ok = @imagejpeg($bild, $zwischen, self::QUALITAET);
            imagedestroy($quelle);
            imagedestroy($bild);
        }
        if (!$ok || !@rename($zwischen, $ziel)) {
            @unlink($zwischen);

            return false;
        }
        @chmod($ziel, 0640);

        return true;
    }
}
