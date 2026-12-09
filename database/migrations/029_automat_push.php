<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/** Push-Mitteilungen: welches Geraet zu welchem Konto gehoert. */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Push-Abos';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_push_abos', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id', true),
            $d->fremdschluessel('anbieterin_id', true),
            $d->text('endpunkt_hash', 64),
            $d->langtext('endpunkt', false),
            $d->text('p256dh', 120),
            $d->text('auth', 40),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_push_abos', ['endpunkt_hash'], true));
        $db->ddl($d->index('automat_push_abos', ['kaeufer_id']));
        $db->ddl($d->index('automat_push_abos', ['anbieterin_id']));
    }
};
