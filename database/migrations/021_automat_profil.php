<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Das Profil der Anbieterin wie bei einem Social-Media-Konto: Profilbild,
 * Status, Ort, Schlagworte, eigene Beitraege, Herzen und Follower.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Profil, Beitraege, Follower';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach ([
            $d->text('profilbild', 60, true),
            $d->text('status_text', 140, true),
            $d->zeitpunkt('status_am'),
            $d->text('ort', 60, true),
            $d->text('schlagworte', 200, true),
            $d->jaNein('pause', false),
        ] as $spalte) {
            $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $spalte);
        }

        $db->ddl($d->tabelle('automat_beitraege', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->langtext('text'),
            $d->text('bild', 60, true),
            $d->text('vorschau', 60, true),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('anbieterin_id', 'automat_anbieterinnen'),
        ]));
        $db->ddl($d->index('automat_beitraege', ['anbieterin_id']));

        $db->ddl($d->tabelle('automat_folgen', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('anbieterin_id'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_folgen', ['kaeufer_id', 'anbieterin_id'], true));
        $db->ddl($d->index('automat_folgen', ['anbieterin_id']));

        $db->ddl($d->tabelle('automat_herzen', [
            $d->id(),
            $d->fremdschluessel('beitrag_id'),
            $d->fremdschluessel('kaeufer_id'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_herzen', ['beitrag_id', 'kaeufer_id'], true));
    }
};
