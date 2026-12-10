<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Schluessel fuer die Schnittstelle: Damit legt ein Programm oder ein
 * KI-Assistent im Namen eines Shops Artikel und Beitraege an. Gespeichert
 * wird nur der Hash, der Schluessel selbst ist nach dem Anlegen weg.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Schlüssel für API und MCP';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_api_schluessel', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->text('name', 60),
            $d->text('token_hash', 64),
            $d->text('anfang', 12),
            $d->zeitpunkt('zuletzt_benutzt_am'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_api_schluessel', ['token_hash'], true));
        $db->ddl($d->index('automat_api_schluessel', ['anbieterin_id']));
    }
};
