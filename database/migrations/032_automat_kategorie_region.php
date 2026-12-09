<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Artikel bekommen eine Kategorie zum Filtern. Die Region im Profil der
 * Anbieterin kommt jetzt aus der Postleitzahlenliste: Land und PLZ merken
 * wir uns, oeffentlich steht weiter nur der Ort.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Artikel-Kategorie und Region aus der PLZ-Liste';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl('ALTER TABLE automat_artikel ADD COLUMN ' . $d->text('kategorie', 20, true));
        $db->ddl($d->index('automat_artikel', ['kategorie']));
        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->text('land', 2, true));
        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->text('plz', 10, true));
    }
};
