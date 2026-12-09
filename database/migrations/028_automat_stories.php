<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/** Stories: ein Foto mit kurzem Text, 24 Stunden sichtbar. */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Stories';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_stories', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->text('bild', 60),
            $d->text('vorschau', 60),
            $d->text('text', 200, true),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_stories', ['anbieterin_id', 'angelegt_am']));

        $db->ddl($d->tabelle('automat_story_blicke', [
            $d->id(),
            $d->fremdschluessel('story_id'),
            $d->fremdschluessel('kaeufer_id'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_story_blicke', ['story_id', 'kaeufer_id'], true));
    }
};
