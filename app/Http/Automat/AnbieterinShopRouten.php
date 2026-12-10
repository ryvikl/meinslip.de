<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;

/**
 * Shop und Nachrichten im Bereich der Anbieterin (/mein-bereich/shop,
 * /mein-bereich/nachrichten). Artikel legt sie selbst an und setzt den Preis.
 * Sichtbar wird der Shop erst, wenn ihr Alter geprueft ist.
 */
final class AnbieterinShopRouten
{
    private const W = AnbieterinRouten::WURZEL;

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::W;
        $router->get($w . '/shop', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->uebersicht($ich)));
        $router->get($w . '/artikel/neu', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->formular($ich, null)));
        $router->post($w . '/artikel/neu', $this->schreibend(fn (Request $a, array $ich): Response => $this->speichern($a, $ich, null)));
        $router->get($w . '/artikel/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->formular($ich, (int) $p['id'])));
        $router->post($w . '/artikel/{id}', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->speichern($a, $ich, (int) $p['id'])));
        $router->post($w . '/artikel/{id}/status', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->status($a, $ich, (int) $p['id'])));
        $router->post($w . '/artikel/{id}/loeschen', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->loeschen($ich, (int) $p['id'])));
        $router->post($w . '/artikel/{id}/automat', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->automatAnmelden($a, $ich, (int) $p['id'])));
        $router->post($w . '/artikel/{id}/automat-zurueck', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->automatZurueck($ich, (int) $p['id'])));
        $router->get($w . '/stuecke/{id}/etikett', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->etikett($ich, (int) $p['id'])));
        $router->get($w . '/artikel-bild/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->bild($ich, (int) $p['id'])));
        $router->post($w . '/artikel-bild/{id}/loeschen', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->bildLoeschen($ich, (int) $p['id'])));

        $router->get($w . '/nachrichten', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->postfach($ich, $a)));
        $router->get($w . '/nachrichten/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->unterhaltung($ich, (int) $p['id'])));
        $router->get($w . '/nachrichten/{id}/datei/{n}', $this->geschuetzt(function (Request $a, array $ich, array $p): Response {
            $anhang = $this->eigeneUnterhaltung($ich, (int) $p['id']) === null ? null : (new Chat($this->k->db()))->anhang((int) $p['id'], (int) $p['n']);

            return $anhang === null ? Response::text('Nicht gefunden', 404)
                : Response::dateiBereich($anhang['pfad'], $anhang['typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
        }));
        $router->post($w . '/nachrichten/{id}', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->antworten($a, $ich, (int) $p['id'])));
        $router->post($w . '/nachrichten/{id}/sperren', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->sperren($a, $ich, (int) $p['id'])));
    }

    // --- Rahmen ------------------------------------------------------------------------

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            $ich = $this->k->anbieterin();
            if ($ich === null) {
                return Response::weiterleitung(self::W . '/anmelden');
            }

            return $ziel($a, $ich, $p);
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $ich, array $p) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                return $this->zurueck(self::W . '/shop', t('automatshop.formular_abgelaufen'), 'fehler');
            }

            return $ziel($a, $ich, $p);
        });
    }

    private function zurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, self::W);

        return Response::weiterleitung($pfad, 303);
    }

    /** @param array<string,mixed> $daten */
    private function seite(string $vorlage, array $daten = [], int $status = 200): Response
    {
        return $this->k->seite($vorlage, $daten + [
            'titel' => t('automatbereich.mein_bereich') . ' · MeinSlip',
            'meldung' => Kontext::meldungHolen(self::W),
            'fehler' => null,
        ], $status);
    }

    private function shop(): Shop
    {
        return new Shop($this->k->db());
    }

    /** @return array<string,mixed>|null */
    private function eigenerArtikel(array $ich, int $id): ?array
    {
        $artikel = $this->shop()->finden($id);

        return $artikel !== null && (int) $artikel['anbieterin_id'] === (int) $ich['id'] ? $artikel : null;
    }

    // --- Shop ----------------------------------------------------------------------------

    private function uebersicht(array $ich): Response
    {
        return $this->seite('automat.bereich-shop', [
            'ich' => $ich,
            'slug' => $this->shop()->slugFuer((int) $ich['id']),
            'basis' => $this->k->basisUrl(),
            'artikel' => $artikel = $this->shop()->artikelVon((int) $ich['id']),
            'automat' => (new Stuecke($this->k->db()))->zuArtikeln(array_map(static fn (array $r): int => (int) $r['id'], $artikel)),
            'ungelesen' => (new Chat($this->k->db()))->ungelesen(Chat::ANBIETERIN, (int) $ich['id']),
        ]);
    }

    private function formular(array $ich, ?int $id, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $artikel = $id === null ? null : $this->eigenerArtikel($ich, $id);
        if ($id !== null && $artikel === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $w = $eingabe ?? ($artikel === null
            ? ['titel' => '', 'beschreibung' => '', 'preis' => '', 'versand' => '', 'status' => Shop::ONLINE, 'kategorie' => '', 'land' => 'DE', 'plz' => '', 'ort' => '', 'uebergabe' => false]
            : $artikel + ['preis' => number_format((int) $artikel['preis_cent'] / 100, 2, ',', '')]);

        return $this->seite('automat.bereich-artikel', [
            'ich' => $ich,
            'artikel' => $artikel,
            'w' => $w,
            'bilder' => $artikel === null ? [] : $this->shop()->bilder((int) $artikel['id']),
            'stueck' => $artikel === null ? null : (new Stuecke($this->k->db()))->zuArtikel((int) $artikel['id']),
            'automaten' => (new \MeinSlip\Domain\Automat\Standorte($this->k->db()))->sichtbare($this->k->istVorschau() || (int) ($ich['ist_test'] ?? 0) === 1),
            'fehler' => $fehler,
        ], $fehler === null ? 200 : 422);
    }

    // --- Automat -------------------------------------------------------------------------

    /** Meldet den Artikel fuer den Automaten an und fuehrt gleich zur Nachricht samt Etikett. */
    private function automatAnmelden(Request $a, array $ich, int $id): Response
    {
        $artikel = $this->eigenerArtikel($ich, $id);
        if ($artikel === null) {
            return Response::text('Nicht gefunden', 404);
        }
        try {
            $stueck = (new Stuecke($this->k->db()))->ausArtikel($artikel, (int) $a->eingabe('standort_id', '0'));
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/artikel/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::W . '/stuecke/' . $stueck, t('automatbereich.automat_angemeldet'));
    }

    private function automatZurueck(array $ich, int $id): Response
    {
        $stuecke = new Stuecke($this->k->db());
        $stueck = $this->eigenerArtikel($ich, $id) === null ? null : $stuecke->zuArtikel($id);
        if ($stueck === null) {
            return Response::text('Nicht gefunden', 404);
        }
        try {
            $stuecke->zurueckziehen((int) $stueck['id'], (int) $ich['id']);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/artikel/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::W . '/artikel/' . $id, t('automatbereich.automat_zurueckgezogen'));
    }

    /** Das Etikett zum Ausdrucken: Der QR-Code kommt an den Artikel, bevor er zu uns geht. */
    private function etikett(array $ich, int $id): Response
    {
        $s = (new Stuecke($this->k->db()))->finden($id);
        if ($s === null || (int) $s['anbieterin_id'] !== (int) $ich['id']) {
            return Response::text('Nicht gefunden', 404);
        }
        $html = $this->k->ansicht->rendern('admin.etiketten', ['liste' => [$s + ['url' => $this->k->basisUrl() . '/s/' . $s['code']]]]);

        return Response::html($html, 200, ['Cache-Control' => 'no-store']);
    }

    private function speichern(Request $a, array $ich, ?int $id): Response
    {
        if ($id !== null && $this->eigenerArtikel($ich, $id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $daten = [
            'titel' => (string) $a->eingabe('titel', ''),
            'beschreibung' => (string) ($a->formular['beschreibung'] ?? ''),
            'preis' => (string) $a->eingabe('preis', ''),
            'versand' => (string) $a->eingabe('versand', ''),
            'status' => (string) $a->eingabe('status', Shop::ENTWURF),
            'kategorie' => (string) $a->eingabe('kategorie', ''),
            'land' => (string) $a->eingabe('land', 'DE'),
            'plz' => (string) $a->eingabe('plz', ''),
            'ort' => (string) $a->eingabe('ort', ''),
            'uebergabe' => $a->eingabe('uebergabe') === '1',
        ];
        $shop = $this->shop();
        try {
            if ($id === null) {
                $id = $shop->anlegen((int) $ich['id'], $daten);
            } else {
                $shop->aendern($id, $daten);
            }
            $this->fotosAnnehmen($id);
        } catch (AutomatFehler $f) {
            return $this->formular($ich, $id, $daten, $f->getMessage());
        }

        return $this->zurueck(self::W . '/artikel/' . $id, t('automatshop.artikel_gespeichert'));
    }

    private function fotosAnnehmen(int $artikelId): void
    {
        $roh = $_FILES['fotos'] ?? null;
        if (!is_array($roh) || !is_array($roh['name'] ?? null)) {
            return;
        }
        foreach (array_keys($roh['name']) as $i) {
            $datei = [
                'name' => $roh['name'][$i], 'type' => $roh['type'][$i], 'tmp_name' => $roh['tmp_name'][$i],
                'error' => $roh['error'][$i], 'size' => $roh['size'][$i],
            ];
            if ((int) $datei['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $this->shop()->bildHinzufuegen($artikelId, $datei);
        }
    }

    private function status(Request $a, array $ich, int $id): Response
    {
        if ($this->eigenerArtikel($ich, $id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        try {
            $this->shop()->statusSetzen($id, (string) $a->eingabe('status', ''));
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/shop', $f->getMessage(), 'fehler');
        }
        $zurueck = (string) $a->eingabe('zurueck', '');

        return $this->zurueck($zurueck === 'artikel' ? self::W . '/artikel/' . $id : self::W . '/shop', t('automatshop.status_gespeichert'));
    }

    private function loeschen(array $ich, int $id): Response
    {
        if ($this->eigenerArtikel($ich, $id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $this->shop()->loeschen($id);

        return $this->zurueck(self::W . '/shop', t('automatshop.artikel_geloescht'));
    }

    /** @return array<string,mixed>|null */
    private function eigenesBild(array $ich, int $id): ?array
    {
        $bild = $this->shop()->bild($id);

        return $bild !== null && $this->eigenerArtikel($ich, (int) $bild['artikel_id']) !== null ? $bild : null;
    }

    private function bild(array $ich, int $id): Response
    {
        $bild = $this->eigenesBild($ich, $id);
        $pfad = $bild === null ? null : Medien::pfad((string) $bild['datei']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Kontext::bildAntwort($pfad, Kontext::BILD_SCHARF);
    }

    private function bildLoeschen(array $ich, int $id): Response
    {
        $bild = $this->eigenesBild($ich, $id);
        if ($bild === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $this->shop()->bildLoeschen($id);

        return $this->zurueck(self::W . '/artikel/' . (int) $bild['artikel_id'], t('automatshop.foto_entfernt'));
    }

    // --- Nachrichten ----------------------------------------------------------------------

    private function postfach(array $ich, ?Request $a = null): Response
    {
        $chat = new Chat($this->k->db());
        // Ein Postfach fuer alles: Anfragen an den Shop und eigene an andere Shops.
        $konto = $this->k->kaeufer();
        $alle = $konto === null ? $chat->fuerAnbieterin((int) $ich['id']) : $chat->fuerBeide((int) $konto['id'], (int) $ich['id']);

        return $this->seite('automat.bereich-nachrichten', [
            'ich' => $ich,
            ...Chat::aufteilen($alle, $a?->eingabe('zeige') === 'archiv'),
        ]);
    }

    /** @return array<string,mixed>|null */
    private function eigeneUnterhaltung(array $ich, int $id): ?array
    {
        $u = (new Chat($this->k->db()))->finden($id);

        return $u !== null && (int) $u['anbieterin_id'] === (int) $ich['id'] ? $u : null;
    }

    private function unterhaltung(array $ich, int $id): Response
    {
        $u = $this->eigeneUnterhaltung($ich, $id);
        if ($u === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $chat = new Chat($this->k->db());
        $nachrichten = $chat->nachrichten($id);
        $chat->gelesen($id, Chat::ANBIETERIN);

        return $this->seite('automat.chat', [
            'u' => $u,
            'nachrichten' => $nachrichten,
            'ich' => Chat::ANBIETERIN,
            'gegenueber' => Chat::kaeuferName($u),
            'aktion' => self::W . '/nachrichten/' . $id,
            'zurueck' => self::W . '/nachrichten',
            'shopLink' => null,
            'blockiert' => (new \MeinSlip\Domain\Automat\Blockaden($this->k->db()))->gesetzt('anbieterin', (int) $u['kaeufer_id'], (int) $u['anbieterin_id']),
        ]);
    }

    private function antworten(Request $a, array $ich, int $id): Response
    {
        if ($this->eigeneUnterhaltung($ich, $id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        try {
            $chat = new Chat($this->k->db());
            $datei = $_FILES['anhang'] ?? null;
            $anhang = is_array($datei) && !is_array($datei['error'] ?? null) && (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $chat->anhangAnnehmen($datei) : null;
            $chat->senden($id, Chat::ANBIETERIN, (string) ($a->formular['text'] ?? ''), null, false, $anhang);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/nachrichten/' . $id, $f->getMessage(), 'fehler');
        }

        $u = $this->eigeneUnterhaltung($ich, $id);
        $this->k->push('kaeufer', (int) $u['kaeufer_id'], (string) $ich['pseudonym'], t('automatpush.nachricht'), '/konto/nachrichten/' . $id);

        return Response::weiterleitung(self::W . '/nachrichten/' . $id . '#ende', 303);
    }

    private function sperren(Request $a, array $ich, int $id): Response
    {
        if ($this->eigeneUnterhaltung($ich, $id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $an = $a->eingabe('gesperrt') === '1';
        (new Chat($this->k->db()))->sperren($id, $an);

        return $this->zurueck(self::W . '/nachrichten/' . $id, t($an ? 'automatshop.gesperrt' : 'automatshop.entsperrt'));
    }
}
