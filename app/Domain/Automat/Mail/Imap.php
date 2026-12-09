<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

/**
 * Schlanker IMAP-Client ueber TLS, ohne PHP-Erweiterung ext-imap (die gibt es
 * seit PHP 8.4 nicht mehr im Kern und fehlt auf vielen Hostings).
 *
 * Kann genau das, was das Postfach im Adminbereich braucht: Ordner, Liste,
 * Nachricht laden, Flags setzen, verschieben, loeschen, ablegen.
 *
 * Antworten werden in Token zerlegt: Atome als string, "quoted" als string,
 * Literale {n} als string, NIL als null, Klammerlisten als array.
 */
final class Imap
{
    /** @var resource|null */
    private $strom;
    private int $zaehler = 0;
    /** @var list<string> */
    private array $faehigkeiten = [];
    private ?string $gewaehlt = null;

    public function __construct(private readonly MailKonfig $konfig)
    {
    }

    public function __destruct()
    {
        $this->trennen();
    }

    public function verbinden(): void
    {
        if ($this->strom !== null) {
            return;
        }
        $this->strom = $this->konfig->verbinden($this->konfig->imapPort, $this->konfig->imapPort !== 143);
        $gruss = $this->zeile();
        if (!str_starts_with($gruss, '* OK') && !str_starts_with($gruss, '* PREAUTH')) {
            throw new MailFehler('Der Mailserver hat die Verbindung abgelehnt.');
        }
        if ($this->konfig->imapPort === 143) {
            $this->befehl('STARTTLS');
            if (!stream_socket_enable_crypto($this->strom, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new MailFehler('Verschlüsselung zum Mailserver fehlgeschlagen.');
            }
        }
        $antwort = $this->befehl('LOGIN ' . self::text($this->konfig->benutzer) . ' ' . self::text($this->konfig->passwort), false);
        if (!$antwort['ok']) {
            throw new MailFehler('Anmeldung am Postfach fehlgeschlagen. Stimmen MAIL_BENUTZER und MAIL_PASSWORT in der .env?');
        }
        $this->faehigkeiten = [];
        $roh = $antwort['status'] . ' ' . implode(' ', array_map(static fn (array $z): string => $z['roh'], $antwort['daten']));
        if (preg_match('/CAPABILITY ([^\]\r\n]+)/i', $roh, $m)) {
            $this->faehigkeiten = array_map('strtoupper', preg_split('/\s+/', trim($m[1])) ?: []);
        } else {
            foreach ($this->befehl('CAPABILITY')['daten'] as $z) {
                if (strtoupper((string) ($z['token'][0] ?? '')) === 'CAPABILITY') {
                    $this->faehigkeiten = array_map('strtoupper', array_slice($z['token'], 1));
                }
            }
        }
    }

    public function trennen(): void
    {
        if ($this->strom === null) {
            return;
        }
        try {
            $this->schreiben('Z' . (++$this->zaehler) . " LOGOUT\r\n");
        } catch (\Throwable) {
        }
        @fclose($this->strom);
        $this->strom = null;
        $this->gewaehlt = null;
    }

    public function kann(string $faehigkeit): bool
    {
        return in_array(strtoupper($faehigkeit), $this->faehigkeiten, true);
    }

    // --- Ordner ---------------------------------------------------------------

    /** @return list<array{name:string,anzeige:string,flags:list<string>,trenner:string}> */
    public function ordner(): array
    {
        $this->verbinden();
        $liste = [];
        foreach ($this->befehl('LIST "" "*"')['daten'] as $z) {
            $t = $z['token'];
            if (strtoupper((string) ($t[0] ?? '')) !== 'LIST' || !is_array($t[1] ?? null)) {
                continue;
            }
            $flags = array_map(static fn ($f): string => strtolower((string) $f), $t[1]);
            if (in_array('\\noselect', $flags, true) || in_array('\\nonexistent', $flags, true)) {
                continue;
            }
            $name = (string) $t[3];
            $liste[] = [
                'name' => $name,
                'anzeige' => self::utf7Dekodieren($name),
                'flags' => $flags,
                'trenner' => (string) ($t[2] ?? '.'),
            ];
        }

        return $liste;
    }

    /** @return array{nachrichten:int,ungelesen:int} */
    public function status(string $ordner): array
    {
        $this->verbinden();
        foreach ($this->befehl('STATUS ' . self::text($ordner) . ' (MESSAGES UNSEEN)')['daten'] as $z) {
            $t = $z['token'];
            if (strtoupper((string) ($t[0] ?? '')) === 'STATUS' && is_array($t[2] ?? null)) {
                $werte = [];
                for ($i = 0; $i + 1 < count($t[2]); $i += 2) {
                    $werte[strtoupper((string) $t[2][$i])] = (int) $t[2][$i + 1];
                }

                return ['nachrichten' => $werte['MESSAGES'] ?? 0, 'ungelesen' => $werte['UNSEEN'] ?? 0];
            }
        }

        return ['nachrichten' => 0, 'ungelesen' => 0];
    }

    public function waehlen(string $ordner): void
    {
        $this->verbinden();
        if ($this->gewaehlt === $ordner) {
            return;
        }
        if (!$this->befehl('SELECT ' . self::text($ordner), false)['ok']) {
            throw new MailFehler('Den Ordner gibt es nicht.');
        }
        $this->gewaehlt = $ordner;
    }

    // --- Nachrichten ------------------------------------------------------------

    /** UIDs, neueste zuerst. @return list<int> */
    public function suchen(string $ordner, string $begriff = ''): array
    {
        $this->waehlen($ordner);
        $begriff = trim($begriff);
        if ($begriff === '') {
            $antwort = $this->befehl('UID SEARCH ALL');
        } elseif (preg_match('/^[\x20-\x7e]*$/', $begriff)) {
            $antwort = $this->befehl('UID SEARCH TEXT ' . self::text($begriff));
        } else {
            $antwort = $this->befehl('UID SEARCH CHARSET UTF-8 TEXT', true, [$begriff]);
        }
        $uids = [];
        foreach ($antwort['daten'] as $z) {
            if (strtoupper((string) ($z['token'][0] ?? '')) === 'SEARCH') {
                foreach (array_slice($z['token'], 1) as $u) {
                    $uids[] = (int) $u;
                }
            }
        }
        rsort($uids);

        return $uids;
    }

    /**
     * Kopfdaten fuer die Liste.
     *
     * @param list<int> $uids
     * @return array<int,array{uid:int,flags:list<string>,groesse:int,kopf:string}>
     */
    public function koepfe(string $ordner, array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $this->waehlen($ordner);
        $antwort = $this->befehl('UID FETCH ' . implode(',', $uids)
            . ' (UID FLAGS RFC822.SIZE BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE CONTENT-TYPE)])');

        $ergebnis = [];
        foreach ($this->fetchDaten($antwort['daten']) as $d) {
            $uid = (int) ($d['UID'] ?? 0);
            if ($uid === 0) {
                continue;
            }
            $kopf = '';
            foreach ($d as $schluessel => $wert) {
                if (str_starts_with((string) $schluessel, 'BODY[')) {
                    $kopf = (string) $wert;
                }
            }
            $ergebnis[$uid] = [
                'uid' => $uid,
                'flags' => array_map(static fn ($f): string => strtolower((string) $f), is_array($d['FLAGS'] ?? null) ? $d['FLAGS'] : []),
                'groesse' => (int) ($d['RFC822.SIZE'] ?? 0),
                'kopf' => $kopf,
            ];
        }

        return $ergebnis;
    }

    /** Vollstaendige Rohnachricht, ohne sie als gelesen zu markieren. */
    public function roh(string $ordner, int $uid): ?string
    {
        $this->waehlen($ordner);
        $antwort = $this->befehl('UID FETCH ' . $uid . ' (UID FLAGS BODY.PEEK[])');
        foreach ($this->fetchDaten($antwort['daten']) as $d) {
            if ((int) ($d['UID'] ?? 0) === $uid && isset($d['BODY[]'])) {
                return (string) $d['BODY[]'];
            }
        }

        return null;
    }

    /** @param list<int> $uids */
    public function flag(string $ordner, array $uids, string $flag, bool $setzen): void
    {
        if ($uids === []) {
            return;
        }
        $this->waehlen($ordner);
        $this->befehl('UID STORE ' . implode(',', $uids) . ' ' . ($setzen ? '+' : '-') . 'FLAGS.SILENT (' . $flag . ')');
    }

    /** @param list<int> $uids */
    public function verschieben(string $ordner, array $uids, string $ziel): void
    {
        if ($uids === []) {
            return;
        }
        $this->waehlen($ordner);
        $menge = implode(',', $uids);
        if ($this->kann('MOVE')) {
            $this->befehl('UID MOVE ' . $menge . ' ' . self::text($ziel));

            return;
        }
        $this->befehl('UID COPY ' . $menge . ' ' . self::text($ziel));
        $this->endgueltigLoeschen($ordner, $uids);
    }

    /** @param list<int> $uids */
    public function endgueltigLoeschen(string $ordner, array $uids): void
    {
        if ($uids === []) {
            return;
        }
        $this->flag($ordner, $uids, '\\Deleted', true);
        $this->befehl($this->kann('UIDPLUS') ? 'UID EXPUNGE ' . implode(',', $uids) : 'EXPUNGE');
    }

    /** Legt eine Nachricht ab, etwa eine gesendete im Ordner "Gesendet". */
    public function ablegen(string $ordner, string $nachricht, bool $gelesen = true): void
    {
        $this->verbinden();
        $this->befehl('APPEND ' . self::text($ordner) . ($gelesen ? ' (\\Seen)' : ''), true, [$nachricht]);
    }

    // --- Protokoll ------------------------------------------------------------

    /**
     * Sendet einen Befehl. Literale werden als {n} angehaengt und nach der
     * Fortsetzungsanfrage des Servers uebertragen.
     *
     * @param list<string> $literale
     * @return array{ok:bool,status:string,daten:list<array{roh:string,token:array}>}
     */
    private function befehl(string $befehl, bool $streng = true, array $literale = []): array
    {
        if ($this->strom === null) {
            throw new MailFehler('Keine Verbindung zum Postfach.');
        }
        $marke = 'A' . (++$this->zaehler);
        $teile = $literale === [] ? [$befehl] : [$befehl . ' {' . strlen($literale[0]) . '}'];
        $this->schreiben($marke . ' ' . $teile[0] . "\r\n");

        $daten = [];
        $offen = $literale;
        while (true) {
            [$roh, $stuecke] = $this->antwortLesen();
            if (str_starts_with($roh, '+')) {
                if ($offen === []) {
                    throw new MailFehler('Unerwartete Rückfrage vom Mailserver.');
                }
                $literal = array_shift($offen);
                $rest = $offen === [] ? '' : ' {' . strlen($offen[0]) . '}';
                $this->schreiben($literal . $rest . "\r\n");
                continue;
            }
            if (str_starts_with($roh, '* ')) {
                $daten[] = ['roh' => $roh, 'token' => self::zerlegen(substr($roh, 2), $stuecke)];
                continue;
            }
            if (str_starts_with($roh, $marke . ' ')) {
                $status = substr($roh, strlen($marke) + 1);
                $ok = str_starts_with(strtoupper($status), 'OK');
                if (!$ok && $streng) {
                    throw new MailFehler('Der Mailserver hat abgelehnt: ' . mb_substr(preg_replace('/^(NO|BAD)\s*/i', '', $status) ?? '', 0, 200));
                }

                return ['ok' => $ok, 'status' => $status, 'daten' => $daten];
            }
        }
    }

    /**
     * Liest eine logische Antwortzeile samt Literalen. Literale werden im
     * Text durch \x00n\x00 ersetzt und separat geliefert.
     *
     * @return array{0:string,1:list<string>}
     */
    private function antwortLesen(): array
    {
        $roh = '';
        $stuecke = [];
        while (true) {
            $zeile = $this->zeile();
            if (preg_match('/\{(\d+)\+?\}$/', $zeile, $m)) {
                $roh .= substr($zeile, 0, -strlen($m[0])) . "\x00" . count($stuecke) . "\x00";
                $stuecke[] = $this->lesen((int) $m[1]);
                continue;
            }
            $roh .= $zeile;

            return [$roh, $stuecke];
        }
    }

    private function zeile(): string
    {
        $zeile = fgets($this->strom);
        if ($zeile === false) {
            $meta = stream_get_meta_data($this->strom);
            throw new MailFehler(!empty($meta['timed_out']) ? 'Der Mailserver antwortet nicht.' : 'Die Verbindung zum Mailserver wurde getrennt.');
        }

        return rtrim($zeile, "\r\n");
    }

    private function lesen(int $laenge): string
    {
        $daten = '';
        while (strlen($daten) < $laenge) {
            $stueck = fread($this->strom, min(65536, $laenge - strlen($daten)));
            if ($stueck === false || $stueck === '') {
                throw new MailFehler('Die Verbindung zum Mailserver wurde getrennt.');
            }
            $daten .= $stueck;
        }

        return $daten;
    }

    private function schreiben(string $text): void
    {
        $offen = $text;
        while ($offen !== '') {
            $n = fwrite($this->strom, $offen);
            if ($n === false || $n === 0) {
                throw new MailFehler('Senden an den Mailserver fehlgeschlagen.');
            }
            $offen = substr($offen, $n);
        }
    }

    /**
     * FETCH-Antworten als Schluessel/Wert, z. B. ['UID' => '5', 'FLAGS' => [...]].
     *
     * @param list<array{roh:string,token:array}> $daten
     * @return list<array<string,mixed>>
     */
    private function fetchDaten(array $daten): array
    {
        $liste = [];
        foreach ($daten as $z) {
            $t = $z['token'];
            if (strtoupper((string) ($t[1] ?? '')) !== 'FETCH' || !is_array($t[2] ?? null)) {
                continue;
            }
            $werte = [];
            $paare = $t[2];
            for ($i = 0; $i + 1 < count($paare); $i += 2) {
                $schluessel = strtoupper(is_array($paare[$i]) ? '' : (string) $paare[$i]);
                $werte[$schluessel] = $paare[$i + 1];
            }
            $liste[] = $werte;
        }

        return $liste;
    }

    /**
     * Zerlegt eine Antwort in Token. "BODY[HEADER.FIELDS (FROM)]" bleibt ein
     * Atom, damit die Schluessel/Wert-Paare von FETCH zusammenpassen.
     *
     * @param list<string> $stuecke
     * @return array<int,mixed>
     */
    public static function zerlegen(string $text, array $stuecke = []): array
    {
        $pos = 0;
        $wurzel = self::liste($text, $pos, $stuecke, false);

        return $wurzel;
    }

    /** @param list<string> $stuecke @return array<int,mixed> */
    private static function liste(string $t, int &$pos, array $stuecke, bool $inKlammer): array
    {
        $ergebnis = [];
        $laenge = strlen($t);
        while ($pos < $laenge) {
            $c = $t[$pos];
            if ($c === ' ') {
                $pos++;
                continue;
            }
            if ($c === ')') {
                $pos++;
                if ($inKlammer) {
                    return $ergebnis;
                }
                continue;
            }
            if ($c === '(') {
                $pos++;
                $ergebnis[] = self::liste($t, $pos, $stuecke, true);
                continue;
            }
            if ($c === '"') {
                $pos++;
                $wert = '';
                while ($pos < $laenge && $t[$pos] !== '"') {
                    if ($t[$pos] === '\\' && $pos + 1 < $laenge) {
                        $pos++;
                    }
                    $wert .= $t[$pos];
                    $pos++;
                }
                $pos++;
                $ergebnis[] = $wert;
                continue;
            }
            if ($c === "\x00") {
                $ende = strpos($t, "\x00", $pos + 1);
                $ergebnis[] = $stuecke[(int) substr($t, $pos + 1, $ende - $pos - 1)] ?? '';
                $pos = $ende + 1;
                continue;
            }
            // Atom; eckige Klammern gehoeren dazu, auch mit Leerzeichen darin.
            $start = $pos;
            $tiefe = 0;
            while ($pos < $laenge) {
                $z = $t[$pos];
                if ($z === '[') {
                    $tiefe++;
                } elseif ($z === ']') {
                    $tiefe--;
                } elseif ($tiefe === 0 && ($z === ' ' || $z === '(' || $z === ')' || $z === "\x00")) {
                    break;
                }
                $pos++;
            }
            $atom = substr($t, $start, $pos - $start);
            $ergebnis[] = strtoupper($atom) === 'NIL' ? null : $atom;
        }

        return $ergebnis;
    }

    /** Als quoted string, solange es geht; sonst wuerde ein Literal noetig. */
    private static function text(string $wert): string
    {
        if (preg_match('/[\r\n\x00]/', $wert)) {
            throw new MailFehler('Ungültige Zeichen.');
        }

        return '"' . addcslashes($wert, '"\\') . '"';
    }

    public static function utf7Dekodieren(string $name): string
    {
        $dekodiert = @mb_convert_encoding($name, 'UTF-8', 'UTF7-IMAP');

        return is_string($dekodiert) && $dekodiert !== '' ? $dekodiert : $name;
    }
}
