<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Shops melden einen Artikel fuer den Automaten an: Das Stueck merkt sich
 * seinen Artikel. Dazu der Zeitpunkt, an dem es angekommen ist, und wer
 * welchen Automaten befuellt: Konten, die als Mitarbeiter eingetragen sind.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Stück gehört zu einem Shop-Artikel, Eingang und Mitarbeiter je Automat';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $fk = $db->istSqlite() ? 'INTEGER NULL' : 'BIGINT UNSIGNED NULL';
        $db->ddl("ALTER TABLE automat_stuecke ADD COLUMN artikel_id {$fk}");
        $db->ddl('ALTER TABLE automat_stuecke ADD COLUMN ' . $d->zeitpunkt('eingegangen_am'));
        $db->ddl($d->index('automat_stuecke', ['artikel_id']));

        $db->ddl($d->tabelle('automat_betreiber', [
            $d->id(),
            $d->fremdschluessel('standort_id'),
            $d->fremdschluessel('kaeufer_id'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_betreiber', ['standort_id', 'kaeufer_id'], true));
        $db->ddl($d->index('automat_betreiber', ['kaeufer_id']));
    }
};
