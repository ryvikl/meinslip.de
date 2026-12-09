<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Env;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AdminZugang;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Einstellungen;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Medien;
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
        $router->get($w, $this->geschuetzt(fn (Request $a): Response => $this->uebersicht()));
        $router->get($w . '/einstellungen', $this->geschuetzt(fn (Request $a): Response => $this->einstellungenSeite()));
        $router->post($w . '/einstellungen', $this->schreibend(fn (Request $a): Response => $this->einstellungenSpeichern($a)));
        $router->post($w . '/veroeffentlichen', $this->schreibend(fn (Request $a): Response => $this->veroeffentlichen($a)));

        $router->get($w . '/anbieterinnen', $this->geschuetzt(fn (Request $a): Response => $this->anbieterinnen()));
        $router->get($w . '/anbieterinnen/neu', $this->geschuetzt(fn (Request $a): Response => $this->anbieterinForm(null)));
        $router->post($w . '/anbieterinnen/neu', $this->schreibend(fn (Request $a): Response => $this->anbieterinSpeichern($a, null)));
        $router->get($w . '/anbieterinnen/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->anbieterinForm((int) $p['id'])));
        $router->post($w . '/anbieterinnen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->anbieterinSpeichern($a, (int) $p['id'])));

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
        $router->get($w . '/etiketten', $this->geschuetzt(fn (Request $a): Response => $this->etiketten($a)));

        $router->get($w . '/anfragen', $this->geschuetzt(fn (Request $a): Response => $this->anfragen()));
        $router->post($w . '/anfragen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->anfrageErledigt($a, (int) $p['id'])));
        $router->get($w . '/bewerbungen', $this->geschuetzt(fn (Request $a): Response => $this->bewerbungen()));
        $router->post($w . '/bewerbungen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->bewerbungErledigt($a, (int) $p['id'])));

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

    private function uebersicht(): Response
    {
        $db = $this->k->db();
        $anfragen = new Anfragen($db);
        $token = $this->k->vorschauToken();
        $testdaten = (int) $db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE ist_test = 1')
            + (int) $db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE ist_test = 1');

        return $this->k->adminSeite('admin.uebersicht', [
            'zahlen' => (new Stuecke($db))->zahlen(),
            'anfragenOffen' => $anfragen->offen(),
            'bewerbungenOffen' => $anfragen->bewerbungenOffen(),
            'einstellungen' => $this->k->einstellungen()->alle(),
            'vorschauLink' => $token === null ? null : $this->k->basisUrl() . '/vorschau/' . $token,
            'testdaten' => $testdaten,
            'konten' => (new Kaeuferkonten($db))->anzahl(),
            'umgebung' => Env::get('APP_UMGEBUNG', 'produktion'),
        ]);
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
        $karte = (string) $a->eingabe('karten_link', '');
        if ($karte !== '' && !preg_match('#^https://#i', $karte)) {
            return $this->zurueck(self::WURZEL . '/einstellungen', 'Der Kartenlink muss mit https:// beginnen.', 'fehler');
        }

        $this->k->einstellungen()->speichern([
            'preis_cent' => (string) $preis,
            'standort_name' => mb_substr((string) $a->eingabe('standort_name', ''), 0, 120),
            'standort_adresse' => mb_substr((string) $a->eingabe('standort_adresse', ''), 0, 300),
            'standort_hinweis' => mb_substr((string) $a->eingabe('standort_hinweis', ''), 0, 600),
            'karten_link' => $karte,
            'oeffnungszeiten' => mb_substr((string) $a->eingabe('oeffnungszeiten', ''), 0, 600),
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

    private function anbieterinForm(?int $id, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $anbieterin = $id === null ? null : (new Anbieterinnen($this->k->db()))->finden($id);
        if ($id !== null && $anbieterin === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return $this->k->adminSeite('admin.anbieterin', [
            'anbieterin' => $anbieterin,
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

    // --- Stuecke -----------------------------------------------------------------

    private function stuecke(Request $a): Response
    {
        $status = $a->eingabe('status');

        return $this->k->adminSeite('admin.stuecke', [
            'liste' => (new Stuecke($this->k->db()))->alle($status ?: null),
            'filter' => $status,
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
                'preis_cent' => $this->k->einstellungen()->preisCent(),
            ],
            'anbieterinnen' => (new Anbieterinnen($db))->alle(),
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
            $this->audioUebernehmen($id);
            $this->medienUebernehmen($id);
        } catch (AutomatFehler $f) {
            $daten['preis'] = $a->eingabe('preis', '');

            return $this->stueckForm($id, $daten, $f->getMessage());
        }

        return $this->zurueck(self::WURZEL . '/stuecke/' . $id, 'Gespeichert.');
    }

    private function audioUebernehmen(int $id): void
    {
        $datei = $_FILES['audio'] ?? null;
        if (!is_array($datei) || ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return;
        }
        if (($datei['error'] ?? 0) !== UPLOAD_ERR_OK) {
            throw new AutomatFehler(match ((int) $datei['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Audiodatei ist größer, als der Server annimmt (upload_max_filesize).',
                default => 'Die Audiodatei kam nicht vollständig an.',
            });
        }
        if (!is_uploaded_file((string) $datei['tmp_name'])) {
            throw new AutomatFehler('Ungültiger Upload.');
        }

        $stuecke = new Stuecke($this->k->db());
        $alt = $stuecke->finden($id)['audio_datei'] ?? null;
        [$name, $typ] = Audio::speichern((string) $datei['tmp_name']);
        $stuecke->audioSetzen($id, $name, $typ);
        Audio::loeschen($alt);
    }

    /** bilder[] (mehrere) und video aus dem Formular. */
    private function medienUebernehmen(int $id): void
    {
        $medien = new Medien($this->k->db());
        $dateien = [];
        $bilder = $_FILES['bilder'] ?? null;
        if (is_array($bilder) && is_array($bilder['name'] ?? null)) {
            foreach (array_keys($bilder['name']) as $i) {
                $dateien[] = [
                    'name' => $bilder['name'][$i], 'type' => $bilder['type'][$i], 'tmp_name' => $bilder['tmp_name'][$i],
                    'error' => $bilder['error'][$i], 'size' => $bilder['size'][$i],
                ];
            }
        }
        if (is_array($_FILES['video'] ?? null)) {
            $dateien[] = $_FILES['video'];
        }
        foreach ($dateien as $datei) {
            if ((int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $medien->hinzufuegen($id, $datei);
        }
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
