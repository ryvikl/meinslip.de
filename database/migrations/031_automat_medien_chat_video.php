<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/** Fotos und Sprachnachrichten im Chat, Videos und Follower-Beitraege. */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Chat-Anhaenge, Videos, Beitraege nur fuer Follower';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach ([$d->text('datei', 60, true), $d->text('datei_art', 10, true), $d->text('datei_typ', 40, true)] as $spalte) {
            $db->ddl('ALTER TABLE automat_chat_nachrichten ADD COLUMN ' . $spalte);
        }
        foreach ([$d->text('video', 60, true), $d->text('video_typ', 40, true), $d->jaNein('nur_follower', false)] as $spalte) {
            $db->ddl('ALTER TABLE automat_beitraege ADD COLUMN ' . $spalte);
        }
    }
};
