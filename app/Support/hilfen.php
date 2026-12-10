<?php

declare(strict_types=1);

use MeinSlip\Core\Lang;

if (!function_exists('e')) {
    /** Maskiert Text fuer die HTML-Ausgabe. */
    function e(?string $wert): string
    {
        return htmlspecialchars($wert ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('t')) {
    /**
     * Uebersetzt einen Schluessel. Im Code steht nie deutscher Text.
     *
     * @param array<string,string|int> $platzhalter
     */
    function t(string $schluessel, array $platzhalter = []): string
    {
        return Lang::t($schluessel, $platzhalter);
    }
}

if (!function_exists('te')) {
    /**
     * Uebersetzt und maskiert in einem Schritt — der Normalfall in Vorlagen.
     *
     * @param array<string,string|int> $platzhalter
     */
    function te(string $schluessel, array $platzhalter = []): string
    {
        return e(Lang::t($schluessel, $platzhalter));
    }
}

if (!function_exists('geld')) {
    /**
     * Formatiert Cent als Euro-Betrag.
     *
     * Betraege werden im gesamten System als ganzzahlige Cent gefuehrt.
     * Diese Funktion ist die einzige Stelle, an der daraus Text wird.
     */
    function geld(int $cent, string $waehrung = 'EUR'): string
    {
        $zeichen = match ($waehrung) {
            'EUR' => ' €',
            'CHF' => ' CHF',
            default => ' ' . $waehrung,
        };

        return number_format($cent / 100, 2, ',', '.') . $zeichen;
    }
}

if (!function_exists('prozent')) {
    /** Formatiert Hundertstel Prozent, z. B. 1900 als "19 %". */
    function prozent(int $hundertstel): string
    {
        $wert = $hundertstel / 100;

        return rtrim(rtrim(number_format($wert, 2, ',', '.'), '0'), ',') . ' %';
    }
}

if (!function_exists('geld_kurz')) {
    /** Wie geld(), aber ohne ",00" bei glatten Betraegen: 4000 wird "40 €". */
    function geld_kurz(int $cent): string
    {
        return $cent % 100 === 0 ? number_format($cent / 100, 0, ',', '.') . ' €' : geld($cent);
    }
}

if (!function_exists('haken')) {
    /**
     * Der Haken fuer verifizierte Profile, als fertiges HTML. Leer, wenn das
     * Profil nicht verifiziert ist — so reicht in Vorlagen ein einziger Aufruf.
     */
    function haken(mixed $verifiziertAm): string
    {
        if ($verifiziertAm === null || $verifiziertAm === '' || $verifiziertAm === false || $verifiziertAm === 0) {
            return '';
        }
        $text = e(t('automatprofil.verifiziert'));

        return ' <svg class="haken-blau" viewBox="0 0 24 24" role="img" aria-label="' . $text . '"><title>' . $text . '</title>'
            . '<path d="M12 1.800l2.6 2.1 3.3-.300.9 3.2 2.9 1.7-1.3 3.1 1.3 3.1-2.9 1.7-.900 3.2-3.3-.300L12 21.400l-2.6-2.1-3.3.300-.900-3.2-2.9-1.7 1.3-3.1-1.3-3.1 2.9-1.7.900-3.2 3.3.300z"/>'
            . '<path class="haken-blau__strich" d="M8 12.200l2.7 2.700L16 9.6"/></svg>';
    }
}

if (!function_exists('bild_g')) {
    /**
     * Haengt die gewuenschte Kante an eine Bild-Adresse: 160 fuer kleine
     * Profilbilder, 480 fuer Kacheln, 960 fuer Beitraege in der Liste.
     */
    function bild_g(?string $url, int $kante): ?string
    {
        return $url === null ? null : $url . (str_contains($url, '?') ? '&' : '?') . 'g=' . $kante;
    }
}

if (!function_exists('bild_quellen')) {
    /**
     * Attribute fuer ein grosses Foto: Der Browser waehlt selbst zwischen
     * 480, 960 und dem Original, je nach Breite und Pixeldichte.
     */
    function bild_quellen(string $url, string $sizes): string
    {
        return 'src="' . e((string) bild_g($url, 960)) . '" srcset="' . e(bild_g($url, 480) . ' 480w, ' . bild_g($url, 960) . ' 960w, ' . $url . ' 1600w')
            . '" sizes="' . e($sizes) . '"';
    }
}

if (!function_exists('marke')) {
    /** Der Schriftzug mit farbigem zweiten Teil. Produktname, wird nicht uebersetzt. */
    function marke(): string
    {
        return 'Mein<span>Slip</span>';
    }
}
