<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Standort am Artikel: Land, Postleitzahl und Ort, dazu die Lage in
 * Zehntausendstel Grad fuer die Umkreissuche. "uebergabe" heisst: Die
 * Anbieterin gibt das Stueck auch persoenlich ab.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Standort und persoenliche Uebergabe';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach ([
            $d->text('land', 2, true),
            $d->text('plz', 10, true),
            $d->text('ort', 100, true),
            $d->ganzzahl('lat_e4', true),
            $d->ganzzahl('lng_e4', true),
            $d->jaNein('uebergabe', false),
        ] as $spalte) {
            $db->ddl('ALTER TABLE automat_artikel ADD COLUMN ' . $spalte);
        }
    }
};
