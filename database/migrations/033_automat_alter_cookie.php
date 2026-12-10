<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Die Altersfrage merkt sich die Antwort im Cookie ms_alter. Der gehoert in
 * die Cookie-Liste der Datenschutzerklaerung.
 *
 * Ergaenzt nur die eine Zeile hinter dem letzten gelisteten Cookie. Wurde der
 * Text im Adminbereich so umgeschrieben, dass es die Liste nicht mehr gibt,
 * bleibt er unberuehrt.
 */
return new class {
    public const ZEILE = '- ms_alter: deine Antwort auf die Altersfrage (mindestens 18 Jahre), höchstens ein Jahr';

    public function bezeichnung(): string
    {
        return 'Automat: Cookie der Altersfrage in der Datenschutzerklaerung';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $text = $db->wert("SELECT wert FROM automat_einstellungen WHERE schluessel = 'datenschutz'");
        if (!is_string($text)) {
            return;
        }
        $neu = self::ergaenzt($text);
        if ($neu !== $text) {
            $db->ausfuehren("UPDATE automat_einstellungen SET wert = ? WHERE schluessel = 'datenschutz'", [$neu]);
        }
    }

    public static function ergaenzt(string $text): string
    {
        if (str_contains($text, 'ms_alter') || preg_match_all('/^- ms_[^\r\n]*/mu', $text, $treffer, PREG_OFFSET_CAPTURE) < 1) {
            return $text;
        }
        [$letzte, $ab] = end($treffer[0]);
        $ende = $ab + strlen($letzte);

        return substr($text, 0, $ende) . "\n" . self::ZEILE . substr($text, $ende);
    }
};
