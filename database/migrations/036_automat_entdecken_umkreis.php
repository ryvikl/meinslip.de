<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Entdecken im Umkreis: Das Konto merkt sich, um welchen Ort und in welchem
 * Umkreis es Vorschlaege sehen will. Leer heisst: ueberall.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Umkreis für die Vorschläge unter Entdecken';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $d->text('entdecken_wo', 120, true));
        $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $d->ganzzahl('entdecken_umkreis', true));
    }
};
