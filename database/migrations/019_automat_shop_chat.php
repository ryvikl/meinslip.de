<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Eigene Shops der Anbieterinnen und Nachrichten zwischen Kaeufern und
 * Anbieterinnen. Bezahlt wird noch nicht online: Ein Kauf ist eine Anfrage
 * im Chat, Zahlung und Versand klaeren beide direkt.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Shops und Nachrichten';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->text('shop_slug', 80, true));
        $db->ddl($d->index('automat_anbieterinnen', ['shop_slug'], true));
        $db->ddl('ALTER TABLE automat_kaeufer ADD COLUMN ' . $d->text('name', 40, true));

        $db->ddl($d->tabelle('automat_artikel', [
            $d->id(),
            $d->fremdschluessel('anbieterin_id'),
            $d->text('titel', 120),
            $d->langtext('beschreibung'),
            $d->ganzzahl('preis_cent', false, 0),
            $d->text('versand', 200, true),
            $d->schluesselwort('status', 20),
            $d->jaNein('ist_test', false),
            $d->angelegtAm(),
            $d->zeitpunkt('geaendert_am'),
            $d->fremdschluesselBedingung('anbieterin_id', 'automat_anbieterinnen'),
        ]));
        $db->ddl($d->index('automat_artikel', ['anbieterin_id', 'status']));

        $db->ddl($d->tabelle('automat_artikel_bilder', [
            $d->id(),
            $d->fremdschluessel('artikel_id'),
            $d->text('datei', 64),
            $d->text('vorschau', 64),
            $d->ganzzahl('reihenfolge', false, 0),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('artikel_id', 'automat_artikel'),
        ]));
        $db->ddl($d->index('automat_artikel_bilder', ['artikel_id']));

        $db->ddl($d->tabelle('automat_unterhaltungen', [
            $d->id(),
            $d->fremdschluessel('kaeufer_id'),
            $d->fremdschluessel('anbieterin_id'),
            $d->zeitpunkt('letzte_am', false),
            $d->zeitpunkt('kaeufer_gelesen_am'),
            $d->zeitpunkt('anbieterin_gelesen_am'),
            $d->zeitpunkt('gesperrt_am'),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('kaeufer_id', 'automat_kaeufer'),
            $d->fremdschluesselBedingung('anbieterin_id', 'automat_anbieterinnen'),
        ]));
        $db->ddl($d->index('automat_unterhaltungen', ['kaeufer_id', 'anbieterin_id'], true));
        $db->ddl($d->index('automat_unterhaltungen', ['anbieterin_id', 'letzte_am']));

        $db->ddl($d->tabelle('automat_chat_nachrichten', [
            $d->id(),
            $d->fremdschluessel('unterhaltung_id'),
            $d->schluesselwort('von', 20),
            $d->langtext('text', false),
            $d->fremdschluessel('artikel_id', true),
            $d->jaNein('ist_kaufanfrage', false),
            $d->angelegtAm(),
            $d->fremdschluesselBedingung('unterhaltung_id', 'automat_unterhaltungen'),
        ]));
        $db->ddl($d->index('automat_chat_nachrichten', ['unterhaltung_id', 'id']));

        // Shop-Adressen aus den Pseudonymen ableiten.
        $vergeben = [];
        foreach ($db->alle('SELECT id, pseudonym FROM automat_anbieterinnen ORDER BY id') as $a) {
            // Bewusst hier ausgeschrieben statt Shop::slugAus(): Eine Migration
            // darf sich nicht aendern, wenn der Code spaeter weiterwaechst.
            $basis = strtr(mb_strtolower(trim((string) $a['pseudonym'])), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
            $basis = trim((string) preg_replace('/[^a-z0-9]+/', '-', $basis), '-');
            $basis = $basis !== '' ? substr($basis, 0, 60) : 'shop-' . (int) $a['id'];
            $basis = $basis === 'bild' ? 'bild-shop' : $basis;
            $slug = $basis;
            for ($i = 2; isset($vergeben[$slug]); $i++) {
                $slug = $basis . '-' . $i;
            }
            $vergeben[$slug] = true;
            $db->ausfuehren('UPDATE automat_anbieterinnen SET shop_slug = ? WHERE id = ?', [$slug, (int) $a['id']]);
        }
    }
};
