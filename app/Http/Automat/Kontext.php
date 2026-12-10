<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Database;
use MeinSlip\Core\Env;
use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\View;
use MeinSlip\Domain\Automat\AdminZugang;
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\AnbieterinZugang;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Glocke;
use MeinSlip\Domain\Automat\Einstellungen;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Standorte;
use MeinSlip\Domain\Automat\Statistik;
use MeinSlip\Domain\Automat\Verbund;

/**
 * Gemeinsames fuer oeffentliche Seiten und Adminbereich: Datenbank,
 * Einstellungen, Anmeldung, Vorschau und Cookies.
 *
 * Vorschau heisst: Wer im Adminbereich angemeldet ist oder den geheimen
 * Vorschau-Link geoeffnet hat, sieht die Website auch vor der
 * Veroeffentlichung, und nur diese Personen sehen Testdaten.
 */
final class Kontext
{
    public const ADMIN_COOKIE = 'ms_admin';
    public const VORSCHAU_COOKIE = 'ms_vorschau';
    public const KONTO_COOKIE = 'ms_konto';
    public const ANBIETERIN_COOKIE = 'ms_anbieterin';
    /** Antwort auf die Altersfrage: '1' = volljaehrig, '0' = nein. */
    public const ALTER_COOKIE = 'ms_alter';

    private ?Database $db = null;

    /** @var array<string,mixed>|null|false false = noch nicht ermittelt */
    private array|null|false $admin = false;

    public function __construct(
        public readonly string $wurzel,
        public readonly View $ansicht,
    ) {
    }

    public function db(): Database
    {
        return $this->db ??= Database::ausEnv();
    }

    /** Nur fuer Tests. */
    public function dbSetzen(Database $db): void
    {
        $this->db = $db;
    }

    public function einstellungen(): Einstellungen
    {
        return new Einstellungen($this->db());
    }

    /** @return array<string,mixed>|null */
    public function admin(): ?array
    {
        if ($this->admin === false) {
            $token = $_COOKIE[self::ADMIN_COOKIE] ?? null;
            $this->admin = is_string($token) ? (new AdminZugang($this->db()))->sitzung($token) : null;
        }

        return $this->admin;
    }

    /** @var array<string,mixed>|null|false */
    private array|null|false $kaeufer = false;

    /** Angemeldetes Kaeuferkonto oder null. @return array<string,mixed>|null */
    public function kaeufer(): ?array
    {
        if ($this->kaeufer === false) {
            $this->kaeufer = $this->ausKontoCookie();
            // Ein Konto fuer alles: Wer im Shop angemeldet ist, ist es auch in seinem Konto.
            $shop = $this->kaeufer === null ? $this->ausShopCookie() : null;
            if ($shop !== null && ($shop['kaeufer_id'] ?? null) !== null) {
                $this->kaeufer = (new Kaeuferkonten($this->db()))->konto((int) $shop['kaeufer_id']);
            }
        }

        return $this->kaeufer;
    }

    /** @var array<string,mixed>|null|false */
    private array|null|false $kontoCookie = false;

    /** @return array<string,mixed>|null */
    private function ausKontoCookie(): ?array
    {
        if ($this->kontoCookie === false) {
            $token = $_COOKIE[self::KONTO_COOKIE] ?? null;
            $this->kontoCookie = is_string($token) ? (new Kaeuferkonten($this->db()))->sitzung($token) : null;
        }

        return $this->kontoCookie;
    }

    /** @var array<string,mixed>|null|false */
    private array|null|false $shopCookie = false;

    /** @return array<string,mixed>|null */
    private function ausShopCookie(): ?array
    {
        if ($this->shopCookie === false) {
            $token = $_COOKIE[self::ANBIETERIN_COOKIE] ?? null;
            $this->shopCookie = is_string($token) ? (new AnbieterinZugang($this->db()))->sitzung($token) : null;
        }

        return $this->shopCookie;
    }

    /** @var array<string,mixed>|null|false */
    private array|null|false $anbieterin = false;

    /** Angemeldete Anbieterin oder null. @return array<string,mixed>|null */
    public function anbieterin(): ?array
    {
        if ($this->anbieterin === false) {
            $this->anbieterin = $this->ausShopCookie();
            // Und umgekehrt: Das Konto oeffnet den Shop, der dazugehoert.
            $konto = $this->anbieterin === null ? $this->ausKontoCookie() : null;
            if ($konto !== null) {
                try {
                    $this->anbieterin = (new Verbund($this->db()))->shopZu((int) $konto['id']);
                } catch (\Throwable) {
                    // Vor der Migration fehlt die Spalte noch. Dann bleibt es beim Konto allein.
                }
            }
        }

        return $this->anbieterin;
    }

    public function vorschauToken(): ?string
    {
        $schluessel = Env::get('APP_SCHLUESSEL', '') ?? '';
        if (strlen($schluessel) < 32) {
            return null;
        }

        return substr(hash_hmac('sha256', 'vorschau-v1', $schluessel), 0, 32);
    }

    public function istVorschau(): bool
    {
        if ($this->admin() !== null) {
            return true;
        }
        $token = $this->vorschauToken();
        $cookie = $_COOKIE[self::VORSCHAU_COOKIE] ?? '';

        return $token !== null && is_string($cookie) && hash_equals($token, $cookie);
    }

    public function istSichtbar(): bool
    {
        return $this->einstellungen()->veroeffentlicht() || $this->istVorschau();
    }

    public static function verschluesselt(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on'
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /** @param array<string,mixed> $optionen */
    public static function cookie(string $name, string $wert, int $sekunden, string $pfad = '/', string $samesite = 'Lax'): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie($name, $wert, [
            'expires' => $sekunden > 0 ? time() + $sekunden : time() - 3600,
            'path' => $pfad,
            'secure' => self::verschluesselt(),
            'httponly' => true,
            'samesite' => $samesite,
        ]);
    }

    /**
     * Setzt oder loescht die Sitzung der Anbieterin. Der Cookie gilt fuer die
     * ganze Seite, damit Leiste und Glocke sie ueberall erkennen. Frueher galt
     * er nur unter /mein-bereich — der alte wird dabei weggeraeumt.
     */
    public static function anbieterinSitzung(string $token): void
    {
        self::cookie(self::ANBIETERIN_COOKIE, '', -1, '/mein-bereich', 'Strict');
        self::cookie(self::ANBIETERIN_COOKIE, $token, $token === '' ? -1 : AnbieterinZugang::SITZUNG_TAGE * 86400, '/', 'Strict');
    }

    /** Eine Anmeldung, eine Abmeldung: Konto und Shop enden zusammen. */
    public function abmelden(): void
    {
        $konto = $_COOKIE[self::KONTO_COOKIE] ?? null;
        if (is_string($konto) && $konto !== '') {
            (new Kaeuferkonten($this->db()))->abmelden($konto);
        }
        self::cookie(self::KONTO_COOKIE, '', -1);
        $shop = $_COOKIE[self::ANBIETERIN_COOKIE] ?? null;
        if (is_string($shop) && $shop !== '') {
            (new AnbieterinZugang($this->db()))->abmelden($shop);
        }
        self::anbieterinSitzung('');
    }

    /** Gehoert zum angemeldeten Konto ein Shop, und zwar dieser? */
    public function eigenerShop(int $anbieterinId): bool
    {
        $ich = $this->anbieterin();

        return $ich !== null && (int) $ich['id'] === $anbieterinId;
    }

    /**
     * Die roten Zahlen in der Leiste. Ein Fehler hier darf nie eine Seite kosten.
     *
     * @return array{nachrichten:int,glocke:int}
     */
    public function zaehler(): array
    {
        $k = $this->kaeufer();
        $a = $this->anbieterin();
        if ($k === null && $a === null) {
            return ['nachrichten' => 0, 'glocke' => 0];
        }
        try {
            $chat = new Chat($this->db());

            return [
                'nachrichten' => ($k === null ? 0 : $chat->ungelesen(Chat::KAEUFER, (int) $k['id']))
                    + ($a === null ? 0 : $chat->ungelesen(Chat::ANBIETERIN, (int) $a['id'])),
                'glocke' => (new Glocke($this->db()))->neu(
                    $k === null ? null : (int) $k['id'],
                    $a === null ? null : (int) $a['id'],
                    $this->istVorschau()
                ),
            ];
        } catch (\Throwable) {
            return ['nachrichten' => 0, 'glocke' => 0];
        }
    }

    public static function quelle(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt');
    }

    /** @param array<string,mixed> $daten */
    public function seite(string $vorlage, array $daten = [], int $status = 200): Response
    {
        self::sofortFehlerMerken($daten);
        $einstellungen = $this->einstellungen()->alle();

        $html = $this->ansicht->rendern($vorlage, $daten + [
            // Alle oeffentlichen Seiten teilen sich das Schaufenster-Layout. Seiten mit
            // eigenen, randlosen Abschnitten setzen 'vollbreit'.
            '__layout' => 'automat.schaufenster',
            'vollbreit' => false,
            'titel' => 'MeinSlip',
            'einstellungen' => $einstellungen,
            'vorschau' => $this->istVorschau() && $einstellungen['veroeffentlicht'] !== '1',
            'testmodus' => $this->istVorschau(),
            'konto' => $this->kaeufer(),
            'anbieterinKonto' => $this->anbieterin(),
            'zaehler' => $this->zaehler(),
            'alterstor' => $this->alterstor(),
            'alterZurueck' => self::eigenerPfad((string) ($_SERVER['REQUEST_URI'] ?? '/')),
            'standorte' => (new Standorte($this->db()))->sichtbare($this->istVorschau()),
        ]);

        $this->reichweiteZaehlen($status);

        // Rating: Kennzeichen fuer Erwachsenenangebote, das Jugendschutzfilter auswerten.
        return Response::html($html, $status, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Rating' => 'RTA-5042-1996-1400-1577-RTA']);
    }

    /**
     * Die Altersfrage vor der Seite. Wer angemeldet ist, hat sein Alter schon
     * bei der Registrierung bestaetigt. Impressum und Datenschutz bleiben frei
     * lesbar.
     *
     * @return ?string null = kein Tor, 'frage' = noch nicht beantwortet, 'nein' = hat verneint
     */
    public function alterstor(): ?string
    {
        $antwort = $_COOKIE[self::ALTER_COOKIE] ?? null;
        if ($antwort === '1' || $this->kaeufer() !== null || $this->anbieterin() !== null || $this->admin() !== null) {
            return null;
        }
        $pfad = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if (in_array(rtrim($pfad, '/'), ['/impressum', '/datenschutz'], true)) {
            return null;
        }

        return $antwort === '0' ? 'nein' : 'frage';
    }

    /** Ein Pfad auf dieser Seite, sonst die Startseite. Nichts, was woandershin fuehrt. */
    public static function eigenerPfad(string $ziel): string
    {
        return preg_match('#^/(?![/\\\\])[^\\x00-\\x20\\\\]{0,300}$#', $ziel) === 1 ? $ziel : '/';
    }

    /**
     * Ein Stueck Seite ohne Layout. Blaetter laden damit ihren Inhalt nach.
     *
     * @param array<string,mixed> $daten
     * @param array<string,string> $kopfzeilen
     */
    public function teil(string $vorlage, array $daten = [], array $kopfzeilen = []): Response
    {
        $html = $this->ansicht->rendern($vorlage, $daten + ['konto' => $this->kaeufer(), 'anbieterinKonto' => $this->anbieterin()]);

        return Response::html($html, 200, $kopfzeilen + ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /**
     * Zaehlt den Seitenaufruf fuer die Reichweite: Tag, Pfad, Anzahl. Keine
     * Kennung, kein Cookie. Team und Vorschau zaehlen nicht mit, Bots auch
     * nicht. Ein Fehler hier darf nie eine Seite kosten.
     */
    private function reichweiteZaehlen(int $status): void
    {
        if ($status !== 200 || $this->istVorschau() || $this->admin() !== null || Statistik::istBot((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
            return;
        }
        try {
            (new Statistik($this->db()))->reichweite((string) ($_SERVER['REQUEST_URI'] ?? '/'));
        } catch (\Throwable) {
        }
    }

    /** @param array<string,mixed> $daten */
    public function adminSeite(string $vorlage, array $daten = [], int $status = 200): Response
    {
        self::sofortFehlerMerken($daten);
        $admin = $this->admin();
        // Die Seitenleiste zeigt, was liegen geblieben ist.
        $offen = ['anfragen' => 0, 'bewerbungen' => 0];
        if ($admin !== null) {
            $anfragen = new Anfragen($this->db());
            $offen = ['anfragen' => $anfragen->offen(), 'bewerbungen' => $anfragen->bewerbungenOffen()];
            try {
                $offen['verifizierung'] = (new \MeinSlip\Domain\Automat\Verifizierung($this->db()))->offene();
                $offen['meldungen'] = (new \MeinSlip\Domain\Automat\Meldestelle($this->db()))->offene();
                // Selbst eröffnete Shops warten auf die Altersprüfung.
                $offen['shops'] = (new Verbund($this->db()))->offenePruefungen();
            } catch (\Throwable) {
                $offen['verifizierung'] = 0;
            }
        }

        $html = $this->ansicht->rendern($vorlage, $daten + [
            '__layout' => 'admin.layout',
            'titel' => 'Admin',
            'admin' => $admin,
            'offen' => $offen,
            'pfad' => (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin'), PHP_URL_PATH),
            'meldung' => self::meldungHolen(),
        ]);

        return Response::html($html, $status, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /**
     * Scharfe Fotos: Der Browser darf sie behalten, muss aber vor jedem
     * Anzeigen nachfragen. So entscheidet immer der Server, ob das Konto noch
     * angemeldet ist, und nach dem Abmelden kommt nie ein scharfes Foto aus
     * dem Zwischenspeicher. Unverändert heißt: Antwort 304, ohne die Bytes.
     */
    public const BILD_SCHARF = 'private, no-cache';

    /** Unscharfe Vorschau: nie speichern, sonst bleibt sie nach dem Anmelden stehen. */
    public const BILD_VORSCHAU = 'private, no-store';

    /**
     * Liefert ein Bild in der Größe aus, die die Ansicht mit ?g= nennt.
     *
     * Wer das Bild sehen darf, hat die Route vorher am Original entschieden.
     * Die Kennung im ETag hängt an der Datei: Scharfes Foto und Vorschau
     * haben verschiedene, ein Gast bekommt auf die Nachfrage also nie 304.
     */
    public static function bildAntwort(string $pfad, string $cache): Response
    {
        $pfad = \MeinSlip\Domain\Automat\Fassungen::pfad($pfad, \MeinSlip\Domain\Automat\Fassungen::kante($_GET['g'] ?? null));
        $kopf = ['Cache-Control' => $cache, 'Vary' => 'Cookie', 'Content-Disposition' => 'inline'];

        if (!str_contains($cache, 'no-store')) {
            $kopf['ETag'] = '"' . substr(sha1(basename($pfad) . '|' . (int) @filemtime($pfad) . '|' . (int) @filesize($pfad)), 0, 24) . '"';

            if (str_contains((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''), $kopf['ETag'])) {
                unset($kopf['Content-Disposition']);

                return Response::unveraendert($kopf);
            }
        }

        return Response::datei($pfad, 'image/jpeg', $kopf);
    }

    /** Kurze Rueckmeldung ueber eine Weiterleitung hinweg. */
    public static function meldung(string $text, string $art = 'ok', string $pfad = '/admin'): void
    {
        if (self::sofort()) {
            // Beim Sofort-Speichern geht die Meldung direkt in die Antwort.
            // Als Cookie stünde sie sonst erst auf der nächsten Seite.
            self::$sofortMeldung = ['art' => $art === 'fehler' ? 'fehler' : 'ok', 'text' => $text];

            return;
        }
        self::cookie('ms_meldung', $art . '|' . $text, 60, $pfad);
    }

    /** @var array{art:string,text:string}|null */
    private static ?array $sofortMeldung = null;

    /**
     * Sofort-Speichern: Das Skript schickt ein Formular im Hintergrund ab,
     * sobald ein Feld verlassen wird, und kennzeichnet das mit X-Sofort.
     */
    public static function sofort(): bool
    {
        // Beim Verlassen der Seite kann das Skript keine Kopfzeile mitgeben,
        // dann steht das Kennzeichen als Feld im Formular.
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && (($_SERVER['HTTP_X_SOFORT'] ?? '') === '1' || ($_POST['_sofort'] ?? '') === '1');
    }

    /** Zeigt eine Seite ihr Formular mit Fehler erneut, ist das die Meldung. */
    private static function sofortFehlerMerken(array $daten): void
    {
        if (self::sofort() && is_string($daten['fehler'] ?? null) && $daten['fehler'] !== '') {
            self::$sofortMeldung = ['art' => 'fehler', 'text' => $daten['fehler']];
        }
    }

    /**
     * Macht aus der üblichen Antwort (Meldung plus Weiterleitung oder das
     * Formular mit Fehler) eine kurze JSON-Antwort für das Skript. Ohne
     * X-Sofort bleibt die Antwort, wie sie ist.
     */
    public static function sofortAntwort(Response $antwort): Response
    {
        if (!self::sofort()) {
            return $antwort;
        }
        $m = self::$sofortMeldung;
        self::$sofortMeldung = null;
        $ziel = (string) ($antwort->kopfzeilen['Location'] ?? '');
        $neu = false;
        if ($m === null && $ziel !== '' && str_contains($ziel, 'anmelden')) {
            // Die Sitzung ist abgelaufen: Die Seite muss neu geladen werden.
            $m = ['art' => 'fehler', 'text' => t('allgemein.sofort_abgemeldet')];
            $neu = true;
        } elseif ($m === null && $antwort->status >= 400) {
            $m = ['art' => 'fehler', 'text' => t('allgemein.sofort_fehler')];
        }
        $m ??= ['art' => 'ok', 'text' => t('allgemein.sofort_ok')];
        $ok = $m['art'] === 'ok';

        return Response::json(['ok' => $ok, 'text' => mb_substr($m['text'], 0, 300), 'neu' => $neu], $ok ? 200 : 422);
    }

    /** @return array{art:string,text:string}|null */
    public static function meldungHolen(string $pfad = '/admin'): ?array
    {
        $wert = $_COOKIE['ms_meldung'] ?? null;
        if (!is_string($wert) || !str_contains($wert, '|')) {
            return null;
        }
        self::cookie('ms_meldung', '', -1, $pfad);
        [$art, $text] = explode('|', $wert, 2);

        return ['art' => $art === 'fehler' ? 'fehler' : 'ok', 'text' => mb_substr($text, 0, 300)];
    }

    /**
     * Push-Mitteilung nach der Antwort verschicken: Wer gerade etwas
     * abschickt, wartet nicht auf fremde Push-Dienste. Fehler bleiben still.
     *
     * @param 'kaeufer'|'anbieterin'|'follower' $an
     */
    public function push(string $an, int $id, string $titel, string $text, string $url): void
    {
        register_shutdown_function(function () use ($an, $id, $titel, $text, $url): void {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            try {
                $push = new \MeinSlip\Domain\Automat\Push($this->db(), $this->basisUrl());
                match ($an) {
                    'kaeufer' => $push->anKaeufer($id, $titel, $text, $url),
                    'anbieterin' => $push->anAnbieterin($id, $titel, $text, $url),
                    default => $push->anFollower($id, $titel, $text, $url),
                };
            } catch (\Throwable) {
                // Eine Mitteilung ist nie wichtiger als die Seite selbst.
            }
        });
    }

    public function basisUrl(): string
    {
        $url = rtrim((string) (Env::get('APP_URL', '') ?? ''), '/');
        if ($url !== '') {
            return $url;
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return (self::verschluesselt() ? 'https://' : 'http://') . $host;
    }
}
