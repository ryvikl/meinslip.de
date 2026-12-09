<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Anmelden ohne Passwort: ein sechsstelliger Code per E-Mail, der einmal gilt
 * und nach wenigen Minuten verfaellt. Gespeichert wird nur sein Hash.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Anmeldecodes per E-Mail';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_anmeldecodes', [
            $d->id(),
            $d->text('email', 190),
            $d->text('code_hash', 64),
            $d->ganzzahl('versuche', false, 0),
            $d->zeitpunkt('laeuft_ab_am', false),
            $d->zeitpunkt('benutzt_am'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_anmeldecodes', ['email']));
    }
};
