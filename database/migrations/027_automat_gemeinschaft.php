<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Kommentare unter Beitraegen, Meldungen an das Team und Blockaden zwischen
 * Kaeufer und Anbieterin.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Kommentare, Melden, Blockieren';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_kommentare', [
            $d->id(),
            $d->fremdschluessel('beitrag_id'),
            $d->fremdschluessel('kaeufer_id', true),
            $d->fremdschluessel('anbieterin_id', true),
            $d->text('text', 500),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_kommentare', ['beitrag_id']));

        $db->ddl($d->tabelle('automat_gemeldet', [
            $d->id(),
            $d->schluesselwort('melder_art', 20),
            $d->fremdschluessel('melder_id'),
            $d->schluesselwort('ziel_art', 20),
            $d->fremdschluessel('ziel_id'),
            $d->schluesselwort('grund', 30),
            $d->text('notiz', 500, true),
            $d->zeitpunkt('erledigt_am'),
            $d->text('ergebnis', 30, true),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_gemeldet', ['erledigt_am']));

        $db->ddl($d->tabelle('automat_blockaden', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('anbieterin_id'),
            $d->schluesselwort('von', 20),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_blockaden', ['kaeufer_id', 'anbieterin_id', 'von'], true));
        $db->ddl($d->index('automat_blockaden', ['anbieterin_id']));
    }
};
