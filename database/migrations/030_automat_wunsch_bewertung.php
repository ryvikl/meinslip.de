<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/** Wunschbestellungen an eine Anbieterin und Bewertungen nach dem Kauf. */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Wunschbestellung und Bewertungen';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_wuensche', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('anbieterin_id'),
            $d->langtext('text', false),
            $d->text('tragedauer', 40, true),
            $d->ganzzahl('budget_cent', true),
            $d->ganzzahl('preis_cent', true),
            $d->schluesselwort('status', 20),
            $d->text('antwort', 500, true),
            $d->zeitpunkt('geaendert_am'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_wuensche', ['anbieterin_id', 'status']));
        $db->ddl($d->index('automat_wuensche', ['kaeufer_id']));

        $db->ddl($d->tabelle('automat_bewertungen', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('anbieterin_id'),
            $d->fremdschluessel('artikel_id', true),
            $d->fremdschluessel('wunsch_id', true),
            $d->ganzzahl('sterne'),
            $d->text('text', 500, true),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_bewertungen', ['anbieterin_id']));
        $db->ddl($d->index('automat_bewertungen', ['kaeufer_id']));

        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->jaNein('wuensche_an', true));
    }
};
