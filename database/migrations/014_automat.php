<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Verkaufsautomat: Anbieterinnen, Stuecke mit QR-Code, Einloesungen,
 * Anfragen, Bewerbungen, Einstellungen und ein eigener Verwaltungszugang.
 *
 * Unabhaengig vom Marktplatz-Schema. Die Tabellen tragen das Praefix
 * automat_, damit beide Welten nebeneinander bestehen koennen.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Verkaufsautomat';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_einstellungen', [
            $d->id(),
            $d->text('schluessel', 60),
            $d->langtext('wert'),
        ]));
        $db->ddl($d->index('automat_einstellungen', ['schluessel'], true));

        // Pseudonym ist oeffentlich, alles andere bleibt intern. Ausweisbilder
        // werden nicht gespeichert, nur das Ergebnis der Pruefung.
        $db->ddl($d->tabelle('automat_anbieterinnen', [
            $d->id(),
            $d->text('pseudonym', 60),
            $d->langtext('vorstellung'),
            $d->schluesselwort('alter_status'),          // offen | geprueft | abgelehnt
            $d->zeitpunkt('alter_geprueft_am'),
            $d->langtext('alter_notiz'),
            $d->langtext('kontakt_intern'),
            $d->jaNein('aktiv', true),
            $d->jaNein('ist_test', false),
            $d->angelegtAm(),
        ]));

        $db->ddl($d->tabelle('automat_stuecke', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->text('artikelnummer', 40),
            $d->ganzzahl('preis_cent'),
            $d->text('code', 40),
            $d->langtext('nachricht_text'),
            $d->text('audio_datei', 120, true),
            $d->text('audio_typ', 60, true),
            $d->schluesselwort('status'),                // entwurf | im_automat | verkauft | archiviert
            $d->text('fach', 20, true),
            $d->langtext('notiz_intern'),
            $d->jaNein('ist_test', false),
            $d->zeitpunkt('im_automat_am'),
            $d->zeitpunkt('verkauft_am'),
            $d->zeitpunkt('eingeloest_am'),
            $d->text('einloese_hash', 64, true),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('anbieterin_id', 'automat_anbieterinnen', 'id', 'RESTRICT'),
        ]));
        $db->ddl($d->index('automat_stuecke', ['code'], true));
        $db->ddl($d->index('automat_stuecke', ['artikelnummer'], true));
        $db->ddl($d->index('automat_stuecke', ['anbieterin_id']));

        // Protokoll je Stueck. Bewusst ohne IP-Adresse und ohne Geraetekennung.
        $db->ddl($d->tabelle('automat_ereignisse', [
            $d->id(),
            $d->fremdschluessel('stueck_id'),
            $d->schluesselwort('art'),                   // aufgerufen | eingeloest | erneut_geoeffnet | bereits_eingeloest
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('stueck_id', 'automat_stuecke'),
        ]));
        $db->ddl($d->index('automat_ereignisse', ['stueck_id']));

        $db->ddl($d->tabelle('automat_anfragen', [
            $d->id(),
            $d->fremdschluessel('stueck_id'),
            $d->schluesselwort('art'),                   // mehr | antwort
            $d->langtext('nachricht'),
            $d->text('kontakt', 190, true),
            $d->jaNein('erledigt', false),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('stueck_id', 'automat_stuecke'),
        ]));
        $db->ddl($d->index('automat_anfragen', ['stueck_id']));

        $db->ddl($d->tabelle('automat_bewerbungen', [
            $d->id(),
            $d->text('pseudonym', 60),
            $d->text('kontakt', 190),
            $d->text('stadt', 120, true),
            $d->langtext('nachricht'),
            $d->jaNein('erledigt', false),
            $d->angelegtAm(),
        ]));

        $db->ddl($d->tabelle('automat_admins', [
            $d->id(),
            $d->text('email', 190),
            $d->text('passwort_hash', 255),
            $d->angelegtAm(),
            $d->zeitpunkt('zuletzt_angemeldet_am'),
        ]));
        $db->ddl($d->index('automat_admins', ['email'], true));

        $db->ddl($d->tabelle('automat_sitzungen', [
            $d->id(),
            $d->fremdschluessel('admin_id'),
            $d->text('token_hash', 64),
            $d->zeitpunkt('laeuft_ab_am', false),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('admin_id', 'automat_admins'),
        ]));
        $db->ddl($d->index('automat_sitzungen', ['token_hash'], true));

        $db->ddl($d->tabelle('automat_anmeldeversuche', [
            $d->id(),
            $d->text('quelle_hash', 64),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('automat_anmeldeversuche', ['quelle_hash']));
    }
};
