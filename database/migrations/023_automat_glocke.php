<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Die Glocke: merkt je Konto, wann die Aktivitaeten zuletzt angesehen wurden.
 * Die Aktivitaeten selbst stehen schon in Herzen, Folgen, Merkliste und
 * Beitraegen — eine eigene Tabelle braucht es dafuer nicht.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Glocke';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $d->zeitpunkt('glocke_gesehen_am'));
        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->zeitpunkt('glocke_gesehen_am'));
    }
};
