<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Mehrere Automaten-Standorte und ein eigener Zugang fuer Anbieterinnen.
 *
 * Der bisher einzelne Standort aus den Einstellungen wird als erster
 * Eintrag uebernommen, damit nach dem Deployment nichts verloren geht.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Standorte und Anbieterinnen-Zugang';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_standorte', [
            $d->id(),
            $d->text('name', 120),
            $d->langtext('adresse'),
            $d->langtext('hinweis'),
            $d->text('karten_link', 500, true),
            $d->langtext('oeffnungszeiten'),
            $d->jaNein('aktiv', true),
            $d->ganzzahl('reihenfolge', false, 0),
            $d->jaNein('ist_test', false),
            $d->angelegtAm(),
        ]));

        $fk = $db->istSqlite() ? 'INTEGER NULL' : 'BIGINT UNSIGNED NULL';
        $db->ddl("ALTER TABLE automat_stuecke ADD COLUMN standort_id {$fk}");
        $db->ddl($d->index('automat_stuecke', ['standort_id']));

        foreach ([
            $d->text('email', 190, true),
            $d->text('passwort_hash', 255, true),
            $d->text('einladung_hash', 64, true),
            $d->zeitpunkt('einladung_bis'),
            $d->zeitpunkt('zuletzt_angemeldet_am'),
        ] as $spalte) {
            $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $spalte);
        }
        $db->ddl($d->index('automat_anbieterinnen', ['email'], true));
        $db->ddl($d->index('automat_anbieterinnen', ['einladung_hash']));

        $db->ddl($d->tabelle('automat_anbieterin_sitzungen', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->text('token_hash', 64),
            $d->zeitpunkt('laeuft_ab_am', false),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('anbieterin_id', 'automat_anbieterinnen'),
        ]));
        $db->ddl($d->index('automat_anbieterin_sitzungen', ['token_hash'], true));

        // Kontaktadresse vorbelegen, falls noch keine eingetragen ist.
        $kontakt = $db->wert("SELECT wert FROM automat_einstellungen WHERE schluessel = 'kontakt_email'");
        if ($kontakt === null) {
            $db->einfuegen('automat_einstellungen', ['schluessel' => 'kontakt_email', 'wert' => 'hello@meinslip.de']);
        } elseif (trim((string) $kontakt) === '') {
            $db->ausfuehren("UPDATE automat_einstellungen SET wert = 'hello@meinslip.de' WHERE schluessel = 'kontakt_email'");
        }

        // Bisherigen Einzelstandort uebernehmen.
        $alt = [];
        foreach ($db->alle('SELECT schluessel, wert FROM automat_einstellungen') as $z) {
            $alt[(string) $z['schluessel']] = trim((string) ($z['wert'] ?? ''));
        }
        $name = $alt['standort_name'] ?? '';
        $adresse = $alt['standort_adresse'] ?? '';
        if ($name !== '' || $adresse !== '') {
            $id = $db->einfuegen('automat_standorte', [
                'name' => $name !== '' ? mb_substr($name, 0, 120) : 'Automat 1',
                'adresse' => $adresse,
                'hinweis' => $alt['standort_hinweis'] ?? '',
                'karten_link' => ($alt['karten_link'] ?? '') ?: null,
                'oeffnungszeiten' => $alt['oeffnungszeiten'] ?? '',
                'aktiv' => 1,
                'reihenfolge' => 0,
                'ist_test' => 0,
                'angelegt_am' => gmdate('Y-m-d H:i:s'),
            ]);
            $db->ausfuehren('UPDATE automat_stuecke SET standort_id = ? WHERE ist_test = 0', [$id]);
        }
    }
};
