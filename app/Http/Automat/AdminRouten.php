<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Env;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AdminZugang;
use MeinSlip\Domain\Automat\AnbieterinZugang;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Betreiber;
use MeinSlip\Domain\Automat\Einstellungen;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Kennzahlen;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Standorte;
use MeinSlip\Domain\Automat\Statistik;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Testdaten;
use MeinSlip\Http\Formularschutz;

/**
 * Adminbereich unter /admin. Jede Route ausser Anmeldung und Ersteinrichtung
 * laeuft durch geschuetzt(); ohne gueltige Sitzung geht es zur Anmeldung.
 * Jede schreibende Route prueft zusaetzlich das Formular-Token.
 */
final class AdminRouten
{
    public const WURZEL = '/admin';

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::WURZEL;

        $router->get($w . '/anmelden', fn (Request $a): Response => $this->anmeldenSeite());
        $router->post($w . '/anmelden', fn (Request $a): Response => $this->anmelden($a));
        $router->get($w . '/erstes-konto', fn (Request $a): Response => $this->erstesKonto($a));
        $router->post($w . '/erstes-konto', fn (Request $a): Response => $this->erstesKonto($a));

        $router->post($w . '/abmelden', $this->schreibend(fn (Request $a): Response => $this->abmelden()));
        $router->get($w, $this->geschuetzt(fn (Request $a): Response => $this->uebersicht($a)));
        $router->get($w . '/einstellungen', $this->geschuetzt(fn (Request $a): Response => $this->einstellungenSeite()));
        $router->post($w . '/einstellungen', $this->schreibend(fn (Request $a): Response => $this->einstellungenSpeichern($a)));
        $router->post($w . '/veroeffentlichen', $this->schreibend(fn (Request $a): Response => $this->veroeffentlichen($a)));

        $router->get($w . '/verifizierung', $this->geschuetzt(fn (Request $a): Response => $this->k->adminSeite(
            'admin.verifizierung',
            (new \MeinSlip\Domain\Automat\Verifizierung($this->k->db()))->uebersicht()
        )));
        $router->post($w . '/verifizierung/{seite}/{id}', $this->schreibend(function (Request $a, array $p): Response {
            try {
                (new \MeinSlip\Domain\Automat\Verifizierung($this->k->db()))->setzen((string) $p['seite'], (int) $p['id'], $a->eingabe('aktion') === 'ja');
            } catch (AutomatFehler $f) {
                return $this->zurueck(self::WURZEL . '/verifizierung', $f->getMessage(), 'fehler');
            }

            return $this->zurueck(self::WURZEL . '/verifizierung', 'Gespeichert.');
        }));
        $router->get($w . '/meldungen', $this->geschuetzt(fn (Request $a): Response => $this->k->adminSeite(
            'admin.meldungen',
            (new \MeinSlip\Domain\Automat\Meldestelle($this->k->db()))->uebersicht()
        )));
        $router->post($w . '/meldungen/{id}', $this->schreibend(function (Request $a, array $p): Response {
            try {
                (new \MeinSlip\Domain\Automat\Meldestelle($this->k->db()))->erledigen((int) $p['id'], $a->eingabe('aktion') === 'entfernen');
            } catch (AutomatFehler $f) {
                return $this->zurueck(self::WURZEL . '/meldungen', $f->getMessage(), 'fehler');
            }

            return $this->zurueck(self::WURZEL . '/meldungen', 'Erledigt.');
        }));
        $router->get($w . '/anbieterinnen', $this->geschuetzt(fn (Request $a): Response => $this->anbieterinnen()));
        $router->get($w . '/anbieterinnen/neu', $this->geschuetzt(fn (Request $a): Response => $this->anbieterinForm(null)));
        $router->post($w . '/anbieterinnen/neu', $this->schreibend(fn (Request $a): Response => $this->anbieterinSpeichern($a, null)));
        $router->get($w . '/anbieterinnen/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->anbieterinForm((int) $p['id'])));
        $router->post($w . '/anbieterinnen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->anbieterinSpeichern($a, (int) $p['id'])));

        $router->post($w . '/anbieterinnen/{id}/zugang', $this->schreibend(fn (Request $a, array $p): Response => $this->zugangEinladen($a, (int) $p['id'])));
        $router->post($w . '/anbieterinnen/{id}/zugang-sperren', $this->schreibend(fn (Request $a, array $p): Response => $this->zugangSperren((int) $p['id'])));

        $router->get($w . '/standorte', $this->geschuetzt(fn (Request $a): Response => $this->standorte()));
        $router->get($w . '/standorte/neu', $this->geschuetzt(fn (Request $a): Response => $this->standortForm(null)));
        $router->post($w . '/standorte/neu', $this->schreibend(fn (Request $a): Response => $this->standortSpeichern($a, null)));
        $router->get($w . '/standorte/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->standortForm((int) $p['id'])));
        $router->post($w . '/standorte/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->standortSpeichern($a, (int) $p['id'])));
        $router->post($w . '/standorte/{id}/loeschen', $this->schreibend(fn (Request $a, array $p): Response => $this->standortLoeschen((int) $p['id'])));

        $router->get($w . '/stuecke', $this->geschuetzt(fn (Request $a): Response => $this->stuecke($a)));
        $router->get($w . '/stuecke/neu', $this->geschuetzt(fn (Request $a): Response => $this->stueckForm(null)));
        $router->post($w . '/stuecke/neu', $this->schreibend(fn (Request $a): Response => $this->stueckSpeichern($a, null)));
        $router->get($w . '/stuecke/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->stueckForm((int) $p['id'])));
        $router->post($w . '/stuecke/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->stueckSpeichern($a, (int) $p['id'])));
        $router->post($w . '/stuecke/{id}/status', $this->schreibend(fn (Request $a, array $p): Response => $this->stueckStatus($a, (int) $p['id'])));
        $router->post($w . '/stuecke/{id}/code', $this->schreibend(fn (Request $a, array $p): Response => $this->codeErneuern((int) $p['id'])));
        $router->post($w . '/stuecke/{id}/audio-loeschen', $this->schreibend(fn (Request $a, array $p): Response => $this->audioLoeschen((int) $p['id'])));
        $router->post($w . '/medien/{id}/loeschen', $this->schreibend(fn (Request $a, array $p): Response => $this->mediumLoeschen((int) $p['id'])));
        $router->get($w . '/medien/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->mediumZeigen($a, (int) $p['id'])));
        $router->get($w . '/stuecke/{id}/audio', $this->geschuetzt(fn (Request $a, array $p): Response => $this->audioHoeren($a, (int) $p['id'])));
        $router->post($w . '/standorte/{id}/betreiber', $this->schreibend(fn (Request $a, array $p): Response => $this->betreiberZuweisen($a, (int) $p['id'])));
        $router->post($w . '/standorte/{id}/betreiber/{konto}/entfernen', $this->schreibend(fn (Request $a, array $p): Response => $this->betreiberEntfernen((int) $p['id'], (int) $p['konto'])));
        $router->get($w . '/etiketten', $this->geschuetzt(fn (Request $a): Response => $this->etiketten($a)));

        $router->get($w . '/artikel', $this->geschuetzt(fn (Request $a): Response => $this->k->adminSeite('admin.artikel', [
            'titel' => t('automatshop.shop_artikel'),
            'liste' => (new Shop($this->k->db()))->alle(),
            'chat' => (new Chat($this->k->db()))->zahlen(),
        ])));
        $router->post($w . '/artikel/{id}/status', $this->schreibend(fn (Request $a, array $p): Response => $this->artikelStatus($a, (int) $p['id'])));
        $router->get($w . '/artikel-bild/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->artikelBild((int) $p['id'])));

        $router->get($w . '/anfragen', $this->geschuetzt(fn (Request $a): Response => $this->anfragen()));
        $router->post($w . '/anfragen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->anfrageErledigt($a, (int) $p['id'])));
        $router->get($w . '/bewerbungen', $this->geschuetzt(fn (Request $a): Response => $this->bewerbungen()));
        $router->post($w . '/bewerbungen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->bewerbungErledigt($a, (int) $p['id'])));

        $router->get($w . '/statistik', $this->geschuetzt(fn (Request $a): Response => $this->statistik($a)));
        $router->get($w . '/statistik/protokoll', $this->geschuetzt(fn (Request $a): Response => $this->statistikProtokoll($a)));
        $router->get($w . '/statistik/export', $this->geschuetzt(fn (Request $a): Response => $this->statistikExport($a)));
        $router->get($w . '/statistik/sitzung/{kennung}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->statistikSitzung((string) $p['kennung'])));

        $router->post($w . '/testdaten', $this->schreibend(fn (Request $a): Response => $this->testdaten($a)));
        $router->get($w . '/passwort', $this->geschuetzt(fn (Request $a): Response => $this->k->adminSeite('admin.passwort')));
        $router->post($w . '/passwort', $this->schreibend(fn (Request $a): Response => $this->passwort($a)));
    }

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            if ($this->k->admin() === null) {
                return Response::weiterleitung(self::WURZEL . '/anmelden');
            }

            return $ziel($a, $p);
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $p = []) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                Kontext::meldung('Das Formular war abgelaufen. Bitte noch einmal absenden.', 'fehler');

                return Response::weiterleitung(self::WURZEL, 303);
            }

            return $ziel($a, $p);
        });
    }

    private function zurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art);

        return Response::weiterleitung($pfad, 303);
    }

    // --- Anmeldung ----------------------------------------------------------

    private function anmeldenSeite(?string $fehler = null, int $status = 200): Response
    {
        if ($this->k->admin() !== null) {
            return Response::weiterleitung(self::WURZEL);
        }
        $ohneKonto = (new AdminZugang($this->k->db()))->anzahl() === 0;

        return $this->k->adminSeite('admin.anmelden', ['fehler' => $fehler, 'ohneKonto' => $ohneKonto], $status);
    }

    private function anmelden(Request $a): Response
    {
        if (!Formularschutz::gueltig($a)) {
            return $this->anmeldenSeite('Das Formular war abgelaufen. Bitte erneut versuchen.', 400);
        }
        try {
            $token = (new AdminZugang($this->k->db()))->anmelden(
                (string) $a->eingabe('email', ''),
                (string) ($a->formular['passwort'] ?? ''),
                Kontext::quelle()
            );
        } catch (AutomatFehler $f) {
            return $this->anmeldenSeite($f->getMessage(), 401);
        }
        Kontext::cookie(Kontext::ADMIN_COOKIE, $token, AdminZugang::SITZUNG_STUNDEN * 3600, '/', 'Strict');

        return Response::weiterleitung(self::WURZEL, 303);
    }

    /**
     * Erstes Admin-Konto ueber den Browser. Nur solange es noch keines gibt
     * und nur mit dem EINRICHTUNG_TOKEN aus der .env.
     */
    private function erstesKonto(Request $a): Response
    {
        $zugang = new AdminZugang($this->k->db());
        $erwartet = Env::get('EINRICHTUNG_TOKEN', '') ?? '';
        $token = (string) $a->eingabe('token', '');

        if ($zugang->anzahl() > 0 || strlen($erwartet) < 16 || !hash_equals($erwartet, $token)) {
            return Response::text("Nicht verfügbar.\n\nEs gibt bereits einen Zugang oder EINRICHTUNG_TOKEN fehlt bzw. stimmt nicht.\nAlternativ per SSH:  php bin/admin anlegen deine@adresse.de\n", 403);
        }

        $fehler = null;
        if ($a->methode === 'POST') {
            if (!Formularschutz::gueltig($a)) {
                $fehler = 'Das Formular war abgelaufen.';
            } else {
                try {
                    $zugang->anlegen((string) $a->eingabe('email', ''), (string) ($a->formular['passwort'] ?? ''));

                    return Response::weiterleitung(self::WURZEL . '/anmelden', 303);
                } catch (AutomatFehler $f) {
                    $fehler = $f->getMessage();
                }
            }
        }

        return $this->k->adminSeite('admin.erstes-konto', ['fehler' => $fehler, 'token' => $token]);
    }

    private function abmelden(): Response
    {
        $token = $_COOKIE[Kontext::ADMIN_COOKIE] ?? null;
        (new AdminZugang($this->k->db()))->abmelden(is_string($token) ? $token : null);
        Kontext::cookie(Kontext::ADMIN_COOKIE, '', -1, '/', 'Strict');

        return Response::weiterleitung(self::WURZEL . '/anmelden', 303);
    }

    private function passwort(Request $a): Response
    {
        $neu = (string) ($a->formular['neu'] ?? '');
        if ($neu !== (string) ($a->formular['neu2'] ?? '')) {
            return $this->zurueck(self::WURZEL . '/passwort', 'Die beiden neuen Passwörter stimmen nicht überein.', 'fehler');
        }
        try {
            (new AdminZugang($this->k->db()))->passwortAendern((int) $this->k->admin()['id'], (string) ($a->formular['alt'] ?? ''), $neu);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '/passwort', $f->getMessage(), 'fehler');
        }
        Kontext::cookie(Kontext::ADMIN_COOKIE, '', -1, '/', 'Strict');

        return Response::weiterleitung(self::WURZEL . '/anmelden', 303);
    }

    // --- Uebersicht und Einstellungen ----------------------------------------

    private function uebersicht(Request $a): Response
    {
        $mitTest = $a->eingabe('test') === '1';
        $db = $this->k->db();
        $anfragen = new Anfragen($db);
        $token = $this->k->vorschauToken();
        $testdaten = (int) $db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE ist_test = 1')
            + (int) $db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE ist_test = 1');

        return $this->k->adminSeite('admin.uebersicht', [
            'zahlen' => (new Stuecke($db))->zahlen(),
            'k' => (new Kennzahlen($db))->uebersicht($mitTest),
            'markt' => (new Kennzahlen($db))->marktplatz($mitTest),
            'offenVerifizierung' => (new \MeinSlip\Domain\Automat\Verifizierung($db))->offene(),
            'offenMeldungen' => (new \MeinSlip\Domain\Automat\Meldestelle($db))->offene(),
            'mitTest' => $mitTest,
            'anfragenOffen' => $anfragen->offen(),
            'bewerbungenOffen' => $anfragen->bewerbungenOffen(),
            'einstellungen' => $this->k->einstellungen()->alle(),
            'vorschauLink' => $token === null ? null : $this->k->basisUrl() . '/vorschau/' . $token,
            'testdaten' => $testdaten,
            'konten' => (new Kaeuferkonten($db))->anzahl(),
            'umgebung' => Env::get('APP_UMGEBUNG', 'produktion'),
        ]);
    }

    // --- Statistik -------------------------------------------------------------

    private function statistikTage(Request $a): int
    {
        $tage = (int) ($a->eingabe('tage') ?? '30');

        return in_array($tage, [1, 7, 30, 90], true) ? $tage : 30;
    }

    private function statistik(Request $a): Response
    {
        $tage = $this->statistikTage($a);
        $statistik = new Statistik($this->k->db());

        return $this->k->adminSeite('admin.statistik', [
            'tage' => $tage,
            's' => $statistik->uebersicht($tage),
            'live' => $statistik->live(),
        ]);
    }

    private function statistikProtokoll(Request $a): Response
    {
        $tage = $this->statistikTage($a);
        $besucher = (string) ($a->eingabe('besucher') ?? '');
        $besucher = Statistik::kennungGueltig($besucher) ? $besucher : null;

        return $this->k->adminSeite('admin.statistik-protokoll', [
            'tage' => $tage,
            'besucher' => $besucher,
            'sitzungen' => (new Statistik($this->k->db()))->sitzungen($tage, 300, $besucher),
        ]);
    }

    private function statistikSitzung(string $kennung): Response
    {
        $daten = (new Statistik($this->k->db()))->sitzung($kennung);
        if ($daten === null) {
            return $this->zurueck('/statistik/protokoll', t('automatadmin.stat_sitzung_fehlt'), 'fehler');
        }

        return $this->k->adminSeite('admin.statistik-sitzung', $daten);
    }

    /** Sitzungen des Zeitraums als CSV. Ohne Konto-Zuordnung: Die bleibt im Adminbereich. */
    private function statistikExport(Request $a): Response
    {
        $tage = $this->statistikTage($a);
        $spalten = ['begonnen_am', 'zuletzt_am', 'besucher', 'kennung', 'einstieg', 'ausstieg', 'herkunft', 'utm_quelle', 'utm_medium', 'utm_kampagne', 'geraet', 'sprache', 'seitenaufrufe', 'klicks', 'aktiv_ms'];
        $aus = fopen('php://temp', 'w+');
        fputcsv($aus, $spalten, ';', '"', '');
        foreach ((new Statistik($this->k->db()))->sitzungen($tage, 20000) as $s) {
            $zeile = [];
            foreach ($spalten as $spalte) {
                $wert = (string) ($s[$spalte] ?? '');
                // Tabellenprogramme fuehren Zellen aus, die mit = + - @ beginnen.
                $zeile[] = preg_match('/^[=+\-@\t\r]/', $wert) ? "'" . $wert : $wert;
            }
            fputcsv($aus, $zeile, ';', '"', '');
        }
        rewind($aus);

        return Response::herunterladen("\xEF\xBB\xBF" . stream_get_contents($aus), 'text/csv; charset=utf-8', 'meinslip-statistik-' . $tage . '-tage.csv');
    }

    private function einstellungenSeite(): Response
    {
        return $this->k->adminSeite('admin.einstellungen', ['e' => $this->k->einstellungen()->alle()]);
    }

    private function einstellungenSpeichern(Request $a): Response
    {
        $preis = Einstellungen::euroZuCent((string) $a->eingabe('preis', ''));
        if ($preis === null) {
            return $this->zurueck(self::WURZEL . '/einstellungen', 'Bitte einen gültigen Preis angeben, z. B. 40 oder 39,90.', 'fehler');
        }

        $this->k->einstellungen()->speichern([
            'preis_cent' => (string) $preis,
            'kontakt_email' => mb_substr((string) $a->eingabe('kontakt_email', ''), 0, 190),
            'anbieterin_verguetung' => mb_substr((string) ($a->formular['anbieterin_verguetung'] ?? ''), 0, 2000),
            'impressum' => mb_substr((string) ($a->formular['impressum'] ?? ''), 0, 10000),
            'datenschutz' => mb_substr((string) ($a->formular['datenschutz'] ?? ''), 0, 30000),
        ]);

        return $this->zurueck(self::WURZEL . '/einstellungen', 'Einstellungen gespeichert.');
    }

    private function veroeffentlichen(Request $a): Response
    {
        $an = $a->eingabe('veroeffentlicht') === '1';
        $e = $this->k->einstellungen();

        if ($an && (trim($e->wert('impressum')) === '' || trim($e->wert('datenschutz')) === '')) {
            return $this->zurueck(self::WURZEL, 'Vor der Veröffentlichung bitte Impressum und Datenschutzerklärung eintragen.', 'fehler');
        }
        $e->speichern(['veroeffentlicht' => $an ? '1' : '0']);

        return $this->zurueck(self::WURZEL, $an ? 'Die Website ist jetzt öffentlich.' : 'Die Website zeigt wieder „Bald verfügbar“.');
    }

    // --- Anbieterinnen ---------------------------------------------------------

    private function anbieterinnen(): Response
    {
        return $this->k->adminSeite('admin.anbieterinnen', ['liste' => (new Anbieterinnen($this->k->db()))->alle()]);
    }

    private function anbieterinForm(?int $id, ?array $eingabe = null, ?string $fehler = null, ?string $einladung = null): Response
    {
        $anbieterin = $id === null ? null : (new Anbieterinnen($this->k->db()))->finden($id);
        if ($id !== null && $anbieterin === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return $this->k->adminSeite('admin.anbieterin', [
            'anbieterin' => $anbieterin,
            'einladung' => $einladung,
            'w' => $eingabe ?? $anbieterin ?? ['aktiv' => 1, 'alter_status' => Anbieterinnen::ALTER_OFFEN],
            'fehler' => $fehler,
            'stuecke' => $id === null ? [] : $this->k->db()->alle(
                'SELECT id, artikelnummer, status, eingeloest_am FROM automat_stuecke WHERE anbieterin_id = ? ORDER BY id DESC',
                [$id]
            ),
        ], $fehler === null ? 200 : 422);
    }

    private function anbieterinSpeichern(Request $a, ?int $id): Response
    {
        $daten = [
            'pseudonym' => (string) $a->eingabe('pseudonym', ''),
            'vorstellung' => (string) ($a->formular['vorstellung'] ?? ''),
            'alter_status' => (string) $a->eingabe('alter_status', Anbieterinnen::ALTER_OFFEN),
            'alter_notiz' => (string) ($a->formular['alter_notiz'] ?? ''),
            'kontakt_intern' => (string) ($a->formular['kontakt_intern'] ?? ''),
            'aktiv' => $a->eingabe('aktiv') === '1',
        ];
        $verwaltung = new Anbieterinnen($this->k->db());
        try {
            if ($id === null) {
                $id = $verwaltung->anlegen($daten);
            } else {
                $verwaltung->aendern($id, $daten);
            }
        } catch (AutomatFehler $f) {
            return $this->anbieterinForm($id, $daten, $f->getMessage());
        }

        return $this->zurueck(self::WURZEL . '/anbieterinnen/' . $id, 'Gespeichert.');
    }

    /**
     * Erzeugt einen Einladungslink. Er wird nur dieses eine Mal angezeigt
     * und per Messenger oder E-Mail an die Anbieterin geschickt.
     */
    private function zugangEinladen(Request $a, int $id): Response
    {
        try {
            $token = (new AnbieterinZugang($this->k->db()))->einladen($id, (string) $a->eingabe('email', ''));
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '/anbieterinnen/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->anbieterinForm($id, null, null, $this->k->basisUrl() . AnbieterinRouten::WURZEL . '/einladung/' . $token);
    }

    private function zugangSperren(int $id): Response
    {
        (new AnbieterinZugang($this->k->db()))->sperren($id);

        return $this->zurueck(self::WURZEL . '/anbieterinnen/' . $id, 'Zugang gesperrt. Ein neuer Einladungslink gibt ihn wieder frei.');
    }

    // --- Standorte -----------------------------------------------------------------

    private function standorte(): Response
    {
        return $this->k->adminSeite('admin.standorte', ['liste' => (new Standorte($this->k->db()))->alle()]);
    }

    private function standortForm(?int $id, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $standort = $id === null ? null : (new Standorte($this->k->db()))->finden($id);
        if ($id !== null && $standort === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return $this->k->adminSeite('admin.standort', [
            'standort' => $standort,
            'w' => $eingabe ?? $standort ?? ['aktiv' => 1, 'reihenfolge' => 0],
            'fehler' => $fehler,
            'stuecke' => $id === null ? [] : (new Stuecke($this->k->db()))->alle(Stuecke::IM_AUTOMAT, $id),
            'betreiber' => $id === null ? [] : (new Betreiber($this->k->db()))->vonStandort($id),
        ], $fehler === null ? 200 : 422);
    }

    private function standortSpeichern(Request $a, ?int $id): Response
    {
        $daten = [
            'name' => (string) $a->eingabe('name', ''),
            'adresse' => (string) ($a->formular['adresse'] ?? ''),
            'hinweis' => (string) ($a->formular['hinweis'] ?? ''),
            'karten_link' => (string) $a->eingabe('karten_link', ''),
            'oeffnungszeiten' => (string) ($a->formular['oeffnungszeiten'] ?? ''),
            'reihenfolge' => (int) $a->eingabe('reihenfolge', '0'),
            'aktiv' => $a->eingabe('aktiv') === '1',
        ];
        $standorte = new Standorte($this->k->db());
        try {
            if ($id === null) {
                $id = $standorte->anlegen($daten);
            } else {
                $standorte->aendern($id, $daten);
            }
        } catch (AutomatFehler $f) {
            return $this->standortForm($id, $daten, $f->getMessage());
        }

        return $this->zurueck(self::WURZEL . '/standorte', 'Standort gespeichert.');
    }

    private function standortLoeschen(int $id): Response
    {
        try {
            (new Standorte($this->k->db()))->loeschen($id);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '/standorte/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::WURZEL . '/standorte', 'Standort gelöscht.');
    }

    // --- Stuecke -----------------------------------------------------------------

    private function stuecke(Request $a): Response
    {
        $status = $a->eingabe('status');
        $standort = (int) $a->eingabe('standort', '0');

        return $this->k->adminSeite('admin.stuecke', [
            'liste' => (new Stuecke($this->k->db()))->alle($status ?: null, $standort > 0 ? $standort : null),
            'filter' => $status,
            'standortFilter' => $standort,
            'standorte' => (new Standorte($this->k->db()))->alle(),
        ]);
    }

    private function stueckForm(?int $id, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $db = $this->k->db();
        $stueck = $id === null ? null : (new Stuecke($db))->finden($id);
        if ($id !== null && $stueck === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return $this->k->adminSeite('admin.stueck', [
            'stueck' => $stueck,
            'w' => $eingabe ?? $stueck ?? [
                'artikelnummer' => (new Stuecke($db))->naechsteArtikelnummer(),
                'standort_id' => count($so = (new Standorte($db))->alle()) === 1 ? (int) $so[0]['id'] : 0,
                'preis_cent' => $this->k->einstellungen()->preisCent(),
            ],
            'anbieterinnen' => (new Anbieterinnen($db))->alle(),
            'standorte' => (new Standorte($db))->alle(),
            'fehler' => $fehler,
            'ereignisse' => $id === null ? [] : (new Stuecke($db))->ereignisse($id),
            'anfragen' => $id === null ? [] : (new Anfragen($db))->alle($id),
            'medien' => $id === null ? [] : (new Medien($db))->zuStueck($id),
            'kaeufer' => $stueck === null || empty($stueck['kaeufer_id']) ? null
                : $db->wert('SELECT email FROM automat_kaeufer WHERE id = ?', [(int) $stueck['kaeufer_id']]),
            'url' => $stueck === null ? null : $this->k->basisUrl() . '/s/' . $stueck['code'],
        ], $fehler === null ? 200 : 422);
    }

    private function stueckSpeichern(Request $a, ?int $id): Response
    {
        $daten = [
            'anbieterin_id' => (int) $a->eingabe('anbieterin_id', '0'),
            'standort_id' => (int) $a->eingabe('standort_id', '0'),
            'artikelnummer' => (string) $a->eingabe('artikelnummer', ''),
            'preis_cent' => Einstellungen::euroZuCent((string) $a->eingabe('preis', '')),
            'nachricht_text' => (string) ($a->formular['nachricht_text'] ?? ''),
            'fach' => (string) $a->eingabe('fach', ''),
            'notiz_intern' => (string) ($a->formular['notiz_intern'] ?? ''),
        ];
        $stuecke = new Stuecke($this->k->db());

        try {
            if ($id === null) {
                $id = $stuecke->anlegen($daten);
            } else {
                $stuecke->aendern($id, $daten);
            }
            Hochladen::alles($this->k->db(), $id);
        } catch (AutomatFehler $f) {
            $daten['preis'] = $a->eingabe('preis', '');

            return $this->stueckForm($id, $daten, $f->getMessage());
        }

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Gespeichert.');
    }

    private function mediumLoeschen(int $id): Response
    {
        $medien = new Medien($this->k->db());
        $medium = $medien->finden($id);
        if ($medium === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $medien->loeschen($id);

        return $this->zurueck(self::WURZEL . '/stuecke/' . (int) $medium['stueck_id'], 'Datei entfernt.');
    }

    private function mediumZeigen(Request $a, int $id): Response
    {
        $medium = (new Medien($this->k->db()))->finden($id);
        $pfad = $medium === null ? null : Medien::pfad((string) $medium['datei']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $medium['typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store']);
    }

    private function audioLoeschen(int $id): Response
    {
        $stuecke = new Stuecke($this->k->db());
        $stueck = $stuecke->finden($id);
        if ($stueck === null) {
            return Response::text('Nicht gefunden', 404);
        }
        if ($stueck['status'] !== Stuecke::ENTWURF && trim((string) $stueck['nachricht_text']) === '') {
            return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Ohne Audio hätte das Stück keinen Inhalt mehr. Erst Text eintragen.', 'fehler');
        }
        $stuecke->audioSetzen($id, null, null);
        Audio::loeschen($stueck['audio_datei'] ?? null);

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Audiodatei entfernt.');
    }

    private function audioHoeren(Request $a, int $id): Response
    {
        $stueck = (new Stuecke($this->k->db()))->finden($id);
        $pfad = Audio::pfad($stueck['audio_datei'] ?? null);
        if ($stueck === null || $pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $stueck['audio_typ'], $a->kopfzeile('range'), ['Cache-Control' => 'private, no-store']);
    }

    private function stueckStatus(Request $a, int $id): Response
    {
        try {
            (new Stuecke($this->k->db()))->statusSetzen($id, (string) $a->eingabe('status', ''));
        } catch (AutomatFehler $f) {
            return $this->zurueck($this->rueckweg($a, $id), $f->getMessage(), 'fehler');
        }

        return $this->zurueck($this->rueckweg($a, $id), 'Status geändert.');
    }

    private function rueckweg(Request $a, int $id): string
    {
        return $a->eingabe('zurueck') === 'liste' ? self::WURZEL . '/stuecke' : self::WURZEL . '/stuecke/' . $id;
    }

    private function codeErneuern(int $id): Response
    {
        try {
            (new Stuecke($this->k->db()))->codeErneuern($id);
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '/stuecke/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Neuer Code erzeugt. Das alte Etikett funktioniert nicht mehr, bitte neu drucken.');
    }

    // --- Betreiber eines Automaten ----------------------------------------------------

    private function betreiberZuweisen(Request $a, int $id): Response
    {
        try {
            (new Betreiber($this->k->db()))->zuweisen($id, (string) $a->eingabe('email', ''));
        } catch (AutomatFehler $f) {
            return $this->zurueck(self::WURZEL . '/standorte/' . $id, $f->getMessage(), 'fehler');
        }

        return $this->zurueck(self::WURZEL . '/standorte/' . $id, 'Mitarbeiter zugewiesen.');
    }

    private function betreiberEntfernen(int $id, int $konto): Response
    {
        (new Betreiber($this->k->db()))->entfernen($id, $konto);

        return $this->zurueck(self::WURZEL . '/standorte/' . $id, 'Mitarbeiter entfernt.');
    }

    private function etiketten(Request $a): Response
    {
        $roh = $a->abfrage['i'] ?? explode(',', (string) $a->eingabe('ids', ''));
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($roh) ? $roh : []))));
        $stuecke = new Stuecke($this->k->db());
        $liste = [];
        foreach (array_slice($ids, 0, 200) as $id) {
            $s = $stuecke->finden($id);
            if ($s !== null) {
                $liste[] = $s + ['url' => $this->k->basisUrl() . '/s/' . $s['code']];
            }
        }
        $html = $this->k->ansicht->rendern('admin.etiketten', ['liste' => $liste]);

        return Response::html($html, 200, ['Cache-Control' => 'no-store']);
    }

    // --- Shop-Artikel (Moderation) ---------------------------------------------------

    private function artikelStatus(Request $a, int $id): Response
    {
        $shop = new Shop($this->k->db());
        if ($shop->finden($id) === null) {
            return Response::text('Nicht gefunden', 404);
        }
        $shop->statusSetzen($id, $a->eingabe('status') === Shop::ONLINE ? Shop::ONLINE : Shop::ENTWURF);

        return $this->zurueck(self::WURZEL . '/artikel', t('automatshop.status_gespeichert'));
    }

    private function artikelBild(int $id): Response
    {
        $bild = (new Shop($this->k->db()))->bild($id);
        $pfad = $bild === null ? null : Medien::pfad((string) $bild['datei']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::datei($pfad, 'image/jpeg', ['Cache-Control' => 'private, no-store']);
    }

    // --- Anfragen und Bewerbungen --------------------------------------------------

    private function anfragen(): Response
    {
        return $this->k->adminSeite('admin.anfragen', ['liste' => (new Anfragen($this->k->db()))->alle()]);
    }

    private function anfrageErledigt(Request $a, int $id): Response
    {
        (new Anfragen($this->k->db()))->erledigt($id, $a->eingabe('erledigt') === '1');

        return Response::weiterleitung(self::WURZEL . '/anfragen', 303);
    }

    private function bewerbungen(): Response
    {
        return $this->k->adminSeite('admin.bewerbungen', ['liste' => (new Anfragen($this->k->db()))->bewerbungen()]);
    }

    private function bewerbungErledigt(Request $a, int $id): Response
    {
        (new Anfragen($this->k->db()))->bewerbungErledigt($id, $a->eingabe('erledigt') === '1');

        return Response::weiterleitung(self::WURZEL . '/bewerbungen', 303);
    }

    private function testdaten(Request $a): Response
    {
        $testdaten = new Testdaten($this->k->db());
        if ($a->eingabe('aktion') === 'anlegen') {
            $testdaten->anlegen();

            return $this->zurueck(self::WURZEL . '/stuecke', 'Testdaten angelegt. Sie sind nur in der Vorschau sichtbar.');
        }
        $anzahl = $testdaten->loeschen();

        return $this->zurueck(self::WURZEL, $anzahl . ' Testeinträge gelöscht.');
    }
}
