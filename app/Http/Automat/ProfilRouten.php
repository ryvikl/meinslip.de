<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Glocke;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;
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
        $router->get('/entdecken', fn (Request $a): Response => $this->sichtbar(fn () => $this->entdecken()));
        $router->post('/entdecken/neu', fn (Request $a): Response => $this->sichtbar(fn () => $this->stapelNeu($a)));
        $router->post('/entdecken/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->wischen($a, (int) $p['id'])));
        $router->get('/shop/bild/profil/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->profilbild((int) $p['id'])));
        $router->get('/shop/bild/beitrag/{id}', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->beitragBild((int) $p['id'])));
        $router->post('/shop/{slug}/folgen', fn (Request $a, array $p): Response => $this->sichtbar(fn () => $this->folgen($a, (string) $p['slug'])));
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

        return preg_match('#^/(timeline(\?nur=folge)?|shop/[a-z0-9-]{1,80})$#', $ziel) ? $ziel : '/timeline';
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
        $nurFolge = $a->eingabe('nur') === 'folge' && $konto !== null;
        $vor = max(0, (int) $a->eingabe('vor', '0'));
        $beitraege = $this->profil()->timeline(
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
        $ziel = '/shop/' . $slug;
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
            $this->profil()->folgen((int) $konto['id'], (int) $shop['id']);
        }

        return Response::weiterleitung($ziel, 303);
    }

    // --- Wischen ----------------------------------------------------------------

    private function entdecken(): Response
    {
        $konto = $this->k->kaeufer();

        return $this->k->seite('automat.entdecken', [
            'titel' => t('automatprofil.entdecken') . ' · MeinSlip',
            'vollbreit' => true,
            'stapel' => $this->profil()->stapel($this->k->istVorschau(), $konto === null ? null : (int) $konto['id']),
        ]);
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

        return Response::datei($pfad, 'image/jpeg', ['Cache-Control' => 'public, max-age=300', 'Content-Disposition' => 'inline']);
    }

    private function beitragBild(int $id): Response
    {
        $b = $this->k->db()->eine(
            "SELECT b.bild, b.vorschau, a.ist_test FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE b.id = ? AND a.aktiv = 1 AND a.alter_status = 'geprueft'",
            [$id]
        );
        if ($b === null || ((int) $b['ist_test'] === 1 && !$this->k->istVorschau())) {
            return Response::text('Nicht gefunden', 404);
        }
        $pfad = Medien::pfad((string) ($this->k->kaeufer() !== null ? $b['bild'] : $b['vorschau']));
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::datei($pfad, 'image/jpeg', ['Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
    }
}
