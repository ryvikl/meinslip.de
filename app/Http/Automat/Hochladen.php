<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Database;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Stuecke;

/**
 * Uebernimmt Sprachnachricht, Fotos und Video aus einem Formular.
 * Genutzt vom Adminbereich und vom Bereich fuer Anbieterinnen.
 */
final class Hochladen
{
    public static function alles(Database $db, int $stueckId): void
    {
        self::audio($db, $stueckId);
        self::medien($db, $stueckId);
    }

    public static function audio(Database $db, int $stueckId): void
    {
        $datei = $_FILES['audio'] ?? null;
        if (!is_array($datei) || ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return;
        }
        if (($datei['error'] ?? 0) !== UPLOAD_ERR_OK) {
            throw new AutomatFehler(match ((int) $datei['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Audiodatei ist größer, als der Server annimmt (upload_max_filesize).',
                default => 'Die Audiodatei kam nicht vollständig an.',
            });
        }
        if (!is_uploaded_file((string) $datei['tmp_name'])) {
            throw new AutomatFehler('Ungültiger Upload.');
        }

        $stuecke = new Stuecke($db);
        $alt = $stuecke->finden($stueckId)['audio_datei'] ?? null;
        [$name, $typ] = Audio::speichern((string) $datei['tmp_name']);
        $stuecke->audioSetzen($stueckId, $name, $typ);
        Audio::loeschen($alt);
    }

    /** bilder[] (mehrere) und video aus dem Formular. */
    public static function medien(Database $db, int $stueckId): void
    {
        $medien = new Medien($db);
        $dateien = [];
        $bilder = $_FILES['bilder'] ?? null;
        if (is_array($bilder) && is_array($bilder['name'] ?? null)) {
            foreach (array_keys($bilder['name']) as $i) {
                $dateien[] = [
                    'name' => $bilder['name'][$i], 'type' => $bilder['type'][$i], 'tmp_name' => $bilder['tmp_name'][$i],
                    'error' => $bilder['error'][$i], 'size' => $bilder['size'][$i],
                ];
            }
        }
        if (is_array($_FILES['video'] ?? null)) {
            $dateien[] = $_FILES['video'];
        }
        foreach ($dateien as $datei) {
            if ((int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $medien->hinzufuegen($stueckId, $datei);
        }
    }
}
