<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Eigene Besucherstatistik.
 *
 * Zwei getrennte Ebenen:
 * - web_reichweite zaehlt Seitenaufrufe je Tag und Pfad, ohne jede Kennung.
 *   Das laeuft immer mit.
 * - web_sitzungen und web_ereignisse haengen an zufaelligen Kennungen aus dem
 *   Browser und werden nur mit Einwilligung geschrieben. IP-Adressen und
 *   Browserkennungen stehen nirgends.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Besucherstatistik';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('web_reichweite', [
            $d->id(),
            $d->text('tag', 10),
            $d->text('pfad', 200),
            $d->ganzzahl('aufrufe', false, 0),
        ]));
        $db->ddl($d->index('web_reichweite', ['tag', 'pfad'], true));

        $db->ddl($d->tabelle('web_sitzungen', [
            $d->id(),
            $d->text('kennung', 40),
            $d->text('besucher', 40),
            $d->zeitpunkt('begonnen_am', false),
            $d->zeitpunkt('zuletzt_am', false),
            $d->text('einstieg', 200, true),
            $d->text('ausstieg', 200, true),
            $d->text('herkunft', 120, true),
            $d->text('utm_quelle', 80, true),
            $d->text('utm_medium', 80, true),
            $d->text('utm_kampagne', 80, true),
            $d->schluesselwort('geraet'),
            $d->text('sprache', 12, true),
            $d->ganzzahl('seitenaufrufe', false, 0),
            $d->ganzzahl('klicks', false, 0),
            $d->ganzzahl('aktiv_ms', false, 0),
        ]));
        $db->ddl($d->index('web_sitzungen', ['kennung'], true));
        $db->ddl($d->index('web_sitzungen', ['begonnen_am']));
        $db->ddl($d->index('web_sitzungen', ['besucher']));

        $db->ddl($d->tabelle('web_ereignisse', [
            $d->id(),
            $d->text('sitzung', 40),
            $d->text('besucher', 40),
            $d->zeitpunkt('zeit', false),
            $d->schluesselwort('art'),
            $d->text('pfad', 200, true),
            $d->langtext('daten'),
            $d->text('client_id', 40),
        ]));
        $db->ddl($d->index('web_ereignisse', ['sitzung', 'client_id'], true));
        $db->ddl($d->index('web_ereignisse', ['zeit']));
        $db->ddl($d->index('web_ereignisse', ['art', 'zeit']));

        // Verknuepfung Browser <-> Konto. Entsteht erst, wenn jemand mit
        // Einwilligung angemeldet unterwegs ist.
        $db->ddl($d->tabelle('web_besucher_konto', [
            $d->id(),
            $d->text('besucher', 40),
            $d->schluesselwort('art'),                 // kaeufer | anbieterin
            $d->ganzzahl('konto_id'),
            $d->angelegtAm(),
        ]));
        $db->ddl($d->index('web_besucher_konto', ['besucher', 'art', 'konto_id'], true));
    }
};
