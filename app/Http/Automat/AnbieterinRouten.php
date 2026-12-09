<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AnbieterinZugang;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;

/**
 * Bereich fuer Anbieterinnen unter /mein-bereich.
 *
 * Sie pflegt hier ihre Vorstellung und ihren Kontakt und sieht ihre Stuecke.
 * Nachricht, Fotos, Video und Audio bearbeitet sie, solange ein Stueck ein
 * Entwurf ist. Volljaehrigkeit, Pseudonym, Preis und Status bleiben beim
 * Admin. Erreichbar auch vor der Veroeffentlichung der Website.
 */
final class AnbieterinRouten
{
    public const WURZEL = '/mein-bereich';

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::WURZEL;

        $router->get($w . '/anmelden', fn (Request $a): Response => $this->anmeldenSeite());
        $router->post($w . '/anmelden', fn (Request $a): Response => $this->anmelden($a));
        $router->get($w . '/einladung/{token}', fn (Request $a, array $p): Response => $this->einladungSeite((string) $p['token']));
        $router->post($w . '/einladung/{token}', fn (Request $a, array $p): Response => $this->einladungAnnehmen($a, (string) $p['token']));

        $router->post($w . '/abmelden', $this->schreibend(fn (Request $a, array $ich): Response => $this->abmelden()));
        $router->get($w, $this->geschuetzt(function (Request $a, array $ich): Response {
            // Sitzungen von frueher galten nur unter /mein-bereich. Beim Besuch
            // hier werden sie auf die ganze Seite gehoben.
            $token = $_COOKIE[Kontext::ANBIETERIN_COOKIE] ?? null;
            if (is_string($token) && $token !== '') {
                Kontext::anbieterinSitzung($token);
            }

            return $this->uebersicht($ich, (string) $a->eingabe('zeige', ''));
        }));
        $router->post($w . '/passwort', $this->schreibend(fn (Request $a, array $ich): Response => $this->passwort($a, $ich)));
        $router->get($w . '/stuecke/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->stueckSeite($ich, (int) $p['id'])));
        $router->post($w . '/stuecke/{id}', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->stueckSpeichern($a, $ich, (int) $p['id'])));
        $router->post($w . '/stuecke/{id}/audio-loeschen', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->audioLoeschen($ich, (int) $p['id'])));
        $router->get($w . '/stuecke/{id}/audio', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->audioHoeren($a, $ich, (int) $p['id'])));
        $router->get($w . '/medien/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->medium($a, $ich, (int) $p['id'])));
        $router->post($w . '/medien/{id}/loeschen', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->mediumLoeschen($ich, (int) $p['id'])));
    }

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            $ich = $this->k->anbieterin();
            if ($ich === null) {
                return Response::weiterleitung('/konto/anmelden');
            }

            return $ziel($a, $ich, $p);
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $ich, array $p) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                return $this->zurueck(self::WURZEL, 'Das Formular war abgelaufen. Bitte noch einmal absenden.', 'fehler');
            }

            return $ziel($a, $ich, $p);
        });
    }

    private function zurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, self::WURZEL);

        return Response::weiterleitung($pfad, 303);
    }

    /** @param array<string,mixed> $daten */
    private function seite(string $vorlage, array $daten = [], int $status = 200): Response
    {
        return $this->k->seite($vorlage, $daten + [
            'titel' => 'Mein Bereich · MeinSlip',
            'meldung' => Kontext::meldungHolen(self::WURZEL),
            'fehler' => null,
        ], $status);
    }

    // --- Anmeldung und Einladung ----------------------------------------------

    private function anmeldenSeite(?string $fehler = null, int $status = 200): Response
    {
        if ($this->k->anbieterin() !== null) {
            return Response::weiterleitung(self::WURZEL);
        }

        return $this->seite('automat.bereich-anmelden', ['fehler' => $fehler], $status);
    }

    private function anmelden(Request $a): Response
    {
        if (!Formularschutz::gueltig($a)) {
            return $this->anmeldenSeite('Das Formular war abgelaufen. Bitte erneut versuchen.', 400);
        }
        $zugang = new AnbieterinZugang($this->k->db());
        try {
            $id = $zugang->anmelden((string) $a->eingabe('email', ''), (string) ($a->formular['passwort'] ?? ''), Kontext::quelle());
        } catch (AutomatFehler $f) {
            return $this->anmeldenSeite($f->getMessage(), 401);
        }
        $this->sitzungSetzen($zugang->sitzungStarten($id));

        return Response::weiterleitung(self::WURZEL, 303);
    }

    private function sitzungSetzen(string $token): void
    {
        Kontext::anbieterinSitzung($token);
    }

    private function einladungSeite(string $token, ?string $fehler = null, int $status = 200): Response
    {
        $anbieterin = (new AnbieterinZugang($this->k->db()))->einladung($token);

        return $this->seite('automat.bereich-einladung', [
            'anbieterin' => $anbieterin,
            'token' => $token,
            'fehler' => $fehler,
        ], $anbieterin === null ? 410 : $status);
    }

    private function einladungAnnehmen(Request $a, string $token): Response
    {
        if (!Formularschutz::gueltig($a)) {
            return $this->einladungSeite($token, 'Das Formular war abgelaufen. Bitte erneut versuchen.', 400);
        }
        $zugang = new AnbieterinZugang($this->k->db());
        try {
            $id = $zugang->passwortSetzen($token, (string) ($a->formular['passwort'] ?? ''), (string) ($a->formular['passwort2'] ?? ''));
        } catch (AutomatFehler $f) {
            return $this->einladungSeite($token, $f->getMessage(), 422);
        }
        $this->sitzungSetzen($zugang->sitzungStarten($id));

        return $this->zurueck(self::WURZEL, 'Willkommen! Dein Zugang ist eingerichtet.');
    }

    private function abmelden(): Response
    {
        $token = $_COOKIE[Kontext::ANBIETERIN_COOKIE] ?? null;
        (new AnbieterinZugang($this->k->db()))->abmelden(is_string($token) ? $token : null);
        Kontext::anbieterinSitzung('');

        return Response::weiterleitung(self::WURZEL . '/anmelden', 303);
    }

    // --- Profil -------------------------------------------------------------------

    /** @param array<string,mixed> $ich */
    private function uebersicht(array $ich, string $reiter = ''): Response
    {
        return $this->seite('automat.bereich', [
            'ich' => $ich,
            'stuecke' => (new Stuecke($this->k->db()))->vonAnbieterin((int) $ich['id']),
            'ungelesen' => (new \MeinSlip\Domain\Automat\Chat($this->k->db()))->ungelesen(\MeinSlip\Domain\Automat\Chat::ANBIETERIN, (int) $ich['id']),
            'slug' => (new \MeinSlip\Domain\Automat\Shop($this->k->db()))->slugFuer((int) $ich['id']),
            'artikel' => (new \MeinSlip\Domain\Automat\Shop($this->k->db()))->artikelVon((int) $ich['id']),
            'beitraege' => (new \MeinSlip\Domain\Automat\Profil($this->k->db()))->beitraege((int) $ich['id']),
            'zahlen' => (new \MeinSlip\Domain\Automat\Profil($this->k->db()))->zahlen((int) $ich['id']),
            'sterne' => (new \MeinSlip\Domain\Automat\Bewertungen($this->k->db()))->schnitt((int) $ich['id']),
            'wuenscheOffen' => (new \MeinSlip\Domain\Automat\Wuensche($this->k->db()))->offene((int) $ich['id']),
            'reiter' => in_array($reiter, ['artikel', 'stuecke'], true) ? $reiter : 'beitraege',
        ]);
    }

    /** @param array<string,mixed> $ich */
    private function passwort(Request $a, array $ich): Response
    {
        try {
            (new AnbieterinZugang($this->k->db()))->passwortAendern(
                (int) $ich['id'],
                (string) ($a->formular['alt'] ?? ''),
                (string) ($a->formular['neu'] ?? ''),
                (string) ($a->formular['neu2'] ?? '')
            );
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '#passwort', $f->getMessage(), 'fehler');
        }
        Kontext::anbieterinSitzung('');

        return Response::weiterleitung(self::WURZEL . '/anmelden', 303);
    }

    // --- Stuecke --------------------------------------------------------------------

    /**
     * Nur eigene Stuecke. Fremde verhalten sich wie nicht vorhanden.
     *
     * @param array<string,mixed> $ich
     * @return array<string,mixed>|null
     */
    private function eigenes(array $ich, int $id): ?array
    {
        $stueck = (new Stuecke($this->k->db()))->finden($id);

        return $stueck !== null && (int) $stueck['anbieterin_id'] === (int) $ich['id'] ? $stueck : null;
    }

    /** @param array<string,mixed> $ich */
    private function stueckSeite(array $ich, int $id, ?string $fehler = null, int $status = 200): Response
    {
        $stueck = $this->eigenes($ich, $id);
        if ($stueck === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return $this->seite('automat.bereich-stueck', [
            'stueck' => $stueck,
            'medien' => (new Medien($this->k->db()))->zuStueck($id),
            'bearbeitbar' => Stuecke::anbieterinDarfBearbeiten($stueck, (int) $ich['id']),
            'fehler' => $fehler,
        ], $status);
    }

    /** @param array<string,mixed> $ich */
    private function stueckSpeichern(Request $a, array $ich, int $id): Response
    {
        $stueck = $this->eigenes($ich, $id);
        if ($stueck === null) {
            return Response::text('Nicht gefunden', 404);
        }
        if (!Stuecke::anbieterinDarfBearbeiten($stueck, (int) $ich['id'])) {
            return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Dieses Stück liegt schon im Automaten und lässt sich nicht mehr ändern.', 'fehler');
        }
        try {
            (new Stuecke($this->k->db()))->nachrichtSetzen($id, (string) ($a->formular['nachricht_text'] ?? ''));
            Hochladen::alles($this->k->db(), $id);
        } catch (AutomatFehler $f) {
            return $this->stueckSeite($ich, $id, $f->getMessage(), 422);
        }

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Gespeichert.');
    }

    /** @param array<string,mixed> $ich */
    private function audioLoeschen(array $ich, int $id): Response
    {
        $stueck = $this->eigenes($ich, $id);
        if ($stueck === null || !Stuecke::anbieterinDarfBearbeiten($stueck, (int) $ich['id'])) {
            return Response::text('Nicht gefunden', 404);
        }
        (new Stuecke($this->k->db()))->audioSetzen($id, null, null);
        Audio::loeschen($stueck['audio_datei'] ?? null);

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Sprachnachricht entfernt.');
    }

    /** @param array<string,mixed> $ich */
    private function audioHoeren(Request $a, array $ich, int $id): Response
    {
        $stueck = $this->eigenes($ich, $id);
        $pfad = Audio::pfad($stueck['audio_datei'] ?? null);
        if ($stueck === null || $pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $stueck['audio_typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store']);
    }

    /**
     * @param array<string,mixed> $ich
     * @return array{0:array<string,mixed>,1:array<string,mixed>}|null
     */
    private function eigenesMedium(array $ich, int $id): ?array
    {
        $medium = (new Medien($this->k->db()))->finden($id);
        $stueck = $medium === null ? null : $this->eigenes($ich, (int) $medium['stueck_id']);

        return $stueck === null ? null : [$medium, $stueck];
    }

    /** @param array<string,mixed> $ich */
    private function medium(Request $a, array $ich, int $id): Response
    {
        $treffer = $this->eigenesMedium($ich, $id);
        $pfad = $treffer === null ? null : Medien::pfad((string) $treffer[0]['datei']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $treffer[0]['typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store']);
    }

    /** @param array<string,mixed> $ich */
    private function mediumLoeschen(array $ich, int $id): Response
    {
        $treffer = $this->eigenesMedium($ich, $id);
        if ($treffer === null || !Stuecke::anbieterinDarfBearbeiten($treffer[1], (int) $ich['id'])) {
            return Response::text('Nicht gefunden', 404);
        }
        (new Medien($this->k->db()))->loeschen($id);

        return $this->zurueck(self::WURZEL . '/stuecke/' . (int) $treffer[1]['id'], 'Datei entfernt.');
    }
}
