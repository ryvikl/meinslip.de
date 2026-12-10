<?php

declare(strict_types=1);

/** Macht aus den PNG-Aufnahmen die WebP-Dateien der Startseite: php wandeln.php <quelle> <ziel> */
[$quelle, $ziel] = [rtrim($argv[1] ?? '', '/'), rtrim($argv[2] ?? '', '/')];
if (!is_dir($quelle) || !is_dir($ziel)) {
    fwrite(STDERR, "Aufruf: php wandeln.php <quelle> <ziel>\n");
    exit(1);
}
foreach (glob($quelle . '/*.png') ?: [] as $datei) {
    $bild = imagecreatefrompng($datei);
    imagepalettetotruecolor($bild);
    $name = basename($datei, '.png') . '.webp';
    imagewebp($bild, $ziel . '/' . $name, 84);
    printf("%s  %d×%d  %d KB\n", $name, imagesx($bild), imagesy($bild), (int) (filesize($ziel . '/' . $name) / 1024));
}
