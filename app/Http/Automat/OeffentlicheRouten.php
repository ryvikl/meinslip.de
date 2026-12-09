<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Env;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\DeployEndpunkt;
use MeinSlip\Http\Einrichtung;
use MeinSlip\Http\Formularschutz;

/**
 * Alles, was Besucher und Kaeufer sehen: Startseite, Standort, Bewerbung,
 * Rechtstexte und die Seite hinter dem QR-Code.
 */
final class OeffentlicheRouten
{
    private const EINLOESE_COOKIE = 'ms_stueck';

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $router->get('/', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.start')));
        $router->get('/automat', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.finden', ['titel' => 'Automat finden · MeinSlip'])));
        $router->get('/anbieterin-werden', fn (Request $a): Response => $this->sichtbar(fn () => $this->bewerbungSeite()));
        $router->post('/anbieterin-werden', fn (Request $a): Response => $this->sichtbar(fn () => $this->bewerben($a)));
        $router->get('/impressum', fn (Request $a): Response => $this->rechtstext('impressum', 'Impressum'));
        $router->get('/datenschutz', fn (Request $a): Response => $this->rechtstext('datenschutz', 'Datenschutz'));

        $router->get('/vorschau/{token}', fn (Request $a, array $p): Response => $this->vorschauStarten((string) $p['token']));
        $router->post('/vorschau-beenden', fn (Request $a): Response => $this->vorschauBeenden($a));

        $router->get('/s/{code}', fn (Request $a, array $p): Response => $this->stueckSeite($a, (string) $p['code']));
        $router->post('/s/{code}/oeffnen', fn (Request $a, array $p): Response => $this->oeffnen($a, (string) $p['code']));
        $router->get('/s/{code}/audio', fn (Request $a, array $p): Response => $this->audio($a, (string) $p['code']));
        $router->post('/s/{code}/mehr', fn (Request $a, array $p): Response => $this->anfrage($a, (string) $p['code'], Anfragen::MEHR));
        $router->post('/s/{code}/antwort', fn (Request $a, array $p): Response => $this->anfrage($a, (string) $p['code'], Anfragen::ANTWORT));

        $router->get('/robots.txt', static fn (): Response => Response::text("User-agent: *\nDisallow: /\n"));
        $router->get('/zustand', fn (): Response => $this->zustand());
        $router->get('/einrichten', fn (Request $a): Response => (new Einrichtung($this->k->wurzel))->behandeln($a));
        $router->post('/deploy/migrieren', fn (Request $a): Response => (new DeployEndpunkt(
            Env::get('DEPLOY_TOKEN', '') ?? '',
            $this->k->db(),
            $this->k->wurzel . '/database/migrations'
        ))->behandeln($a));
    }

    /** Vor der Veroeffentlichung sehen Besucher nur "Bald verfuegbar". */
    private function sichtbar(callable $seite): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }

        return $seite();
    }

    private function bald(): Response
    {
        $html = $this->k->ansicht->rendern('automat.bald', []);

        return Response::html($html, 200, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function rechtstext(string $schluessel, string $titel): Response
    {
        // Impressum und Datenschutz sind auch vor dem Start erreichbar.
        return $this->k->seite('automat.text', [
            'titel' => $titel . ' · MeinSlip',
            'ueberschrift' => $titel,
            'text' => $this->k->einstellungen()->wert($schluessel),
        ]);
    }

    private function vorschauStarten(string $token): Response
    {
        $erwartet = $this->k->vorschauToken();
        if ($erwartet === null || !hash_equals($erwartet, $token)) {
            return $this->bald();
        }
        Kontext::cookie(Kontext::VORSCHAU_COOKIE, $erwartet, 86400 * 30);

        return Response::weiterleitung('/');
    }

    private function vorschauBeenden(Request $a): Response
    {
        if (Formularschutz::gueltig($a)) {
            Kontext::cookie(Kontext::VORSCHAU_COOKIE, '', -1);
        }

        return Response::weiterleitung('/');
    }

    private function bewerbungSeite(array $daten = [], int $status = 200): Response
    {
        return $this->k->seite('automat.anbieterin', $daten + [
            'titel' => 'Anbieterin werden · MeinSlip',
            'fehler' => null,
            'gesendet' => false,
            'eingabe' => [],
        ], $status);
    }

    private function bewerben(Request $a): Response
    {
        $eingabe = [
            'pseudonym' => (string) $a->eingabe('pseudonym', ''),
            'kontakt' => (string) $a->eingabe('kontakt', ''),
            'stadt' => (string) $a->eingabe('stadt', ''),
            'nachricht' => (string) $a->eingabe('nachricht', ''),
        ];

        if (!Formularschutz::gueltig($a)) {
            return $this->bewerbungSeite(['fehler' => 'Die Sitzung ist abgelaufen. Bitte sende das Formular noch einmal.', 'eingabe' => $eingabe], 400);
        }
        // Unsichtbares Feld. Menschen fuellen es nicht aus, einfache Bots schon.
        if (($a->eingabe('webseite', '') ?? '') !== '') {
            return $this->bewerbungSeite(['gesendet' => true]);
        }
        if ($a->eingabe('volljaehrig') !== '1') {
            return $this->bewerbungSeite(['fehler' => 'Bitte bestätige, dass du mindestens 18 Jahre alt bist.', 'eingabe' => $eingabe], 422);
        }
        if ($a->eingabe('datenschutz') !== '1') {
            return $this->bewerbungSeite(['fehler' => 'Bitte bestätige die Datenschutzhinweise.', 'eingabe' => $eingabe], 422);
        }

        try {
            (new Anfragen($this->k->db()))->bewerbungErfassen(
                $eingabe['pseudonym'],
                $eingabe['kontakt'],
                $eingabe['stadt'],
                $eingabe['nachricht']
            );
        } catch (AutomatFehler $f) {
            return $this->bewerbungSeite(['fehler' => $f->getMessage(), 'eingabe' => $eingabe], 422);
        }

        return $this->bewerbungSeite(['gesendet' => true]);
    }

    // --- QR-Code ----------------------------------------------------------

    /**
     * Sucht das Stueck zum Code. Testdaten gibt es nur in der Vorschau,
     * fuer alle anderen verhalten sie sich wie ein unbekannter Code.
     *
     * @return array<string,mixed>|null
     */
    private function stueck(string $code): ?array
    {
        $stueck = (new Stuecke($this->k->db()))->perCode(strtolower($code));
        if ($stueck === null) {
            return null;
        }
        if ((int) $stueck['ist_test'] === 1 && !$this->k->istVorschau()) {
            return null;
        }

        return $stueck;
    }

    private function schluessel(): ?string
    {
        $wert = $_COOKIE[self::EINLOESE_COOKIE] ?? null;

        return is_string($wert) ? $wert : null;
    }

    private function stueckSeite(Request $a, string $code): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }

        $stueck = $this->stueck($code);
        if ($stueck === null) {
            return $this->k->seite('automat.code', ['zustand' => 'unbekannt'], 404);
        }

        $stuecke = new Stuecke($this->k->db());
        $daten = ['stueck' => $stueck, 'code' => (string) $stueck['code']];

        if (Stuecke::schluesselPasst($stueck, $this->schluessel())) {
            $stuecke->protokollieren((int) $stueck['id'], 'erneut_geoeffnet');

            return $this->nachrichtSeite($a, $stueck);
        }

        if ($stueck['eingeloest_am'] !== null) {
            $stuecke->protokollieren((int) $stueck['id'], 'bereits_eingeloest');

            return $this->k->seite('automat.code', $daten + ['zustand' => 'eingeloest'], 410);
        }

        if (!Stuecke::einloesbar($stueck)) {
            return $this->k->seite('automat.code', $daten + ['zustand' => 'gesperrt'], 404);
        }

        $stuecke->protokollieren((int) $stueck['id'], 'aufgerufen');

        return $this->k->seite('automat.code', $daten + ['zustand' => 'bereit']);
    }

    private function oeffnen(Request $a, string $code): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        $stueck = $this->stueck($code);
        if ($stueck === null) {
            return $this->k->seite('automat.code', ['zustand' => 'unbekannt'], 404);
        }
        $ziel = '/s/' . $stueck['code'];

        if (!Formularschutz::gueltig($a)) {
            return Response::weiterleitung($ziel, 303);
        }
        if (Stuecke::schluesselPasst($stueck, $this->schluessel()) || !Stuecke::einloesbar($stueck)) {
            return Response::weiterleitung($ziel, 303);
        }

        $schluessel = (new Stuecke($this->k->db()))->einloesen((int) $stueck['id']);
        if ($schluessel !== null) {
            // Gilt nur fuer genau diesen Code. Ein Jahr lang, dann reicht es.
            Kontext::cookie(self::EINLOESE_COOKIE, $schluessel, 86400 * 365, $ziel);
        }

        return Response::weiterleitung($ziel, 303);
    }

    /** @param array<string,mixed> $stueck */
    private function nachrichtSeite(Request $a, array $stueck, array $extra = [], int $status = 200): Response
    {
        $weitere = (new Stuecke($this->k->db()))->weitereImAutomaten(
            (int) $stueck['anbieterin_id'],
            (int) $stueck['id'],
            $this->k->istVorschau()
        );

        return $this->k->seite('automat.nachricht', $extra + [
            'stueck' => $stueck,
            'code' => (string) $stueck['code'],
            'weitere' => $weitere,
            'mehrGezeigt' => $a->eingabe('mehr') === '1',
            'antwortGesendet' => $a->eingabe('antwort') === '1',
            'fehler' => null,
        ], $status);
    }

    private function audio(Request $a, string $code): Response
    {
        $stueck = $this->stueck($code);
        if ($stueck === null || !Stuecke::schluesselPasst($stueck, $this->schluessel())) {
            return Response::text('Nicht gefunden', 404);
        }
        $pfad = Audio::pfad($stueck['audio_datei'] ?? null);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $stueck['audio_typ'], $a->kopfzeile('range'), [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function anfrage(Request $a, string $code, string $art): Response
    {
        $stueck = $this->stueck($code);
        if ($stueck === null || !Stuecke::schluesselPasst($stueck, $this->schluessel())) {
            return $this->k->seite('automat.code', ['zustand' => 'unbekannt'], 404);
        }
        $ziel = '/s/' . $stueck['code'];
        if (!Formularschutz::gueltig($a)) {
            return Response::weiterleitung($ziel, 303);
        }

        try {
            (new Anfragen($this->k->db()))->erfassen(
                (int) $stueck['id'],
                $art,
                (string) $a->eingabe('nachricht', ''),
                (string) $a->eingabe('kontakt', '')
            );
        } catch (AutomatFehler $f) {
            return $this->nachrichtSeite($a, $stueck, ['fehler' => $f->getMessage()], 422);
        }

        return Response::weiterleitung($ziel . ($art === Anfragen::MEHR ? '?mehr=1#mehr' : '?antwort=1#antwort'), 303);
    }

    private function zustand(): Response
    {
        $zustand = ['anwendung' => 'ok', 'zeit' => gmdate('c')];
        try {
            $db = $this->k->db();
            $db->wert('SELECT COUNT(*) FROM automat_einstellungen');
            $zustand['datenbank'] = 'ok';
            $zustand['audiospeicher'] = is_dir(Audio::verzeichnis()) && is_writable(Audio::verzeichnis()) ? 'ok' : 'fehlt';
        } catch (\Throwable) {
            $zustand['datenbank'] = 'fehler';
        }

        return Response::json($zustand, $zustand['datenbank'] === 'ok' ? 200 : 503);
    }
}
