<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Http\Formularschutz;

/**
 * Profil der Anbieterin in ihrem Bereich: Bild, Status, Angaben, Beitraege.
 */
final class AnbieterinProfilRouten
{
    private const W = AnbieterinRouten::WURZEL;

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::W;
        $router->get($w . '/profil', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->formular($ich)));
        $router->post($w . '/verifizierung', $this->schreibend(function (Request $a, array $ich): Response {
            (new \MeinSlip\Domain\Automat\Verifizierung($this->k->db()))->anfragen(\MeinSlip\Domain\Automat\Verifizierung::ANBIETERIN, (int) $ich['id']);

            return $this->zurueck(self::W . '/profil', t('automatprofil.verifizierung_angefragt_meldung'));
        }));
        $router->post($w . '/profil', $this->schreibend(fn (Request $a, array $ich): Response => $this->speichern($a, $ich)));
        $router->post($w . '/profilbild', $this->schreibend(fn (Request $a, array $ich): Response => $this->bildHochladen($a, $ich)));
        $router->post($w . '/profilbild/loeschen', $this->schreibend(fn (Request $a, array $ich): Response => $this->bildLoeschen($ich, $a)));
        $router->post($w . '/status', $this->schreibend(fn (Request $a, array $ich): Response => $this->status($a, $ich)));
        $router->get($w . '/story', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->seite('automat.bereich-story', [
            'ich' => $ich,
            'stories' => (new \MeinSlip\Domain\Automat\Stories($this->k->db()))->von((int) $ich['id']),
        ])));
        $router->post($w . '/story', $this->schreibend(function (Request $a, array $ich): Response {
            try {
                (new \MeinSlip\Domain\Automat\Stories($this->k->db()))->anlegen((int) $ich['id'], self::datei('bild'), (string) ($a->formular['text'] ?? ''));
            } catch (AutomatFehler $f) {
                return $this->zurueck(self::W . '/story', $f->getMessage(), 'fehler');
            }

            $this->k->push('follower', (int) $ich['id'], (string) $ich['pseudonym'], t('automatpush.story'), '/story/' . (string) ($ich['shop_slug'] ?? ''));

            return $this->zurueck(self::W . '/story', t('automatstory.online'));
        }));
        $router->post($w . '/story/{id}/loeschen', $this->schreibend(function (Request $a, array $ich, array $p): Response {
            (new \MeinSlip\Domain\Automat\Stories($this->k->db()))->loeschen((int) $p['id'], (int) $ich['id']);

            return $this->zurueck(self::W . '/story', t('automatstory.geloescht'));
        }));
        $router->get($w . '/bild/story/{id}', $this->geschuetzt(function (Request $a, array $ich, array $p): Response {
            $s = (new \MeinSlip\Domain\Automat\Stories($this->k->db()))->finden((int) $p['id']);

            return $s === null || (int) $s['anbieterin_id'] !== (int) $ich['id'] ? Response::text('Nicht gefunden', 404) : $this->bild((string) $s['bild']);
        }));
        $router->post($w . '/beitraege', $this->schreibend(fn (Request $a, array $ich): Response => $this->beitragAnlegen($a, $ich)));
        $router->post($w . '/beitraege/{id}/loeschen', $this->schreibend(fn (Request $a, array $ich, array $p): Response => $this->beitragLoeschen($ich, (int) $p['id'])));
        $router->get($w . '/bild/profil', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->bild((string) ($ich['profilbild'] ?? ''))));
        $router->get($w . '/bild/beitrag/{id}', $this->geschuetzt(fn (Request $a, array $ich, array $p): Response => $this->beitragBild($ich, (int) $p['id'])));
        $router->get($w . '/follower', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->seite('automat.bereich-follower', ['ich' => $ich, 'follower' => (new \MeinSlip\Domain\Automat\Profil($this->k->db()))->follower((int) $ich['id'])])));
        $router->get($w . '/einstellungen', $this->geschuetzt(fn (Request $a, array $ich): Response => $this->seite('automat.bereich-einstellungen', ['ich' => $ich, 'blockiert' => (new \MeinSlip\Domain\Automat\Blockaden($this->k->db()))->vonAnbieterin((int) $ich['id'])])));
    }

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            $ich = $this->k->anbieterin();

            return $ich === null ? Response::weiterleitung('/konto/anmelden') : $ziel($a, $ich, $p);
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $ich, array $p) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                return $this->zurueck(self::W, t('automatshop.formular_abgelaufen'), 'fehler');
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
    private function seite(string $vorlage, array $daten = []): Response
    {
        return $this->k->seite($vorlage, $daten + [
            'titel' => t('automatbereich.mein_bereich') . ' · MeinSlip',
            'meldung' => Kontext::meldungHolen(self::W),
        ]);
    }

    private function profil(): Profil
    {
        return new Profil($this->k->db());
    }

    private static function datei(string $feld): ?array
    {
        $d = $_FILES[$feld] ?? null;

        return is_array($d) && !is_array($d['error'] ?? null) && (int) ($d['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $d : null;
    }

    // --- Profil -----------------------------------------------------------------

    private function formular(array $ich): Response
    {
        return $this->seite('automat.bereich-profil', ['ich' => $ich]);
    }

    private function speichern(Request $a, array $ich): Response
    {
        $id = (int) $ich['id'];
        try {
            $this->profil()->aendern($id, [
                'vorstellung' => (string) ($a->formular['vorstellung'] ?? ''),
                'land' => (string) $a->eingabe('land', 'DE'),
                'plz' => (string) $a->eingabe('plz', ''),
                'ort' => (string) $a->eingabe('ort', ''),
                'schlagworte' => (string) $a->eingabe('schlagworte', ''),
                'pause' => $a->eingabe('pause') === '1',
            ]);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/profil', $f->getMessage(), 'fehler');
        }
        $this->profil()->statusSetzen($id, (string) $a->eingabe('status', ''));
        $this->k->db()->ausfuehren(
            'UPDATE automat_anbieterinnen SET kontakt_intern = ? WHERE id = ?',
            [mb_substr(trim((string) ($a->formular['kontakt'] ?? '')), 0, 2000), $id]
        );
        $bild = self::datei('profilbild');
        if ($bild !== null) {
            try {
                $this->profil()->bildSetzen($id, $bild);
            } catch (AutomatFehler $f) {
                return $this->zurueck(self::W . '/profil', $f->getMessage(), 'fehler');
            }
        }

        return $this->zurueck(self::W, t('automatprofil.gespeichert'));
    }

    /** Das Bild-Menue gibt es im Bereich und im Profil-Formular: zurueck dorthin, woher es kam. */
    private static function bildZiel(Request $a): string
    {
        return $a->eingabe('zurueck') === 'profil' ? self::W . '/profil' : self::W;
    }

    private function bildHochladen(Request $a, array $ich): Response
    {
        $bild = self::datei('profilbild');
        if ($bild === null) {
            return $this->zurueck(self::bildZiel($a), t('automatprofil.bild_fehlt'), 'fehler');
        }
        try {
            $this->profil()->bildSetzen((int) $ich['id'], $bild);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::bildZiel($a), $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::bildZiel($a), t('automatprofil.bild_gespeichert'));
    }

    private function bildLoeschen(array $ich, Request $a): Response
    {
        $this->profil()->bildEntfernen((int) $ich['id']);

        return $this->zurueck(self::bildZiel($a), t('automatprofil.bild_entfernt'));
    }

    private function status(Request $a, array $ich): Response
    {
        $this->profil()->statusSetzen((int) $ich['id'], (string) $a->eingabe('status', ''));

        return $this->zurueck(self::W, t('automatprofil.status_gespeichert'));
    }

    // --- Beitraege --------------------------------------------------------------

    private function beitragAnlegen(Request $a, array $ich): Response
    {
        // Aus der Timeline gepostet: dorthin zurueck, die Meldung liegt dann auf dem Wurzelpfad.
        $ausTimeline = ($a->formular['zurueck'] ?? '') === '/timeline';
        $fertig = function (string $text, string $art = 'ok') use ($ausTimeline): Response {
            if (!$ausTimeline) {
                return $this->zurueck(self::W, $text, $art);
            }
            Kontext::meldung($text, $art, '/');

            return Response::weiterleitung('/timeline', 303);
        };
        try {
            $this->profil()->beitragAnlegen((int) $ich['id'], (string) ($a->formular['text'] ?? ''), self::datei('bild'), null, ($a->formular['nur_follower'] ?? '') === '1');
        } catch (AutomatFehler $f) {
            return $fertig($f->getMessage(), 'fehler');
        }

        $this->k->push('follower', (int) $ich['id'], (string) $ich['pseudonym'], t('automatpush.beitrag'), '/timeline?nur=folge');

        return $fertig(t('automatprofil.beitrag_online'));
    }

    private function beitragLoeschen(array $ich, int $id): Response
    {
        $this->profil()->beitragLoeschen($id, (int) $ich['id']);

        return $this->zurueck(self::W, t('automatprofil.beitrag_geloescht'));
    }

    private function beitragBild(array $ich, int $id): Response
    {
        $b = $this->profil()->beitrag($id);

        return $b === null || (int) $b['anbieterin_id'] !== (int) $ich['id'] ? Response::text('Nicht gefunden', 404) : $this->bild((string) $b['bild']);
    }

    private function bild(string $name): Response
    {
        $pfad = Medien::pfad($name);

        return $pfad === null
            ? Response::text('Nicht gefunden', 404)
            : Response::datei($pfad, 'image/jpeg', ['Cache-Control' => 'private, no-store']);
    }
}
