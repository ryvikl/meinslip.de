<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Verifizierte Profile fuer Kaeufer und Anbieterinnen: wer es anfragt, wann
 * das Team es bestaetigt hat. Kaeufer bekommen dazu ein Profilbild.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: verifizierte Profile';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach (['automat_kaeufer', 'automat_anbieterinnen'] as $tabelle) {
            $db->ddl("ALTER TABLE {$tabelle} ADD COLUMN " . $d->zeitpunkt('verifiziert_am'));
            $db->ddl("ALTER TABLE {$tabelle} ADD COLUMN " . $d->zeitpunkt('verifizierung_angefragt_am'));
        }
        $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $d->text('profilbild', 60, true));
    }
};
