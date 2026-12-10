<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Bewertungen;
use MeinSlip\Domain\Automat\Blockaden;
use MeinSlip\Domain\Automat\Kommentare;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Meldestelle;
use MeinSlip\Domain\Automat\Glocke;
use MeinSlip\Domain\Automat\Postleitzahlen;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Stories;
use MeinSlip\Domain\Automat\Wuensche;
use MeinSlip\Http\Formularschutz;

/**
 * Das Soziale rund um die Shops: Timeline, Wischen, Folgen, Herzen.
 *
 * Gaeste duerfen alles ansehen, Fotos aus Beitraegen aber nur unscharf.
 * Folgen, Herzen und Merken brauchen ein Konto.
 */
final class ProfilRouten
{
    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $router->get('/aktivitaet', fn (Request $a): Response => $this->sichtbar(fn () => $this->aktivitaet()));
        $router->get('/aktivitaet/stand', fn (Request $a): Response => Response::json($this->k->zaehler()));
        $router->get('/timeline', fn (Request $a): Response => $this->sichtbar(fn () => $this->timeline($a)));
        $router->get('/entdecken', fn (Request $a): Response => $this->sichtbar(fn () => $this->entdecken($a)));
        $router->post('/entdecken/umkreis', fn (Request $a): Response => $this->sichtbar(fn () => $this->umkreisSetzen($a)));
        $router->post('/entdecken/neu', fn (Request $a): Response => $this->sichtbar(fn () => $this->stapelNeu($a)));
        $router->post('/entdecken/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wischen($a, (int) $p['id'])));
        $router->get('/shop/bild/profil/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->profilbild((int) $p['id'])));
        $router->get('/shop/bild/beitrag/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->beitragBild((int) $p['id'])));
        $router->get('/shop/video/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->beitragVideo($a, (int) $p['id'])));
        $router->post('/shop/{slug}/folgen', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->folgen($a, (string) $p['slug'])));
        $router->post('/shop/{slug}/wunsch', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wunsch($a, (string) $p['slug'])));
        $router->post('/shop/{slug}/bewertung', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->bewerten($a, (string) $p['slug'])));
        $router->get('/konto/wuensche', fn (Request $a): Response => $this->sichtbar(fn () => $this->meineWuensche()));
        $router->post('/konto/wuensche/{id}/zurueck', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wunschZurueck($a, (int) $p['id'])));
        $router->get('/mein-bereich/wuensche', fn (Request $a): Response => $this->sichtbar(fn () => $this->wuenscheAnMich()));
        $router->post('/mein-bereich/wuensche/schalter', fn (Request $a): Response => $this->sichtbar(fn () => $this->wunschSchalter($a)));
        $router->post('/mein-bereich/wuensche/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wunschAntwort($a, (int) $p['id'])));
        $router->get('/push/schluessel', fn (Request $a): Response => $this->pushSchluessel());
        $router->post('/push/abo', fn (Request $a): Response => $this->pushAbo($a, true));
        $router->post('/push/abo/loeschen', fn (Request $a): Response => $this->pushAbo($a, false));
        $router->get('/story/{slug}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->story($a, (string) $p['slug'])));
        $router->get('/shop/bild/story/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->storyBild((int) $p['id'])));
        $router->get('/beitrag/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->beitrag($a, (int) $p['id'])));
        $router->post('/beitrag/{id}/kommentar', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->kommentieren($a, (int) $p['id'])));
        $router->post('/kommentar/{id}/loeschen', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->kommentarLoeschen($a, (int) $p['id'])));
        $router->post('/melden', fn (Request $a): Response => $this->sichtbar(fn () => $this->melden($a)));
        $router->post('/shop/{slug}/blockieren', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->shopBlockieren($a, (string) $p['slug'])));
        $router->post('/mein-bereich/blockieren/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->kaeuferBlockieren($a, (int) $p['id'])));
        $router->post('/beitrag/{id}/herz', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->herz($a, (int) $p['id'])));
    }

    private function sichtbar(callable $seite): Response
    {
        return $this->k->istSichtbar() ? $seite() : Response::weiterleitung('/');
    }

    private function profil(): Profil
    {
        return new Profil($this->k->db());
    }

    /** Antwort fuer Formular und fuer das Skript: dieselbe Route, zwei Sprachen. */
    private function fertig(Request $a, string $zurueck, array $daten = []): Response
    {
        return str_contains((string) $a->kopfzeile('accept'), 'application/json')
            ? Response::json(['ok' => true] + $daten)
            : Response::weiterleitung($zurueck, 303);
    }

    private function anmeldenNoetig(Request $a, string $weiter): Response
    {
        return str_contains((string) $a->kopfzeile('accept'), 'application/json')
            ? Response::json(['ok' => false, 'anmelden' => '/konto/anmelden'], 401)
            : Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode($weiter), 303);
    }

    /** Nur eigene Pfade als Ruecksprung, sonst die Timeline. */
    private static function zurueck(Request $a): string
    {
        $ziel = (string) $a->eingabe('zurueck', '/timeline');

        return preg_match('#^/(timeline(\?nur=folge)?|shop/[a-z0-9-]{1,80}(/\d{1,10})?|beitrag/\d{1,10}|konto(/nachrichten/\d{1,10}|/wuensche)?|mein-bereich(/nachrichten/\d{1,10}|/einstellungen)?)$#', $ziel) ? $ziel : '/timeline';
    }

    // --- Glocke -----------------------------------------------------------------

    /** Was seit dem letzten Blick passiert ist. Der Aufruf selbst gilt als Blick. */
    private function aktivitaet(): Response
    {
        $k = $this->k->kaeufer();
        $a = $this->k->anbieterin();
        if ($k === null && $a === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/aktivitaet'), 303);
        }
        $glocke = new Glocke($this->k->db());
        $liste = array_merge(
            $k === null ? [] : $glocke->fuerKaeufer((int) $k['id'], $this->k->istVorschau()),
            $a === null ? [] : $glocke->fuerAnbieterin((int) $a['id'])
        );
        usort($liste, static fn (array $x, array $y): int => strcmp($y['zeit'], $x['zeit']));
        $glocke->gesehen($k === null ? null : (int) $k['id'], $a === null ? null : (int) $a['id']);

        $antwort = $this->k->seite('automat.aktivitaet', [
            'titel' => t('automatglocke.titel') . ' · MeinSlip',
            'eintraege' => $liste,
            'istAnbieterin' => $a !== null,
        ]);

        return $antwort;
    }

    // --- Timeline ---------------------------------------------------------------

    private function timeline(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        // Beiträge gibt es nur mit Konto. Gäste sehen stattdessen die Einladung, sich anzumelden.
        $gast = $konto === null && $this->k->anbieterin() === null;
        $nurFolge = $a->eingabe('nur') === 'folge' && $konto !== null;
        $vor = max(0, (int) $a->eingabe('vor', '0'));
        $beitraege = $gast ? [] : $this->profil()->timeline(
            $this->k->istVorschau(),
            $konto === null ? null : (int) $konto['id'],
            $nurFolge ? (int) $konto['id'] : null,
            $vor,
            21
        );
        $mehr = count($beitraege) > 20;

        return $this->k->seite('automat.timeline', [
            'titel' => t('automatprofil.timeline') . ' · MeinSlip',
            'vollbreit' => true,
            'beitraege' => array_slice($beitraege, 0, 20),
            'mehr' => $mehr,
            'nurFolge' => $nurFolge,
            'gast' => $gast,
            'meldung' => Kontext::meldungHolen('/'),
            'stories' => $vor > 0 ? [] : (new Stories($this->k->db()))->leiste($this->k->istVorschau(), $konto === null ? null : (int) $konto['id']),
        ]);
    }

    private function herz(Request $a, int $id): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, '/timeline');
        }
        $beitrag = $this->profil()->beitrag($id);
        if (!Formularschutz::gueltig($a) || $beitrag === null) {
            return $this->fertig($a, self::zurueck($a));
        }
        $gesetzt = $this->profil()->herz($id, (int) $konto['id']);
        $anzahl = (int) $this->k->db()->wert('SELECT COUNT(*) FROM automat_herzen WHERE beitrag_id = ?', [$id]);

        return $this->fertig($a, self::zurueck($a) . '#beitrag-' . $id, ['gesetzt' => $gesetzt, 'anzahl' => $anzahl]);
    }

    private function folgen(Request $a, string $slug): Response
    {
        // Aus der Liste »Folge ich« geht es dorthin zurück, sonst ins Profil.
        $ziel = $a->eingabe('zurueck') === '/konto/folge-ich' ? '/konto/folge-ich' : '/shop/' . $slug;
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, $ziel);
        }
        if (trim((string) ($konto['name'] ?? '')) === '') {
            Kontext::meldung(t('automatprofil.erst_benutzername'), 'fehler', '/');

            return Response::weiterleitung('/konto#profil', 303);
        }
        $shop = (new Shop($this->k->db()))->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop !== null && Formularschutz::gueltig($a)) {
            try {
                if ($this->profil()->folgen((int) $konto['id'], (int) $shop['id'])) {
                    $this->k->push('anbieterin', (int) $shop['id'], (string) $konto['name'], t('automatpush.folgt'), '/aktivitaet');
                }
            } catch (AutomatFehler $f) {
                Kontext::meldung($f->getMessage(), 'fehler', '/');
            }
        }

        return Response::weiterleitung($ziel, 303);
    }

    // --- Wunschbestellung und Bewertungen ---------------------------------------

    private function wunsch(Request $a, string $slug): Response
    {
        $ziel = '/shop/' . $slug;
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, $ziel);
        }
        $shop = (new Shop($this->k->db()))->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null || !Formularschutz::gueltig($a)) {
            return self::sagen($ziel, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        if (trim((string) ($konto['name'] ?? '')) === '') {
            return self::sagen('/konto#profil', t('automatprofil.erst_benutzername'), 'fehler');
        }
        try {
            [, $uid] = (new Wuensche($this->k->db()))->anfragen((int) $konto['id'], (int) $shop['id'], (string) $a->eingabe('text', ''), (string) $a->eingabe('tragedauer', ''), (string) $a->eingabe('budget', ''));
        } catch (AutomatFehler $f) {
            return self::sagen($ziel . '/wunsch', $f->getMessage(), 'fehler');
        }
        $this->k->push('anbieterin', (int) $shop['id'], (string) $konto['name'], t('automatpush.wunsch'), '/mein-bereich/wuensche');

        return self::sagen('/konto/nachrichten/' . $uid, t('automatwunsch.gesendet'));
    }

    private function bewerten(Request $a, string $slug): Response
    {
        $ziel = '/shop/' . $slug . '?zeige=bewertungen';
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, '/shop/' . $slug);
        }
        $shop = (new Shop($this->k->db()))->shopPerSlug($slug, $this->k->istVorschau());
        if ($shop === null || !Formularschutz::gueltig($a)) {
            return self::sagen($ziel, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        [$art, $id] = array_pad(explode('-', (string) $a->eingabe('fuer', ''), 2), 2, '0');
        try {
            (new Bewertungen($this->k->db()))->abgeben((int) $konto['id'], (int) $shop['id'], $art, (int) $id, (int) $a->eingabe('sterne', '0'), (string) $a->eingabe('text', ''));
        } catch (AutomatFehler $f) {
            return self::sagen($ziel, $f->getMessage(), 'fehler');
        }
        $this->k->push('anbieterin', (int) $shop['id'], (string) $konto['name'], t('automatpush.bewertung'), $ziel);

        return self::sagen($ziel, t('automatwunsch.bewertung_danke'));
    }

    private function meineWuensche(): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/wuensche'), 303);
        }

        return $this->k->seite('automat.konto-wuensche', [
            'titel' => t('automatwunsch.meine') . ' · MeinSlip',
            'wuensche' => (new Wuensche($this->k->db()))->fuerKaeufer((int) $konto['id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    private function wunschZurueck(Request $a, int $id): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null || !Formularschutz::gueltig($a)) {
            return Response::weiterleitung('/konto/wuensche', 303);
        }
        try {
            (new Wuensche($this->k->db()))->zurueckziehen($id, (int) $konto['id']);
        } catch (AutomatFehler $f) {
            return self::sagen('/konto/wuensche', $f->getMessage(), 'fehler');
        }

        return self::sagen('/konto/wuensche', t('automatwunsch.zurueckgezogen'));
    }

    private function wuenscheAnMich(): Response
    {
        $ich = $this->k->anbieterin();
        if ($ich === null) {
            return Response::weiterleitung('/konto/anmelden', 303);
        }

        return $this->k->seite('automat.bereich-wuensche', [
            'titel' => t('automatwunsch.titel') . ' · MeinSlip',
            'ich' => $ich,
            'wuensche' => (new Wuensche($this->k->db()))->fuerAnbieterin((int) $ich['id']),
            'meldung' => Kontext::meldungHolen('/mein-bereich'),
        ]);
    }

    private function wunschSchalter(Request $a): Response
    {
        $ich = $this->k->anbieterin();
        if ($ich !== null && Formularschutz::gueltig($a)) {
            $this->k->db()->ausfuehren('UPDATE automat_anbieterinnen SET wuensche_an = ? WHERE id = ?', [$a->eingabe('an') === '1' ? 1 : 0, (int) $ich['id']]);
        }

        return Response::weiterleitung('/mein-bereich/wuensche', 303);
    }

    private function wunschAntwort(Request $a, int $id): Response
    {
        $ziel = '/mein-bereich/wuensche';
        $ich = $this->k->anbieterin();
        if ($ich === null) {
            return Response::weiterleitung('/konto/anmelden', 303);
        }
        if (!Formularschutz::gueltig($a)) {
            return self::sagen($ziel, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        $w = new Wuensche($this->k->db());
        $aktion = (string) $a->eingabe('aktion', '');
        try {
            $uid = match ($aktion) {
                'annehmen' => $w->annehmen($id, (int) $ich['id'], (string) $a->eingabe('preis', ''), (string) $a->eingabe('antwort', '')),
                'ablehnen' => $w->ablehnen($id, (int) $ich['id'], (string) $a->eingabe('antwort', '')),
                'erledigen' => $w->erledigen($id, (int) $ich['id']),
                default => throw new AutomatFehler(t('automatshop.formular_abgelaufen')),
            };
        } catch (AutomatFehler $f) {
            return self::sagen($ziel, $f->getMessage(), 'fehler');
        }
        $wunsch = $w->finden($id);
        $this->k->push('kaeufer', (int) $wunsch['kaeufer_id'], (string) $ich['pseudonym'], t('automatpush.wunsch_' . $aktion), '/konto/nachrichten/' . $uid);

        return self::sagen($ziel, t('automatwunsch.gespeichert'));
    }

    // --- Push -------------------------------------------------------------------

    private function pushSchluessel(): Response
    {
        if ($this->k->kaeufer() === null && $this->k->anbieterin() === null) {
            return Response::json(['ok' => false], 401);
        }

        return Response::json(['ok' => true, 'schluessel' => (new \MeinSlip\Domain\Automat\Push($this->k->db(), $this->k->basisUrl()))->schluessel()['oeffentlich']]);
    }

    private function pushAbo(Request $a, bool $an): Response
    {
        $konto = $this->k->kaeufer();
        $ich = $this->k->anbieterin();
        if (($konto === null && $ich === null) || !Formularschutz::gueltig($a)) {
            return Response::json(['ok' => false], 401);
        }
        $push = new \MeinSlip\Domain\Automat\Push($this->k->db(), $this->k->basisUrl());
        try {
            $an
                ? $push->abonnieren($konto === null ? null : (int) $konto['id'], $ich === null ? null : (int) $ich['id'], (string) $a->eingabe('endpunkt', ''), (string) $a->eingabe('p256dh', ''), (string) $a->eingabe('auth', ''))
                : $push->abbestellen((string) $a->eingabe('endpunkt', ''));
        } catch (AutomatFehler $f) {
            return Response::json(['ok' => false, 'fehler' => $f->getMessage()], 422);
        }

        return Response::json(['ok' => true]);
    }

    // --- Stories ----------------------------------------------------------------

    /** Eine Story je Seite: geht ohne Skript, das Skript blaettert nur von selbst weiter. */
    private function story(Request $a, string $slug): Response
    {
        $shop = (new Shop($this->k->db()))->shopPerSlug($slug, $this->k->istVorschau());
        $konto = $this->k->kaeufer();
        $stories = $shop === null ? [] : (new Stories($this->k->db()))->von((int) $shop['id'], $konto === null ? null : (int) $konto['id']);
        if ($stories === []) {
            return Response::weiterleitung($shop === null ? '/timeline' : '/shop/' . $slug, 303);
        }
        $n = (int) $a->eingabe('n', '0');
        if ($n < 1) {
            // Einstieg: bei der ersten, die noch nicht gesehen ist.
            $n = 1;
            foreach ($stories as $i => $s) {
                if ((int) $s['gesehen'] === 0) {
                    $n = $i + 1;
                    break;
                }
            }
        }
        $n = min($n, count($stories));
        $s = $stories[$n - 1];
        if ($konto !== null) {
            (new Stories($this->k->db()))->gesehen((int) $s['id'], (int) $konto['id']);
        }

        return $this->k->seite('automat.story', [
            'titel' => $shop['pseudonym'] . ' · MeinSlip',
            'vollbreit' => true,
            'shop' => $shop,
            's' => $s,
            'n' => $n,
            'anzahl' => count($stories),
        ]);
    }

    private function storyBild(int $id): Response
    {
        $s = (new Stories($this->k->db()))->finden($id);
        $a = $s === null ? null : $this->k->db()->eine(
            "SELECT ist_test FROM automat_anbieterinnen WHERE id = ? AND aktiv = 1 AND alter_status = 'geprueft'",
            [(int) $s['anbieterin_id']]
        );
        if ($a === null || ((int) $a['ist_test'] === 1 && !$this->k->istVorschau())) {
            return Response::text('Nicht gefunden', 404);
        }
        $scharf = $this->k->kaeufer() !== null || $this->k->anbieterin() !== null;
        $pfad = Medien::pfad((string) ($scharf ? $s['bild'] : $s['vorschau']));

        return $pfad === null
            ? Response::text('Nicht gefunden', 404)
            : Kontext::bildAntwort($pfad, $scharf ? Kontext::BILD_SCHARF : Kontext::BILD_VORSCHAU);
    }

    // --- Kommentare -------------------------------------------------------------

    private function beitrag(Request $a, int $id): Response
    {
        $konto = $this->k->kaeufer();
        $ich = $this->k->anbieterin();
        if ($konto === null && $ich === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/beitrag/' . $id), 303);
        }
        $b = $this->profil()->einBeitrag($id, $this->k->istVorschau(), $konto === null ? null : (int) $konto['id']);
        if ($b === null) {
            return $this->k->seite('automat.text', ['titel' => 'MeinSlip', 'ueberschrift' => t('automatgemeinschaft.beitrag_weg'), 'text' => ''], 404);
        }
        $eigen = $ich !== null && (int) $ich['id'] === (int) $b['anbieterin_id'];
        $blockiert = $konto !== null && (new Blockaden($this->k->db()))->zwischen((int) $konto['id'], (int) $b['anbieterin_id']);
        $daten = [
            'b' => $b,
            'eigen' => $eigen,
            'kommentare' => $this->darfSehen($b) ? (new Kommentare($this->k->db()))->zuBeitrag($id) : [],
            'darfSchreiben' => $eigen || ($konto !== null && !$blockiert && $this->darfSehen($b)),
            'meldung' => Kontext::meldungHolen('/'),
        ];
        // Das Kommentar-Blatt holt sich nur die Kommentare, ohne Seite drumherum.
        if (self::alsTeil($a)) {
            return $this->k->teil('automat.kommentar-teil', $daten, ['X-Teil' => 'kommentare']);
        }

        return $this->k->seite('automat.beitrag', $daten + ['titel' => $b['pseudonym'] . ' · MeinSlip']);
    }

    /** Fragt das Kommentar-Blatt? Dann geht die Antwort als Teilstück zurück, nicht als ganze Seite. */
    private static function alsTeil(Request $a): bool
    {
        return $a->eingabe('teil') === 'kommentare';
    }

    private function kommentieren(Request $a, int $id): Response
    {
        $ziel = '/beitrag/' . $id;
        $teil = self::alsTeil($a);
        $konto = $this->k->kaeufer();
        $ich = $this->k->anbieterin();
        if ($konto === null && $ich === null) {
            return $this->anmeldenNoetig($a, $ziel);
        }
        if (!Formularschutz::gueltig($a)) {
            return Response::weiterleitung($ziel . ($teil ? '?teil=kommentare' : ''), 303);
        }
        $b = $this->profil()->beitrag($id);
        $alsAnbieterin = $ich !== null && $b !== null && (int) $b['anbieterin_id'] === (int) $ich['id'];
        if ($b !== null && !$this->darfSehen($b)) {
            Kontext::meldung(t('automatmedien.nur_follower_hinweis'), 'fehler', '/');

            return Response::weiterleitung($ziel . ($teil ? '?teil=kommentare' : ''), 303);
        }
        if (!$alsAnbieterin && $konto === null) {
            Kontext::meldung(t('automatgemeinschaft.nur_eigene'), 'fehler', '/');

            return Response::weiterleitung($ziel . ($teil ? '?teil=kommentare' : ''), 303);
        }
        if (!$alsAnbieterin && trim((string) ($konto['name'] ?? '')) === '') {
            Kontext::meldung(t('automatprofil.erst_benutzername'), 'fehler', '/');

            return Response::weiterleitung($teil ? $ziel . '?teil=kommentare' : '/konto#profil', 303);
        }
        try {
            $neu = (new Kommentare($this->k->db()))->schreiben(
                $id,
                $alsAnbieterin ? null : (int) $konto['id'],
                $alsAnbieterin ? (int) $ich['id'] : null,
                (string) $a->eingabe('text', '')
            );
        } catch (AutomatFehler $f) {
            Kontext::meldung($f->getMessage(), 'fehler', '/');

            return Response::weiterleitung($ziel . ($teil ? '?teil=kommentare' : '#kommentare'), 303);
        }

        if (!$alsAnbieterin) {
            $this->k->push('anbieterin', (int) $b['anbieterin_id'], (string) $konto['name'], t('automatpush.kommentar'), $ziel . '#kommentare');
        }

        return Response::weiterleitung($ziel . ($teil ? '?teil=kommentare' : '#kommentar-' . $neu), 303);
    }

    private function kommentarLoeschen(Request $a, int $id): Response
    {
        $konto = $this->k->kaeufer();
        $ich = $this->k->anbieterin();
        $beitragId = (int) $this->k->db()->wert('SELECT beitrag_id FROM automat_kommentare WHERE id = ?', [$id]);
        if (Formularschutz::gueltig($a) && ($konto !== null || $ich !== null)) {
            (new Kommentare($this->k->db()))->loeschen($id, $konto === null ? null : (int) $konto['id'], $ich === null ? null : (int) $ich['id']);
        }

        return Response::weiterleitung($beitragId > 0 ? '/beitrag/' . $beitragId . (self::alsTeil($a) ? '?teil=kommentare' : '#kommentare') : '/timeline', 303);
    }

    // --- Melden und Blockieren --------------------------------------------------

    /** Meldung in den richtigen Topf: der Bereich der Anbieterin liest seinen eigenen. */
    private static function sagen(string $ziel, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, str_starts_with($ziel, '/mein-bereich') ? '/mein-bereich' : '/');

        return Response::weiterleitung($ziel, 303);
    }

    private function melden(Request $a): Response
    {
        $ziel = self::zurueck($a);
        $konto = $this->k->kaeufer();
        $ich = $this->k->anbieterin();
        if ($konto === null && $ich === null) {
            return $this->anmeldenNoetig($a, $ziel);
        }
        if (!Formularschutz::gueltig($a)) {
            return self::sagen($ziel, t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            (new Meldestelle($this->k->db()))->melden(
                $konto !== null ? Blockaden::KAEUFER : Blockaden::ANBIETERIN,
                (int) ($konto !== null ? $konto['id'] : $ich['id']),
                (string) $a->eingabe('art', ''),
                (int) $a->eingabe('id', '0'),
                (string) $a->eingabe('grund', ''),
                (string) $a->eingabe('notiz', '')
            );
        } catch (AutomatFehler $f) {
            return self::sagen($ziel, $f->getMessage(), 'fehler');
        }

        return self::sagen($ziel, t('automatgemeinschaft.gemeldet'));
    }

    private function shopBlockieren(Request $a, string $slug): Response
    {
        $ziel = self::zurueck($a);
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, '/shop/' . $slug);
        }
        $shop = (new Shop($this->k->db()))->shopPerSlug($slug, true);
        if ($shop === null || !Formularschutz::gueltig($a)) {
            return Response::weiterleitung($ziel, 303);
        }
        $an = $a->eingabe('an') === '1';
        $b = new Blockaden($this->k->db());
        $an ? $b->setzen(Blockaden::KAEUFER, (int) $konto['id'], (int) $shop['id']) : $b->aufheben(Blockaden::KAEUFER, (int) $konto['id'], (int) $shop['id']);

        return self::sagen($ziel, t($an ? 'automatgemeinschaft.blockiert' : 'automatgemeinschaft.freigegeben', ['name' => (string) $shop['pseudonym']]));
    }

    private function kaeuferBlockieren(Request $a, int $kaeuferId): Response
    {
        $ziel = self::zurueck($a);
        $ich = $this->k->anbieterin();
        if ($ich === null) {
            return Response::weiterleitung('/konto/anmelden', 303);
        }
        $da = $this->k->db()->eine('SELECT id, name FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
        if ($da === null || !Formularschutz::gueltig($a)) {
            return Response::weiterleitung($ziel, 303);
        }
        $an = $a->eingabe('an') === '1';
        $b = new Blockaden($this->k->db());
        $an ? $b->setzen(Blockaden::ANBIETERIN, $kaeuferId, (int) $ich['id']) : $b->aufheben(Blockaden::ANBIETERIN, $kaeuferId, (int) $ich['id']);
        $name = trim((string) ($da['name'] ?? '')) ?: t('automatshop.kaeufer_nr', ['nr' => (string) $kaeuferId]);

        return self::sagen($ziel, t($an ? 'automatgemeinschaft.blockiert' : 'automatgemeinschaft.freigegeben', ['name' => $name]));
    }

    // --- Wischen ----------------------------------------------------------------

    private function entdecken(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        // Mit Konto gilt, was dort eingestellt ist. Gäste stellen es über die Adresse ein.
        if ($konto !== null) {
            $wahl = $this->profil()->umkreis((int) $konto['id']);
        } else {
            $km = (int) $a->eingabe('umkreis', '50');
            $wo = $a->eingabe('aus') === '1' ? '' : mb_substr(trim((string) $a->eingabe('wo', '')), 0, 80);
            $wahl = ['wo' => $wo, 'umkreis' => in_array($km, Profil::UMKREISE, true) ? $km : 50];
        }
        $mitte = $wahl['wo'] === '' ? null : (new Postleitzahlen())->finden($wahl['wo']);
        if ($mitte !== null) {
            $wahl['wo'] = $mitte['plz'] . ' ' . $mitte['ort'];
        }
        $ich = $this->k->anbieterin();
        $meldung = Kontext::meldungHolen('/');
        if ($wahl['wo'] !== '' && $mitte === null) {
            $meldung ??= ['art' => 'fehler', 'text' => t('automatprofil.umkreis_unbekannt')];
        }

        return $this->k->seite('automat.entdecken', [
            'titel' => t('automatprofil.entdecken') . ' · MeinSlip',
            'vollbreit' => true,
            // Der eigene Shop gehört nicht in den eigenen Stapel.
            'stapel' => $this->profil()->stapel($this->k->istVorschau(), $konto === null ? null : (int) $konto['id'], 20, $mitte, $wahl['umkreis'], null, $ich === null ? null : (int) $ich['id']),
            'wo' => $wahl['wo'],
            'umkreis' => $wahl['umkreis'],
            'mitte' => $mitte,
            // Noch nichts eingestellt: Der Wohnort aus dem Profil steht schon im Feld.
            'woVorschlag' => $konto === null ? '' : trim(($konto['plz'] ?? '') . ' ' . ($konto['ort'] ?? '')),
            'meldung' => $meldung,
        ]);
    }

    /** Ort und Umkreis für die Vorschläge merken. */
    private function umkreisSetzen(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, '/entdecken');
        }
        if (!Formularschutz::gueltig($a)) {
            return self::sagen('/entdecken', t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            $this->profil()->umkreisSetzen((int) $konto['id'], $a->eingabe('aus') === '1' ? '' : (string) $a->eingabe('wo', ''), (int) $a->eingabe('umkreis', '50'));
        } catch (AutomatFehler $f) {
            return self::sagen('/entdecken', $f->getMessage(), 'fehler');
        }

        return Response::weiterleitung('/entdecken', 303);
    }

    private function wischen(Request $a, int $id): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return $this->anmeldenNoetig($a, '/entdecken');
        }
        if (Formularschutz::gueltig($a)) {
            $this->profil()->wischen((int) $konto['id'], $id, $a->eingabe('richtung') === 'ja');
        }

        return $this->fertig($a, '/entdecken');
    }

    private function stapelNeu(Request $a): Response
    {
        $konto = $this->k->kaeufer();
        if ($konto !== null && Formularschutz::gueltig($a)) {
            $this->profil()->stapelZuruecksetzen((int) $konto['id']);
        }

        return Response::weiterleitung('/entdecken', 303);
    }

    // --- Bilder -----------------------------------------------------------------

    /** Das Profilbild ist oeffentlich: Die Anbieterin waehlt es dafuer aus. */
    private function profilbild(int $id): Response
    {
        $a = $this->k->db()->eine(
            "SELECT profilbild, ist_test FROM automat_anbieterinnen WHERE id = ? AND aktiv = 1 AND alter_status = 'geprueft'",
            [$id]
        );
        $pfad = $a === null || ((int) $a['ist_test'] === 1 && !$this->k->istVorschau()) ? null : Medien::pfad((string) $a['profilbild']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Kontext::bildAntwort($pfad, 'public, max-age=300');
    }

    /** Beitraege nur fuer Follower: sehen darf, wer folgt, und die Anbieterin selbst. */
    private function darfSehen(array $b): bool
    {
        if ((int) ($b['nur_follower'] ?? 0) === 0) {
            return true;
        }
        $ich = $this->k->anbieterin();
        $konto = $this->k->kaeufer();

        return ($ich !== null && (int) $ich['id'] === (int) $b['anbieterin_id'])
            || ($konto !== null && $this->profil()->folgt((int) $konto['id'], (int) $b['anbieterin_id']));
    }

    /** Videos gibt es nur mit Konto: eine unscharfe Fassung laesst sich nicht erzeugen. */
    private function beitragVideo(Request $a, int $id): Response
    {
        $b = $this->k->db()->eine(
            "SELECT b.video, b.video_typ, b.nur_follower, b.anbieterin_id, a.ist_test FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE b.id = ? AND a.aktiv = 1 AND a.alter_status = 'geprueft'",
            [$id]
        );
        $angemeldet = $this->k->kaeufer() !== null || $this->k->anbieterin() !== null;
        if ($b === null || $b['video'] === null || !$angemeldet || !$this->darfSehen($b) || ((int) $b['ist_test'] === 1 && !$this->k->istVorschau())) {
            return Response::text('Nicht gefunden', 404);
        }
        $pfad = Medien::pfad((string) $b['video']);

        return $pfad === null
            ? Response::text('Nicht gefunden', 404)
            : Response::dateiBereich($pfad, (string) $b['video_typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
    }

    private function beitragBild(int $id): Response
    {
        $b = $this->k->db()->eine(
            "SELECT b.bild, b.vorschau, b.nur_follower, b.anbieterin_id, a.ist_test FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE b.id = ? AND a.aktiv = 1 AND a.alter_status = 'geprueft'",
            [$id]
        );
        if ($b === null || ((int) $b['ist_test'] === 1 && !$this->k->istVorschau())) {
            return Response::text('Nicht gefunden', 404);
        }
        $scharf = ($this->k->kaeufer() !== null || $this->k->anbieterin() !== null) && $this->darfSehen($b);
        $pfad = Medien::pfad((string) ($scharf ? $b['bild'] : $b['vorschau']));
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Kontext::bildAntwort($pfad, $scharf ? Kontext::BILD_SCHARF : Kontext::BILD_VORSCHAU);
    }
}
