<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Betreiber;
use MeinSlip\Domain\Automat\Standorte;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;

/**
 * Bereich fuer alle, die einen Automaten befuellen. Mitarbeiter sind normale
 * Konten, denen der Admin Automaten zugewiesen hat; der Admin selbst darf
 * hier alles. Gearbeitet wird mit dem Handy und zwei QR-Codes: dem am
 * Automaten ("ab jetzt lege ich hier ein") und dem am Stueck.
 *
 * Ein Mitarbeiter sieht und bewegt nur Stuecke seiner Automaten.
 */
final class MitarbeiterRouten
{
    public const W = '/mitarbeiter';
    private const AUTOMAT_COOKIE = 'ms_befuellen';
    private const AUTOMAT_MINUTEN = 30;

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::W;
        $router->get($w, $this->geschuetzt(fn (Request $a, array $meine): Response => $this->uebersicht($meine)));
        $router->get($w . '/automat/{id}', $this->geschuetzt(fn (Request $a, array $meine, array $p): Response => $this->automat($meine, (int) $p['id'])));
        $router->get($w . '/scan/{id}', $this->geschuetzt(fn (Request $a, array $meine, array $p): Response => $this->scan($meine, (int) $p['id'])));
        $router->post($w . '/scan/{id}/eingang', $this->schreibend(fn (Request $a, array $meine, array $p): Response => $this->eingang($meine, (int) $p['id'])));
        $router->post($w . '/scan/{id}/einlegen', $this->schreibend(fn (Request $a, array $meine, array $p): Response => $this->einlegen($a, $meine, (int) $p['id'])));
    }

    /**
     * Die Automaten, die die angemeldete Person befuellen darf. Null heisst:
     * weder Admin noch Mitarbeiter.
     *
     * @return list<int>|null
     */
    public static function automatenVon(Kontext $k): ?array
    {
        if ($k->admin() !== null) {
            return array_map(static fn (array $o): int => (int) $o['id'], (new Standorte($k->db()))->alle());
        }
        $konto = $k->kaeufer();
        $meine = $konto === null ? [] : (new Betreiber($k->db()))->standorteVon((int) $konto['id']);

        return $meine === [] ? null : $meine;
    }

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            $meine = self::automatenVon($this->k);
            if ($meine !== null) {
                return $ziel($a, $meine, $p);
            }
            if ($this->k->kaeufer() === null) {
                return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode($a->pfad));
            }

            return $this->seite('automat.mitarbeiter-kein-zugang', [], 403);
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $meine, array $p) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                return $this->zurueck(self::W, t('automatshop.formular_abgelaufen'), 'fehler');
            }

            return $ziel($a, $meine, $p);
        });
    }

    /** @param array<string,mixed> $daten */
    private function seite(string $vorlage, array $daten = [], int $status = 200): Response
    {
        return $this->k->seite($vorlage, $daten + [
            'titel' => t('automatmitarbeiter.titel') . ' · MeinSlip',
            'meldung' => Kontext::meldungHolen(self::W),
        ], $status);
    }

    private function zurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, self::W);

        return Response::weiterleitung($pfad, 303);
    }

    /** Der Automat, dessen QR-Code zuletzt gescannt wurde. @param list<int> $meine */
    private function aktiverAutomat(array $meine): ?array
    {
        $id = (int) ($_COOKIE[self::AUTOMAT_COOKIE] ?? 0);

        return $id > 0 && in_array($id, $meine, true) ? (new Standorte($this->k->db()))->finden($id) : null;
    }

    /** @param list<int> $meine @return list<array<string,mixed>> */
    private function meineAutomaten(array $meine): array
    {
        return array_values(array_filter(
            (new Standorte($this->k->db()))->alle(),
            static fn (array $o): bool => in_array((int) $o['id'], $meine, true)
        ));
    }

    /** @param list<int> $meine */
    private function uebersicht(array $meine): Response
    {
        return $this->seite('automat.mitarbeiter', [
            'automaten' => $this->meineAutomaten($meine),
            'stuecke' => (new Stuecke($this->k->db()))->fuerStandorte($meine),
            'aktiv' => $this->aktiverAutomat($meine),
        ]);
    }

    /**
     * QR-Code am Automaten: Ab jetzt landet jedes gescannte Stueck hier.
     *
     * @param list<int> $meine
     */
    private function automat(array $meine, int $id): Response
    {
        $ort = in_array($id, $meine, true) ? (new Standorte($this->k->db()))->finden($id) : null;
        if ($ort === null) {
            return $this->seite('automat.mitarbeiter-kein-zugang', [], 403);
        }
        Kontext::cookie(self::AUTOMAT_COOKIE, (string) $id, self::AUTOMAT_MINUTEN * 60, self::W, 'Lax');

        return $this->seite('automat.mitarbeiter-automat', [
            'ort' => $ort,
            'url' => $this->k->basisUrl() . self::W . '/automat/' . $id,
            'stuecke' => (new Stuecke($this->k->db()))->fuerStandorte([$id]),
            'minuten' => self::AUTOMAT_MINUTEN,
        ]);
    }

    /** @param list<int> $meine @return array<string,mixed>|null */
    private function meinStueck(array $meine, int $id): ?array
    {
        $stueck = (new Stuecke($this->k->db()))->finden($id);

        return $stueck !== null && in_array((int) ($stueck['standort_id'] ?? 0), $meine, true) ? $stueck : null;
    }

    /** Ziel, wenn ein Mitarbeiter den QR-Code eines Stuecks scannt. @param list<int> $meine */
    private function scan(array $meine, int $id): Response
    {
        $stueck = $this->meinStueck($meine, $id);
        if ($stueck === null) {
            return $this->seite('automat.mitarbeiter-kein-zugang', [], 403);
        }

        return $this->seite('automat.mitarbeiter-scan', [
            'stueck' => $stueck,
            'aktiv' => $this->aktiverAutomat($meine),
            'automaten' => $this->meineAutomaten($meine),
            'verlauf' => (new Stuecke($this->k->db()))->ereignisse($id),
        ]);
    }

    /** @param list<int> $meine */
    private function eingang(array $meine, int $id): Response
    {
        if ($this->meinStueck($meine, $id) === null) {
            return $this->seite('automat.mitarbeiter-kein-zugang', [], 403);
        }
        try {
            (new Stuecke($this->k->db()))->eingangBestaetigen($id);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/scan/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::W . '/scan/' . $id, t('automatmitarbeiter.eingang_ok'));
    }

    /** @param list<int> $meine */
    private function einlegen(Request $a, array $meine, int $id): Response
    {
        $ziel = (int) $a->eingabe('standort_id', '0');
        if ($this->meinStueck($meine, $id) === null || !in_array($ziel, $meine, true)) {
            return $this->seite('automat.mitarbeiter-kein-zugang', [], 403);
        }
        try {
            (new Stuecke($this->k->db()))->einlegen($id, $ziel);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::W . '/scan/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::W . '/scan/' . $id, t('automatmitarbeiter.einlegen_ok'));
    }
}
