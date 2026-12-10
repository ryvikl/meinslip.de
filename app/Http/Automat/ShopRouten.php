<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Verbund;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Postleitzahlen;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Verifizierung;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;

/**
 * Shops der Anbieterinnen und die Nachrichten der Kaeufer.
 *
 * Gaeste sehen Shops, Artikel und Preise, aber nur unscharfe Fotos.
 * Scharfe Fotos und Schreiben gibt es nur mit Konto (ab 18 bestaetigt).
 */
final class ShopRouten
{
    private const UMKREISE = [10, 25, 50, 100, 250];

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $router->get('/suche', fn (Request $a): Response => $this->sichtbar(fn () => $this->suche($a)));
        $router->get('/orte', fn (Request $a): Response => $this->sichtbar(fn () => $this->orte($a)));
        $router->get('/shops', fn (Request $a): Response => $this->sichtbar(fn () => $this->shops()));
        $router->get('/shop/bild/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->bild((int) $p['id'])));
        $router->get('/shop/{slug}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->shop((string) $p['slug'], $a)));
        $router->get('/shop/{slug}/nachricht', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->zumChat((string) $p['slug'])));
        $router->get('/shop/{slug}/wunsch', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wunschSeite((string) $p['slug'])));
        $router->get('/shop/{slug}/{id}/nachricht', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->zumChat((string) $p['slug'], (int) $p['id'], $a->eingabe('kaufen') === '1')));
        $router->get('/konto/merkliste', fn (Request $a): Response => $this->sichtbar(fn () => $this->merkliste()));
        $router->post('/shop/{slug}/nachricht', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->schreiben($a, (string) $p['slug'], null)));
        $router->get('/shop/{slug}/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->artikel((string) $p['slug'], (int) $p['id'])));
        $router->post('/shop/{slug}/{id}/anfrage', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->schreiben($a, (string) $p['slug'], (int) $p['id'])));

        $router->get('/konto/nachrichten', fn (Request $a): Response => $this->sichtbar(fn () => $this->postfach($a)));
        $router->get('/konto/nachrichten/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->unterhaltung((int) $p['id'], $a)));
        $router->get('/konto/nachrichten/{id}/datei/{n}', fn (Request $a, array $p): Response => $this->sichtbar(function () use ($a, $p): Response {
            $anhang = $this->eigeneUnterhaltung((int) $p['id']) === null ? null : (new Chat($this->k->db()))->anhang((int) $p['id'], (int) $p['n']);

            return $anhang === null ? Response::text('Nicht gefunden', 404)
                : Response::dateiBereich($anhang['pfad'], $anhang['typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
        }));
        $router->post('/konto/nachrichten/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->antworten($a, (int) $p['id'])));
        $router->post('/konto/profil', fn (Request $a): Response => $this->sichtbar(fn () => $this->kontoProfil($a)));
        $router->post('/konto/shop', fn (Request $a): Response => $this->sichtbar(fn () => $this->shopEroeffnen($a)));
        $router->post('/konto/bild', fn (Request $a): Response => $this->sichtbar(fn () => $this->kontoBild($a)));
        $router->post('/konto/bild/loeschen', fn (Request $a): Response => $this->sichtbar(fn () => $this->kontoBildLoeschen($a)));
        $router->post('/konto/verifizierung', fn (Request $a): Response => $this->sichtbar(fn () => $this->kontoVerifizierung($a)));
        $router->get('/kaeufer/bild/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->kaeuferBild((int) $p['id'])));
        $router->post('/konto/name', fn (Request $a): Response => $this->sichtbar(fn () => $this->nameSetzen($a)));
    }

    private function sichtbar(callable $seite): Response
    {
        if (!$this->k->istSichtbar()) {
            return Response::weiterleitung('/');
        }

        return $seite();
    }

    /**
     * Schreiben darf nur, wer sich einen Benutzernamen gegeben hat. Sonst
     * wuesste die Anbieterin nicht, mit wem sie es zu tun hat.
     *
     * @param array<string,mixed> $konto
     */
    private function ohneBenutzername(array $konto): ?Response
    {
        if (trim((string) ($konto['name'] ?? '')) !== '') {
            return null;
        }

        return $this->meldungUndZurueck('/konto#profil', t('automatprofil.erst_benutzername'), 'fehler');
    }

    private function shopDb(): Shop
    {
        return new Shop($this->k->db());
    }

    private function meldungUndZurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, '/');

        return Response::weiterleitung($pfad, 303);
    }

    // --- Shops ------------------------------------------------------------------------

    private function shops(): Response
    {
        return $this->k->seite('automat.shops', [
            'titel' => t('automatshop.shops') . ' · MeinSlip',
            'weit' => true,
            'shops' => $this->shopDb()->shops($this->k->istVorschau()),
            'neueste' => $this->shopDb()->neueste($this->k->istVorschau(), 8),
        ]);
    }

    /** Vorschlaege fuer das PLZ-Feld: [{land, plz, ort}]. */
    private function orte(Request $a): Response
    {
        $land = strtoupper((string) $a->eingabe('land', ''));
        $treffer = (new Postleitzahlen())->vorschlaege(
            mb_substr((string) $a->eingabe('q', ''), 0, 60),
            in_array($land, Postleitzahlen::LAENDER, true) ? $land : null,
            10
        );

        return Response::json(array_map(
            static fn (array $o): array => ['land' => $o['land'], 'plz' => $o['plz'], 'ort' => $o['ort']],
            $treffer
        ));
    }

    private function suche(Request $a): Response
    {
        $text = mb_substr(trim((string) $a->eingabe('q', '')), 0, 80);
        $wo = mb_substr(trim((string) $a->eingabe('wo', '')), 0, 80);
        $umkreis = (int) $a->eingabe('umkreis', '50');
        $umkreis = in_array($umkreis, self::UMKREISE, true) ? $umkreis : 50;
        $uebergabe = $a->eingabe('uebergabe') === '1';
        $mitte = $wo === '' ? null : (new Postleitzahlen())->finden($wo);
        $kategorie = in_array($a->eingabe('kategorie'), Shop::KATEGORIEN, true) ? (string) $a->eingabe('kategorie') : '';
        $gesucht = $text !== '' || $wo !== '' || $uebergabe || $kategorie !== '';

        return $this->k->seite('automat.suche', [
            'titel' => t('automatsuche.titel') . ' · MeinSlip',
            'weit' => true,
            'text' => $text,
            'wo' => $wo,
            'umkreis' => $umkreis,
            'umkreise' => self::UMKREISE,
            'uebergabe' => $uebergabe,
            'kategorie' => $kategorie,
            'mitte' => $mitte,
            'gesucht' => $gesucht,
            'treffer' => !$gesucht || ($wo !== '' && $mitte === null)
                ? []
                : $this->shopDb()->suchen($this->k->istVorschau(), $text, $uebergabe, $mitte, $umkreis, 60, $kategorie),
        ]);
    }

    private function shop(string $slug, ?Request $a = null): Response
    {
        $shop = $this->shopDb()->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null) {
            return $this->k->seite('automat.text', ['titel' => 'MeinSlip', 'ueberschrift' => t('automatshop.shop_nicht_gefunden'), 'text' => ''], 404);
        }

        $profil = new \MeinSlip\Domain\Automat\Profil($this->k->db());
        $konto = $this->k->kaeufer();
        // Ohne Konto gibt es nur die Artikel: Beiträge und Bewertungen bleiben weg.
        $gast = $konto === null && $this->k->anbieterin() === null;
        $bewertungen = new \MeinSlip\Domain\Automat\Bewertungen($this->k->db());

        return $this->k->seite('automat.shop', [
            'titel' => $shop['pseudonym'] . ' · MeinSlip',
            'weit' => true,
            'shop' => $shop,
            'artikel' => $this->shopDb()->shopArtikel((int) $shop['id'], $this->k->istVorschau()),
            'gast' => $gast,
            'beitraege' => $gast ? [] : $profil->beitraege((int) $shop['id'], $konto === null ? null : (int) $konto['id']),
            'zahlen' => $profil->zahlen((int) $shop['id']),
            'folgt' => $konto !== null && $profil->folgt((int) $konto['id'], (int) $shop['id']),
            'hatStory' => (new \MeinSlip\Domain\Automat\Stories($this->k->db()))->hat((int) $shop['id']),
            'blockiert' => $konto !== null && (new \MeinSlip\Domain\Automat\Blockaden($this->k->db()))->gesetzt('kaeufer', (int) $konto['id'], (int) $shop['id']),
            'reiter' => !$gast && in_array($a?->eingabe('zeige'), ['beitraege', 'bewertungen'], true) ? (string) $a->eingabe('zeige') : 'artikel',
            'sterne' => $gast ? null : $bewertungen->schnitt((int) $shop['id']),
            'bewertungen' => $gast ? [] : $bewertungen->fuer((int) $shop['id']),
            'bewertbar' => $konto === null ? [] : $bewertungen->offen((int) $konto['id'], (int) $shop['id']),
            'eigenerShop' => $this->k->eigenerShop((int) $shop['id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    private function artikel(string $slug, int $id): Response
    {
        $artikel = $this->shopDb()->oeffentlicherArtikel($id, $this->k->istVorschau());
        if ($artikel === null || $artikel['shop_slug'] !== $slug) {
            return $this->k->seite('automat.text', ['titel' => 'MeinSlip', 'ueberschrift' => t('automatshop.artikel_nicht_gefunden'), 'text' => ''], 404);
        }

        return $this->k->seite('automat.artikel', [
            'titel' => $artikel['titel'] . ' · ' . $artikel['pseudonym'] . ' · MeinSlip',
            'artikel' => $artikel,
            'bilder' => $this->shopDb()->bilder($id),
            'eigen' => $this->k->eigenerShop((int) $artikel['anbieterin_id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    /**
     * Foto eines oeffentlichen Artikels. Ohne Konto nur die unscharfe
     * Vorschau, mit Konto das Foto.
     */
    private function bild(int $id): Response
    {
        $bild = $this->shopDb()->bild($id);
        $artikel = $bild === null ? null : $this->shopDb()->oeffentlicherArtikel((int) $bild['artikel_id'], $this->k->istVorschau());
        if ($artikel === null) {
            return Response::text('Nicht gefunden', 404);
        }
        // Scharf sieht, wer ein Konto hat: Käufer wie Anbieterin.
        $scharf = $this->k->kaeufer() !== null || $this->k->anbieterin() !== null;
        $pfad = Medien::pfad((string) ($scharf ? $bild['datei'] : $bild['vorschau']));
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Kontext::bildAntwort($pfad, $scharf ? Kontext::BILD_SCHARF : Kontext::BILD_VORSCHAU);
    }

    // --- Schreiben ---------------------------------------------------------------------

    /** Nachricht an eine Anbieterin, optional zu einem Artikel oder als Kaufanfrage. */
    /** Eigene Seite fuer die Wunschbestellung, erreichbar ueber den Knopf im Profil. */
    private function wunschSeite(string $slug): Response
    {
        $shop = $this->shopDb()->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            // Anbieterinnen koennen nichts bestellen, Gaeste melden sich erst an.
            return Response::weiterleitung($this->k->anbieterin() !== null ? '/shop/' . $slug : '/konto/anmelden?weiter=' . rawurlencode('/shop/' . $slug . '/wunsch'), 303);
        }
        if (($ohne = $this->ohneBenutzername($konto)) !== null) {
            return $ohne;
        }
        if (empty($shop['wuensche_an']) || !empty($shop['pause']) || $this->k->eigenerShop((int) $shop['id'])) {
            return Response::weiterleitung('/shop/' . $slug, 303);
        }

        return $this->k->seite('automat.wunsch', [
            'titel' => t('automatwunsch.anfragen') . ' · ' . $shop['pseudonym'],
            'shop' => $shop,
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    /**
     * "Nachricht" im Profil fuehrt direkt in die Unterhaltung mit diesem Shop.
     * Sie wird hier angelegt, taucht aber in beiden Postfaechern erst auf,
     * wenn die erste Nachricht drin ist.
     */
    private function zumChat(string $slug, ?int $artikelId = null, bool $kaufen = false): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/shop/' . $slug . ($artikelId === null ? '/nachricht' : '/' . $artikelId)), 303);
        }
        if (($ohne = $this->ohneBenutzername($konto)) !== null) {
            return $ohne;
        }
        $shop = $this->shopDb()->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null) {
            return Response::text('Nicht gefunden', 404);
        }
        // Im eigenen Shop fuehrt "Nachricht" ins Postfach, nicht in ein Selbstgespraech.
        if ($this->k->eigenerShop((int) $shop['id']) || (new Verbund($this->k->db()))->istEigenerShop((int) $konto['id'], (int) $shop['id'])) {
            return Response::weiterleitung('/mein-bereich/nachrichten', 303);
        }

        $ziel = '/konto/nachrichten/' . (new Chat($this->k->db()))->unterhaltung((int) $konto['id'], (int) $shop['id']);
        if ($artikelId !== null && $this->bezug($artikelId, (int) $shop['id'], $kaufen) !== null) {
            $ziel .= '?artikel=' . $artikelId . ($kaufen ? '&kaufen=1' : '');
        }

        return Response::weiterleitung($ziel . '#schreiben', 303);
    }

    /**
     * Der Artikel, auf den sich die naechste Nachricht bezieht: nur, wenn er
     * oeffentlich ist und zu dieser Anbieterin gehoert. Kaufen geht nur, solange
     * er zu haben ist.
     *
     * @return array{artikel:array<string,mixed>,kaufen:bool,bild:?int}|null
     */
    private function bezug(int $artikelId, int $anbieterinId, bool $kaufen): ?array
    {
        $artikel = $artikelId > 0 ? $this->shopDb()->oeffentlicherArtikel($artikelId, $this->k->istVorschau()) : null;
        if ($artikel === null || (int) $artikel['anbieterin_id'] !== $anbieterinId) {
            return null;
        }
        $bilder = $this->shopDb()->bilder($artikelId);

        return ['artikel' => $artikel, 'kaufen' => $kaufen && $artikel['status'] === Shop::ONLINE, 'bild' => $bilder === [] ? null : (int) $bilder[0]['id']];
    }

    private function merkliste(): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/merkliste'), 303);
        }

        return $this->k->seite('automat.konto-merkliste', [
            'titel' => t('automatprofil.merkliste') . ' · MeinSlip',
            'weit' => true,
            'merkliste' => (new Profil($this->k->db()))->merkliste((int) $konto['id']),
        ]);
    }

    private function schreiben(Request $a, string $slug, ?int $artikelId): Response
    {
        $ziel = '/shop/' . $slug . ($artikelId === null ? '' : '/' . $artikelId);
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode($ziel), 303);
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck($ziel, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        if (($ohne = $this->ohneBenutzername($konto)) !== null) {
            return $ohne;
        }
        $shop = $this->shopDb()->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $kauf = false;
        if ($artikelId !== null) {
            $artikel = $this->shopDb()->oeffentlicherArtikel($artikelId, $this->k->istVorschau());
            if ($artikel === null || (int) $artikel['anbieterin_id'] !== (int) $shop['id']) {
                return Response::text('Nicht gefunden', 404);
            }
            $kauf = $a->eingabe('kaufen') === '1';
            if ($kauf && $artikel['status'] !== Shop::ONLINE) {
                return $this->meldungUndZurueck($ziel, t('automatshop.nicht_mehr_zu_haben'), 'fehler');
            }
        }
        $text = (string) ($a->formular['text'] ?? '');
        if ($kauf && trim($text) === '') {
            $text = t('automatshop.kaufanfrage_standardtext');
        }
        $chat = new Chat($this->k->db());
        try {
            $uid = $chat->unterhaltung((int) $konto['id'], (int) $shop['id']);
            $chat->senden($uid, Chat::KAEUFER, $text, $artikelId, $kauf);
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck($ziel, $f->getMessage(), 'fehler');
        }
        Kontext::meldung(t($kauf ? 'automatshop.kaufanfrage_gesendet' : 'automatshop.nachricht_gesendet'), 'ok', '/');
        $this->k->push('anbieterin', (int) $shop['id'], (string) $konto['name'], t($kauf ? 'automatpush.kaufanfrage' : 'automatpush.nachricht'), '/mein-bereich/nachrichten/' . $uid);

        return Response::weiterleitung('/konto/nachrichten/' . $uid, 303);
    }

    // --- Nachrichten im Kaeuferkonto ----------------------------------------------------

    private function postfach(?Request $a = null): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/nachrichten'));
        }
        // Mit Shop gibt es ein Postfach fuer alles, und das liegt im Bereich.
        if ($this->k->anbieterin() !== null) {
            return Response::weiterleitung('/mein-bereich/nachrichten' . ($a?->eingabe('zeige') === 'archiv' ? '?zeige=archiv' : ''), 303);
        }

        return $this->k->seite('automat.konto-nachrichten', [
            'titel' => t('automatshop.nachrichten') . ' · MeinSlip',
            ...Chat::aufteilen((new Chat($this->k->db()))->fuerKaeufer((int) $konto['id']), $a?->eingabe('zeige') === 'archiv'),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    /** @return array<string,mixed>|null */
    private function eigeneUnterhaltung(int $id): ?array
    {
        $konto = $this->k->kaeufer();
        $u = $konto === null ? null : (new Chat($this->k->db()))->finden($id);

        return $u !== null && (int) $u['kaeufer_id'] === (int) $konto['id'] ? $u : null;
    }

    private function unterhaltung(int $id, ?Request $a = null): Response
    {
        if ($this->k->kaeufer() === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/nachrichten/' . $id));
        }
        $u = $this->eigeneUnterhaltung($id);
        if ($u === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $chat = new Chat($this->k->db());
        $nachrichten = $chat->nachrichten($id);
        $chat->gelesen($id, Chat::KAEUFER);

        return $this->k->seite('automat.chat', [
            'titel' => $u['pseudonym'] . ' · ' . t('automatshop.nachrichten') . ' · MeinSlip',
            'u' => $u,
            'nachrichten' => $nachrichten,
            'ich' => Chat::KAEUFER,
            'gegenueber' => (string) $u['pseudonym'],
            'aktion' => '/konto/nachrichten/' . $id,
            'zurueck' => '/konto/nachrichten',
            'bezug' => $a === null ? null : $this->bezug((int) $a->eingabe('artikel', '0'), (int) $u['anbieterin_id'], $a->eingabe('kaufen') === '1'),
            'shopLink' => $u['shop_slug'] ? '/shop/' . $u['shop_slug'] : null,
            'blockiert' => (new \MeinSlip\Domain\Automat\Blockaden($this->k->db()))->gesetzt('kaeufer', (int) $u['kaeufer_id'], (int) $u['anbieterin_id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    private function antworten(Request $a, int $id): Response
    {
        $u = $this->eigeneUnterhaltung($id);
        if ($u === null) {
            return Response::text('Nicht gefunden', 404);
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto/nachrichten/' . $id, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        if (($ohne = $this->ohneBenutzername((array) $this->k->kaeufer())) !== null) {
            return $ohne;
        }
        try {
            $chat = new Chat($this->k->db());
            $datei = $_FILES['anhang'] ?? null;
            $anhang = is_array($datei) && !is_array($datei['error'] ?? null) && (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $chat->anhangAnnehmen($datei) : null;
            $bezug = $this->bezug((int) $a->eingabe('artikel', '0'), (int) $u['anbieterin_id'], $a->eingabe('kaufen') === '1');
            $kauf = $bezug !== null && $bezug['kaufen'];
            $text = (string) ($a->formular['text'] ?? '');
            if ($kauf && trim($text) === '' && $anhang === null) {
                $text = t('automatshop.kaufanfrage_standardtext');
            }
            $chat->senden($id, Chat::KAEUFER, $text, $bezug === null ? null : (int) $bezug['artikel']['id'], $kauf, $anhang);
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto/nachrichten/' . $id, $f->getMessage(), 'fehler');
        }

        $this->k->push('anbieterin', (int) $u['anbieterin_id'], Chat::kaeuferName($u), t($kauf ? 'automatpush.kaufanfrage' : 'automatpush.nachricht'), '/mein-bereich/nachrichten/' . $id);

        return Response::weiterleitung('/konto/nachrichten/' . $id . '#ende', 303);
    }

    /** Name und Profilbild in einem Formular. */
    private function kontoProfil(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            (new Kaeuferkonten($this->k->db()))->profilAendern((int) $konto['id'], [
                'benutzername' => (string) $a->eingabe('benutzername', ''),
                'vorname' => (string) $a->eingabe('vorname', ''),
                'nachname' => (string) $a->eingabe('nachname', ''),
                'geburtstag' => Kaeuferkonten::geburtstagAus((string) $a->eingabe('geb_tag', ''), (string) $a->eingabe('geb_monat', ''), (string) $a->eingabe('geb_jahr', ''), (string) $a->eingabe('geburtstag', '')),
                'land' => (string) $a->eingabe('land', 'DE'),
                'plz' => (string) $a->eingabe('plz', ''),
                'ort' => (string) $a->eingabe('ort', ''),
            ]);
            $datei = $_FILES['profilbild'] ?? null;
            if (is_array($datei) && (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                (new Profil($this->k->db()))->kaeuferBildSetzen((int) $konto['id'], $datei);
            }
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto', $f->getMessage(), 'fehler');
        }

        return $this->meldungUndZurueck('/konto', t('automatprofil.profil_gespeichert'));
    }

    /** Aus dem Käuferkonto den eigenen Shop eröffnen. */
    private function shopEroeffnen(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        if ($a->eingabe('volljaehrig') !== '1') {
            return $this->meldungUndZurueck('/konto', t('automatshop.eroeffnen_haken_fehlt'), 'fehler');
        }
        try {
            (new Verbund($this->k->db()))->eroeffnen((int) $konto['id']);
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto', $f->getMessage(), 'fehler');
        }
        Kontext::meldung(t('automatshop.eroeffnet'), 'ok', '/mein-bereich');

        return Response::weiterleitung('/mein-bereich', 303);
    }

    private function kontoBild(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        $datei = $_FILES['profilbild'] ?? null;
        if (!is_array($datei) || is_array($datei['error'] ?? null) || (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $this->meldungUndZurueck('/konto', t('automatprofil.bild_fehlt'), 'fehler');
        }
        try {
            (new Profil($this->k->db()))->kaeuferBildSetzen((int) $konto['id'], $datei);
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto', $f->getMessage(), 'fehler');
        }

        return $this->meldungUndZurueck('/konto', t('automatprofil.bild_gespeichert'));
    }

    private function kontoBildLoeschen(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto !== null && Formularschutz::gueltig($a)) {
            (new Profil($this->k->db()))->kaeuferBildEntfernen((int) $konto['id']);
        }

        return Response::weiterleitung('/konto', 303);
    }

    private function kontoVerifizierung(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            (new Verifizierung($this->k->db()))->anfragen(Verifizierung::KAEUFER, (int) $konto['id']);
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto', $f->getMessage(), 'fehler');
        }

        return $this->meldungUndZurueck('/konto', t('automatprofil.verifizierung_angefragt_meldung'));
    }

    /** Profilbild eines Kaeufers: nur fuer Angemeldete, nie fuer Gaeste. */
    private function kaeuferBild(int $id): Response
    {
        if ($this->k->kaeufer() === null && $this->k->anbieterin() === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $bild = $this->k->db()->wert('SELECT profilbild FROM automat_kaeufer WHERE id = ?', [$id]);
        $pfad = is_string($bild) ? Medien::pfad($bild) : null;
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Kontext::bildAntwort($pfad, 'private, max-age=300');
    }

    private function nameSetzen(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->meldungUndZurueck('/konto', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            (new Kaeuferkonten($this->k->db()))->nameSetzen((int) $konto['id'], (string) $a->eingabe('name', ''));
        } catch (AutomatFehler $f) {
            return $this->meldungUndZurueck('/konto', $f->getMessage(), 'fehler');
        }

        return $this->meldungUndZurueck('/konto', t('automatshop.name_gespeichert'));
    }
}
