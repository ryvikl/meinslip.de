<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Env;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Anmeldecodes;
use MeinSlip\Domain\Automat\AnbieterinZugang;
use MeinSlip\Domain\Automat\Mail\MailKonfig;
use MeinSlip\Domain\Automat\Mail\Versand;
use MeinSlip\Domain\Automat\Audio;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Verbund;
use MeinSlip\Domain\Automat\Medien;
use MeinSlip\Domain\Automat\Shop;

use MeinSlip\Domain\Automat\Statistik;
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
    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $router->get('/', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.start', [
            'vollbreit' => true,
            'titel' => t('automatstart.seitentitel'),
            'bestand' => (new Stuecke($this->k->db()))->imAutomaten($this->k->istVorschau()),
            'neueste' => (new Shop($this->k->db()))->neueste($this->k->istVorschau(), 4),
        ])));
        $router->get('/automat', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.finden', ['titel' => 'Automat finden · MeinSlip'])));
        $router->get('/kaufen', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.kaufen', [
            'vollbreit' => true,
            'titel' => 'So kaufst du am Automaten · MeinSlip',
            'bestand' => (new Stuecke($this->k->db()))->imAutomaten($this->k->istVorschau()),
        ])));
        $router->get('/anbieterin-werden', fn (Request $a): Response => $this->sichtbar(fn () => $this->bewerbungSeite()));
        $router->post('/anbieterin-werden', fn (Request $a): Response => $this->sichtbar(fn () => $this->bewerben($a)));
        $router->get('/impressum', fn (Request $a): Response => $this->rechtstext('impressum', 'Impressum'));
        $router->get('/datenschutz', fn (Request $a): Response => $this->rechtstext('datenschutz', 'Datenschutz'));

        $router->get('/vorschau/{token}', fn (Request $a, array $p): Response => $this->vorschauStarten((string) $p['token']));
        $router->post('/vorschau-beenden', fn (Request $a): Response => $this->vorschauBeenden($a));

        $router->get('/konto', fn (Request $a): Response => $this->kontoSeite());
        $router->get('/konto/stuecke', fn (Request $a): Response => $this->stueckeSeite());
        $router->get('/konto/folge-ich', fn (Request $a): Response => $this->folgeSeite());
        $router->get('/konto/registrieren', fn (Request $a): Response => $this->kontoFormular('automat.registrieren', $a));
        $router->post('/konto/registrieren', fn (Request $a): Response => $this->registrierenAbsenden($a));
        $router->get('/konto/anmelden', fn (Request $a): Response => $this->kontoFormular('automat.anmelden', $a));
        $router->post('/konto/anmelden', fn (Request $a): Response => $this->anmeldenAbsenden($a));
        $router->post('/konto/anmelden/code', fn (Request $a): Response => $this->codeAnfordern($a));
        $router->get('/konto/anmelden/code', fn (Request $a): Response => $this->codeSeite($a));
        $router->post('/konto/anmelden/code/pruefen', fn (Request $a): Response => $this->codePruefen($a));
        $router->post('/konto/abmelden', fn (Request $a): Response => $this->abmelden($a));

        $router->get('/s/{code}', fn (Request $a, array $p): Response => $this->stueckSeite($a, (string) $p['code']));
        $router->post('/s/{code}/oeffnen', fn (Request $a, array $p): Response => $this->oeffnen($a, (string) $p['code']));
        $router->get('/s/{code}/medien/{id}', fn (Request $a, array $p): Response => $this->medium($a, (string) $p['code'], (int) $p['id']));
        $router->get('/s/{code}/audio', fn (Request $a, array $p): Response => $this->audio($a, (string) $p['code']));
        $router->post('/s/{code}/mehr', fn (Request $a, array $p): Response => $this->anfrage($a, (string) $p['code'], Anfragen::MEHR));
        $router->post('/s/{code}/antwort', fn (Request $a, array $p): Response => $this->anfrage($a, (string) $p['code'], Anfragen::ANTWORT));

        $router->post('/alter', fn (Request $a): Response => $this->alterAntwort($a));
        $router->post('/statistik', fn (Request $a): Response => $this->statistik($a));
        $router->post('/statistik/widerruf', fn (Request $a): Response => $this->statistikWiderruf($a));

        $router->get('/app', fn (Request $a): Response => $this->sichtbar(fn () => $this->k->seite('automat.app', ['titel' => te('automatapp.titel') . ' · MeinSlip'])));
        $router->get('/offline', fn (): Response => Response::html($this->k->ansicht->rendern('automat.offline', [])));
        $router->get('/manifest.webmanifest', fn (): Response => $this->manifest());

        $router->get('/robots.txt', static fn (): Response => Response::text("User-agent: *\nDisallow: /\n"));
        $router->get('/zustand', fn (): Response => $this->zustand());
        $router->get('/einrichten', fn (Request $a): Response => (new Einrichtung($this->k->wurzel))->behandeln($a));
        $router->post('/deploy/migrieren', fn (Request $a): Response => (new DeployEndpunkt(
            Env::get('DEPLOY_TOKEN', '') ?? '',
            $this->k->db(),
            $this->k->wurzel . '/database/migrations'
        ))->behandeln($a));
    }

    /**
     * Nimmt Ereignisse aus dem Browser an. Antwortet immer mit 204, auch wenn
     * nichts gespeichert wurde: Von aussen soll nicht erkennbar sein, warum.
     *
     * Gespeichert wird nur mit Einwilligung (Cookie), nur von der eigenen
     * Seite aus, nicht fuer Team und Vorschau und nicht fuer Bots.
     */
    private function statistik(Request $a): Response
    {
        $leer = Response::text('', 204);
        try {
            $roh = (string) file_get_contents('php://input', false, null, 0, 32769);
            if (($_COOKIE[Statistik::EINWILLIGUNG_COOKIE] ?? '') !== Statistik::EINWILLIGUNG_WERT
                || strlen($roh) > 32768
                || !$this->eigeneHerkunft($a)
                || $this->k->istVorschau()
                || $this->k->admin() !== null
                || Statistik::istBot((string) $a->kopfzeile('user-agent'))) {
                return $leer;
            }
            $stapel = json_decode($roh, true);
            if (!is_array($stapel)) {
                return $leer;
            }
            $konto = null;
            if (($anbieterin = $this->k->anbieterin()) !== null) {
                $konto = ['art' => 'anbieterin', 'id' => (int) $anbieterin['id']];
            } elseif (($kaeufer = $this->k->kaeufer()) !== null) {
                $konto = ['art' => 'kaeufer', 'id' => (int) $kaeufer['id']];
            }
            $statistik = new Statistik($this->k->db());
            $statistik->erfassen($stapel, (string) ($_SERVER['HTTP_HOST'] ?? ''), $konto);
            if (random_int(1, 100) === 1) {
                $statistik->aufraeumen();
            }
        } catch (\Throwable) {
        }

        return $leer;
    }

    /**
     * Antwort auf die Altersfrage. Ja gilt ein Jahr, Nein einen Tag; mit »neu«
     * steht die Frage wieder da. Der Cookie ist fuer den Betrieb noetig und
     * braucht keine Einwilligung.
     */
    private function alterAntwort(Request $a): Response
    {
        $antwort = (string) $a->eingabe('antwort', '');
        if ($antwort === 'ja') {
            Kontext::cookie(Kontext::ALTER_COOKIE, '1', 365 * 86400);
        } elseif ($antwort === 'nein') {
            Kontext::cookie(Kontext::ALTER_COOKIE, '0', 86400);
        } else {
            Kontext::cookie(Kontext::ALTER_COOKIE, '', -1);
        }

        return Response::weiterleitung(Kontext::eigenerPfad((string) $a->eingabe('zurueck', '/')), 303);
    }

    /** Widerruf der Einwilligung: loescht alles zu dieser Browserkennung. */
    private function statistikWiderruf(Request $a): Response
    {
        try {
            $daten = json_decode((string) file_get_contents('php://input', false, null, 0, 2048), true);
            if ($this->eigeneHerkunft($a) && is_array($daten)) {
                (new Statistik($this->k->db()))->vergessen((string) ($daten['vid'] ?? ''));
            }
        } catch (\Throwable) {
        }

        return Response::text('', 204);
    }

    private function eigeneHerkunft(Request $a): bool
    {
        $quelle = (string) ($a->kopfzeile('origin') ?? $a->kopfzeile('referer') ?? '');
        $host = (string) parse_url($quelle, PHP_URL_HOST);
        $port = parse_url($quelle, PHP_URL_PORT);

        return $host !== '' && strtolower($host . ($port ? ':' . $port : '')) === strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    }

    /** Vor der Veroeffentlichung sehen Besucher nur "Bald verfuegbar". */
    /**
     * Macht die Seite installierbar. Kommt aus PHP statt als Datei, damit die
     * Texte aus der Sprachdatei stammen.
     */
    private function manifest(): Response
    {
        $kurz = static fn (string $name, string $ziel): array => ['name' => $name, 'url' => $ziel];

        return Response::json([
            'name' => 'MeinSlip',
            'short_name' => 'MeinSlip',
            'description' => t('automatapp.beschreibung'),
            'id' => '/',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => '#000000',
            'lang' => 'de',
            'categories' => ['shopping', 'social'],
            'icons' => [
                ['src' => '/assets/symbole/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/assets/symbole/app-icon.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/assets/symbole/app-icon.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                $kurz(t('automatprofil.timeline'), '/timeline'),
                $kurz(t('automatprofil.entdecken'), '/entdecken'),
                $kurz(t('automatshop.nav_shops'), '/shops'),
            ],
        ]);
    }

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
            'vollbreit' => true,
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

    // --- Kaeuferkonto --------------------------------------------------------

    /** Nur interne Ziele, sonst koennte der Link nach aussen umleiten. */
    private static function weiter(Request $a): string
    {
        $ziel = (string) $a->eingabe('weiter', '/konto');

        return preg_match('#^/(s/[a-z2-9]{22}|konto(/merkliste|/stuecke|/folge-ich|/nachrichten(/\d{1,10})?)?|mitarbeiter(/(automat|scan)/\d{1,10})?|shops|shop/[a-z0-9-]{1,80}(/\d{1,10}|/nachricht|/wunsch)?)$#', $ziel) ? $ziel : '/konto';
    }

    private function kontoFormular(string $vorlage, Request $a, ?string $fehler = null, int $status = 200): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        if ($status === 200 && $this->k->kaeufer() !== null) {
            return Response::weiterleitung(self::weiter($a));
        }

        return $this->k->seite($vorlage, [
            'titel' => ($vorlage === 'automat.registrieren' ? 'Registrieren' : 'Anmelden') . ' · MeinSlip',
            'vollbreit' => true,
            'weiter' => self::weiter($a),
            'fehler' => $fehler,
            'email' => (string) $a->eingabe('email', ''),
            'weg' => $a->eingabe('weg') === 'code' ? 'code' : 'passwort',
            'code' => preg_replace('~\D~', '', (string) $a->eingabe('code', '')) ?? '',
            'gesendet' => false,
        ], $status);
    }

    /** Setzt die Sitzungen fuer alles, was zu dieser Person gehoert, und leitet weiter. */
    private function angemeldet(Request $a, ?int $kaeuferId, ?int $anbieterinId): Response
    {
        if ($kaeuferId !== null) {
            Kontext::cookie(Kontext::KONTO_COOKIE, (new Kaeuferkonten($this->k->db()))->sitzungStarten($kaeuferId), Kaeuferkonten::SITZUNG_TAGE * 86400);
        }
        if ($anbieterinId !== null) {
            Kontext::anbieterinSitzung((new AnbieterinZugang($this->k->db()))->sitzungStarten($anbieterinId));
        }

        // Wer einen Shop hat, landet dort. Ein gewuenschtes Ziel geht vor.
        $ziel = self::weiter($a);
        $mitShop = $anbieterinId !== null || ($kaeuferId !== null && (new Verbund($this->k->db()))->shopZu($kaeuferId) !== null);

        return Response::weiterleitung($kaeuferId === null || ($mitShop && $ziel === '/konto') ? '/mein-bereich' : $ziel, 303);
    }

    private function codeAnfordern(Request $a): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->kontoFormular('automat.anmelden', $a, 'Das Formular war abgelaufen. Bitte noch einmal.', 400);
        }
        $email = strtolower(trim((string) $a->eingabe('email', '')));
        try {
            $code = (new Anmeldecodes($this->k->db()))->anfordern($email, Kontext::quelle());
            if ($code !== null) {
                $this->codeVerschicken($email, $code, self::weiter($a));
            }
        } catch (AutomatFehler $f) {
            return $this->kontoFormular('automat.anmelden', $a, $f->getMessage(), 422);
        }

        return Response::weiterleitung('/konto/anmelden/code?email=' . rawurlencode($email) . '&weiter=' . rawurlencode(self::weiter($a)), 303);
    }

    private function codeVerschicken(string $email, string $code, string $weiter): void
    {
        $link = $this->k->basisUrl() . '/konto/anmelden/code?email=' . rawurlencode($email) . '&code=' . $code . '&weiter=' . rawurlencode($weiter);
        $konfig = MailKonfig::ausEnv();
        if ($konfig === null) {
            if (Env::get('APP_UMGEBUNG', 'produktion') === 'entwicklung') {
                error_log('Anmeldecode fuer ' . $email . ': ' . $code);

                return;
            }
            throw new AutomatFehler('Der Versand von Codes ist gerade nicht möglich. Bitte melde dich mit deinem Passwort an.');
        }
        try {
            (new Versand($konfig))->senden(
                [$email],
                [],
                [],
                t('automat.code_mail_betreff', ['code' => $code]),
                t('automat.code_mail_text', ['code' => $code, 'link' => $link, 'minuten' => Anmeldecodes::GUELTIG_MINUTEN])
            );
        } catch (\Throwable) {
            throw new AutomatFehler('Die E-Mail ließ sich gerade nicht verschicken. Bitte versuche es gleich noch einmal oder nimm dein Passwort.');
        }
    }

    private function codeSeite(Request $a, ?string $fehler = null, int $status = 200): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        $email = strtolower(trim((string) $a->eingabe('email', '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Response::weiterleitung('/konto/anmelden?weg=code');
        }

        return $this->k->seite('automat.anmelden', [
            'titel' => 'Code eingeben · MeinSlip',
            'vollbreit' => true,
            'weiter' => self::weiter($a),
            'fehler' => $fehler,
            'email' => $email,
            'weg' => 'code',
            'code' => preg_replace('~\D~', '', (string) $a->eingabe('code', '')) ?? '',
            'gesendet' => true,
        ], $status);
    }

    private function codePruefen(Request $a): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->codeSeite($a, 'Das Formular war abgelaufen. Bitte noch einmal.', 400);
        }
        try {
            $konto = (new Anmeldecodes($this->k->db()))->einloesen((string) $a->eingabe('email', ''), (string) $a->eingabe('code', ''));
        } catch (AutomatFehler $f) {
            return $this->codeSeite($a, $f->getMessage(), 401);
        }

        return $this->angemeldet($a, $konto['kaeufer'], $konto['anbieterin']);
    }

    private function registrierenAbsenden(Request $a): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->kontoFormular('automat.registrieren', $a, 'Das Formular war abgelaufen. Bitte noch einmal.', 400);
        }
        if ($a->eingabe('datenschutz') !== '1') {
            return $this->kontoFormular('automat.registrieren', $a, 'Bitte bestätige die Datenschutzhinweise.', 422);
        }
        $konten = new Kaeuferkonten($this->k->db());
        try {
            $id = $konten->registrieren(
                (string) $a->eingabe('email', ''),
                (string) ($a->formular['passwort'] ?? ''),
                $a->eingabe('volljaehrig') === '1',
                (string) $a->eingabe('benutzername', '')
            );
        } catch (AutomatFehler $f) {
            return $this->kontoFormular('automat.registrieren', $a, $f->getMessage(), 422);
        }
        Kontext::cookie(Kontext::KONTO_COOKIE, $konten->sitzungStarten($id), Kaeuferkonten::SITZUNG_TAGE * 86400);

        return Response::weiterleitung(self::weiter($a), 303);
    }

    private function anmeldenAbsenden(Request $a): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->kontoFormular('automat.anmelden', $a, 'Das Formular war abgelaufen. Bitte noch einmal.', 400);
        }
        $email = (string) $a->eingabe('email', '');
        $passwort = (string) ($a->formular['passwort'] ?? '');
        $kaeufer = null;
        $anbieterin = null;
        $fehler = null;
        try {
            $kaeufer = (new Kaeuferkonten($this->k->db()))->pruefen($email, $passwort, Kontext::quelle());
        } catch (AutomatFehler $f) {
            $fehler = $f->getMessage();
        }
        // Wer auch verkauft, hat dieselbe Adresse im Anbieterinnen-Zugang: ein Login fuer beides.
        try {
            $anbieterin = (new AnbieterinZugang($this->k->db()))->anmelden($email, $passwort, Kontext::quelle());
        } catch (AutomatFehler $f) {
            $fehler ??= $f->getMessage();
        }
        if ($kaeufer === null && $anbieterin === null) {
            return $this->kontoFormular('automat.anmelden', $a, $fehler, 401);
        }

        return $this->angemeldet($a, $kaeufer, $anbieterin);
    }

    private function abmelden(Request $a): Response
    {
        if (Formularschutz::gueltig($a)) {
            $this->k->abmelden();
        }

        return Response::weiterleitung('/', 303);
    }

    private function kontoSeite(): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        return $this->k->seite('automat.konto', [
            'titel' => 'Mein Konto · MeinSlip',
            'konto' => $konto,
            'mitarbeiter' => MitarbeiterRouten::automatenVon($this->k) !== null,
            'blockiert' => (new \MeinSlip\Domain\Automat\Blockaden($this->k->db()))->vonKaeufer((int) $konto['id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
    }

    /** Freigeschaltete Stuecke aus dem Automaten, nur fuer Kaeufer. */
    private function stueckeSeite(): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/stuecke'));
        }

        return $this->k->seite('automat.konto-stuecke', [
            'titel' => t('automat.code_meine_stuecke') . ' · MeinSlip',
            'stuecke' => array_values(array_filter(
                (new Kaeuferkonten($this->k->db()))->stuecke((int) $konto['id']),
                fn (array $s): bool => (int) $s['ist_test'] === 0 || $this->k->istVorschau()
            )),
        ]);
    }

    /** Alle Profile, denen das Kaeuferkonto folgt. */
    private function folgeSeite(): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }
        $konto = $this->k->kaeufer();
        if ($konto === null) {
            return Response::weiterleitung('/konto/anmelden?weiter=' . rawurlencode('/konto/folge-ich'));
        }

        return $this->k->seite('automat.konto-folge', [
            'titel' => t('automatprofil.folge_liste') . ' · MeinSlip',
            'gefolgt' => (new \MeinSlip\Domain\Automat\Profil($this->k->db()))->gefolgt((int) $konto['id']),
            'meldung' => Kontext::meldungHolen('/'),
        ]);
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

    private function kaeuferId(): ?int
    {
        $konto = $this->k->kaeufer();

        return $konto === null ? null : (int) $konto['id'];
    }

    /**
     * Die Seite hinter dem QR-Code. Sie ist offen: Text und Sprachnachricht
     * sieht und hoert jeder, der den Code in der Hand hat. Bilder und Videos
     * gibt es scharf nur mit Konto, Gaeste sehen sie verwischt.
     *
     * Der erste Scan eines Stuecks aus dem Automaten heisst: verkauft.
     */
    private function stueckSeite(Request $a, string $code): Response
    {
        if (!$this->k->istSichtbar()) {
            return $this->bald();
        }

        $stueck = $this->stueck($code);
        if ($stueck === null) {
            return $this->k->seite('automat.code', ['zustand' => 'unbekannt'], 404);
        }
        // Wer diesen Automaten befuellt, scannt zum Nachverfolgen, nicht zum
        // Lesen — und sein Scan darf das Stueck nie als verkauft markieren.
        $personal = in_array((int) ($stueck['standort_id'] ?? 0), MitarbeiterRouten::automatenVon($this->k) ?? [], true);
        if ($personal && $a->eingabe('ansehen') !== '1') {
            return Response::weiterleitung(MitarbeiterRouten::W . '/scan/' . (int) $stueck['id']);
        }
        if (!Stuecke::einloesbar($stueck)) {
            return $this->k->seite('automat.code', ['stueck' => $stueck, 'code' => (string) $stueck['code'], 'konto' => $this->k->kaeufer(), 'zustand' => 'gesperrt'], 404);
        }

        $stuecke = new Stuecke($this->k->db());
        $id = (int) $stueck['id'];
        $echt = !$personal && $this->k->admin() === null && !Statistik::istBot((string) $a->kopfzeile('user-agent'));
        if ($echt) {
            $kaeuferId = $this->kaeuferId();
            if ($kaeuferId !== null && $stueck['eingeloest_am'] === null) {
                // Das erste Konto, das scannt, behaelt das Stueck unter "Meine Stücke".
                $stuecke->einloesen($id, $kaeuferId);
                $stueck = $this->stueck($code) ?? $stueck;
            } elseif (!$stuecke->alsVerkauftMerken($id)) {
                $stuecke->protokollieren($id, Stuecke::gehoert($stueck, $kaeuferId) ? 'erneut_geoeffnet' : 'aufgerufen');
            }
        }

        return $this->nachrichtSeite($a, $stueck);
    }

    /** Frueher wurde per Knopf eingeloest. Alte Seiten landen einfach wieder auf dem Stueck. */
    private function oeffnen(Request $a, string $code): Response
    {
        $stueck = $this->stueck($code);

        return $stueck === null
            ? $this->k->seite('automat.code', ['zustand' => 'unbekannt'], 404)
            : Response::weiterleitung('/s/' . $stueck['code'], 303);
    }

    /** Scharf sieht, wer ein Konto hat: Käufer wie Anbieterin. */
    private function mitKonto(): bool
    {
        return $this->k->kaeufer() !== null || $this->k->anbieterin() !== null;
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
            'medien' => (new Medien($this->k->db()))->zuStueck((int) $stueck['id']),
            'weitere' => $weitere,
            'scharf' => $this->mitKonto(),
            'meins' => Stuecke::gehoert($stueck, $this->kaeuferId()),
            'mehrGezeigt' => $a->eingabe('mehr') === '1',
            'antwortGesendet' => $a->eingabe('antwort') === '1',
            'fehler' => null,
        ], $status);
    }

    /** Stueck, dessen Seite gerade offen ist: im Automaten oder verkauft, mit Inhalt. */
    private function offenesStueck(string $code): ?array
    {
        $stueck = $this->stueck($code);

        return $stueck !== null && Stuecke::einloesbar($stueck) ? $stueck : null;
    }

    /** Stueck nur fuer das Konto, das es eingeloest hat. */
    private function eigenesStueck(string $code): ?array
    {
        $stueck = $this->stueck($code);

        return $stueck !== null && Stuecke::gehoert($stueck, $this->kaeuferId()) ? $stueck : null;
    }

    private function audio(Request $a, string $code): Response
    {
        $stueck = $this->offenesStueck($code);
        $pfad = $stueck === null ? null : Audio::pfad($stueck['audio_datei'] ?? null);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }

        return Response::dateiBereich($pfad, (string) $stueck['audio_typ'], $a->kopfzeile('range'), [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function medium(Request $a, string $code, int $id): Response
    {
        $stueck = $this->offenesStueck($code);
        $medium = $stueck === null ? null : (new Medien($this->k->db()))->finden($id);
        if ($medium === null || (int) $medium['stueck_id'] !== (int) $stueck['id']) {
            return Response::text('Nicht gefunden', 404);
        }
        $pfad = Medien::pfad((string) $medium['datei']);
        if ($pfad === null) {
            return Response::text('Nicht gefunden', 404);
        }
        if (!$this->mitKonto()) {
            // Gaeste bekommen nur die verwischte Fassung, Videos gar nicht.
            $unscharf = $medium['art'] === Medien::BILD ? Medien::unscharf($pfad) : null;

            return $unscharf === null ? Response::text('Nicht gefunden', 404)
                : Response::dateiBereich($unscharf, 'image/jpeg', null, ['Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
        }

        return Response::dateiBereich($pfad, (string) $medium['typ'], $a->kopfzeile('range'), [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function anfrage(Request $a, string $code, string $art): Response
    {
        $stueck = $this->eigenesStueck($code);
        if ($stueck === null) {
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
                '',
                $this->kaeuferId()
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
            $zustand['medienspeicher'] = is_dir(Medien::verzeichnis()) && is_writable(Medien::verzeichnis()) ? 'ok' : 'fehlt';
        } catch (\Throwable) {
            $zustand['datenbank'] = 'fehler';
        }

        return Response::json($zustand, $zustand['datenbank'] === 'ok' ? 200 : 503);
    }
}
