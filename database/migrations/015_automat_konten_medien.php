<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Kaeuferkonten und Bilder/Videos je Stueck.
 *
 * Der Inhalt hinter dem QR-Code ist ab jetzt nur nach Registrierung sichtbar.
 * Ein eingeloester Code gehoert danach einem Konto statt einem Browser: Die
 * Nachricht laesst sich auf jedem Geraet nach der Anmeldung wieder oeffnen.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Kaeuferkonten und Medien';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_kaeufer', [
            $d->id(),
            $d->text('email', 190),
            $d->text('passwort_hash', 255),
            $d->zeitpunkt('volljaehrig_bestaetigt_am', false),
            $d->angelegtAm(),
            $d->zeitpunkt('zuletzt_angemeldet_am'),
        ]));
        $db->ddl($d->index('automat_kaeufer', ['email'], true));

        $db->ddl($d->tabelle('automat_kaeufer_sitzungen', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->text('token_hash', 64),
            $d->zeitpunkt('laeuft_ab_am', false),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('kaeufer_id', 'automat_kaeufer'),
        ]));
        $db->ddl($d->index('automat_kaeufer_sitzungen', ['token_hash'], true));

        $db->ddl($d->tabelle('automat_medien', [
            $d->id(),
            $d->fremdschluessel('stueck_id'),
            $d->schluesselwort('art'),               // bild | video
            $d->text('datei', 120),
            $d->text('typ', 60),
            $d->ganzzahl('reihenfolge', false, 0),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('stueck_id', 'automat_stuecke'),
        ]));
        $db->ddl($d->index('automat_medien', ['stueck_id']));

        $fk = $db->istSqlite() ? 'INTEGER NULL' : 'BIGINT UNSIGNED NULL';
        $db->ddl("ALTER TABLE automat_stuecke ADD COLUMN kaeufer_id {$fk}");
        $db->ddl("ALTER TABLE automat_anfragen ADD COLUMN kaeufer_id {$fk}");
        $db->ddl($d->index('automat_stuecke', ['kaeufer_id']));
    }
};
