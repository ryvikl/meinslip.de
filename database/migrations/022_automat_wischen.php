<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Entdecken per Wischen: rechts merkt einen Artikel, links blendet ihn aus.
 * Je Kaeufer und Artikel gibt es genau eine Entscheidung.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Wischen und Merkliste';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_wischen', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('artikel_id'),
            $d->jaNein('gemerkt', false),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_wischen', ['kaeufer_id', 'artikel_id'], true));
    }
};
