<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Das Impressum nennt den Jugendschutzbeauftragten (§ 7 JMStV).
 *
 * Der Absatz kommt hinter »Verantwortlich für den Inhalt«, sonst ans Ende.
 * Steht im Text schon ein Jugendschutzbeauftragter, bleibt er unberuehrt.
 */
return new class {
    public const ABSATZ = "Jugendschutzbeauftragter\nRobby Klier\nE-Mail: hello@meinslip.de";

    public function bezeichnung(): string
    {
        return 'Automat: Jugendschutzbeauftragter im Impressum';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $text = $db->wert("SELECT wert FROM automat_einstellungen WHERE schluessel = 'impressum'");
        if (!is_string($text)) {
            return;
        }
        $neu = self::ergaenzt($text);
        if ($neu !== $text) {
            $db->ausfuehren("UPDATE automat_einstellungen SET wert = ? WHERE schluessel = 'impressum'", [$neu]);
        }
    }

    public static function ergaenzt(string $text): string
    {
        if (trim($text) === '' || mb_stripos($text, 'Jugendschutzbeauftragt') !== false) {
            return $text;
        }
        $umbruch = str_contains($text, "\r\n") ? "\r\n" : "\n";
        $absatz = str_replace("\n", $umbruch, self::ABSATZ);
        // Ende des Absatzes »Verantwortlich für den Inhalt«: dort kommt der neue Absatz hin.
        if (preg_match('/^[ \t]*Verantwortlich für den Inhalt.*?(?=(?:\r?\n){2,}|\z)/msu', $text, $treffer, PREG_OFFSET_CAPTURE) === 1) {
            $ende = $treffer[0][1] + strlen($treffer[0][0]);

            return substr($text, 0, $ende) . $umbruch . $umbruch . $absatz . substr($text, $ende);
        }

        return rtrim($text) . $umbruch . $umbruch . $absatz;
    }
};
