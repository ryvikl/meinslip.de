<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Volles Profil fuer Kaeufer: Vor- und Nachname (nie oeffentlich, nur fuer die
 * Verifizierung), Geburtstag und Wohnort. Der Benutzername steht weiter in
 * "name".
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Kaeuferprofil';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach ([
            $d->text('vorname', 60, true),
            $d->text('nachname', 60, true),
            $d->text('geburtstag', 10, true),
            $d->text('land', 2, true),
            $d->text('plz', 10, true),
            $d->text('ort', 100, true),
        ] as $spalte) {
            $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $spalte);
        }
    }
};
