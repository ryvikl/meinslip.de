<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Push-Mitteilungen nach dem Web-Push-Standard: VAPID (RFC 8292) und
 * verschluesselte Nutzlast (RFC 8291, aes128gcm). Ohne fremde Bibliothek,
 * nur mit OpenSSL.
 *
 * Das Schluesselpaar entsteht beim ersten Gebrauch und liegt in den
 * Einstellungen. Geraete, die der Push-Dienst nicht mehr kennt, fliegen raus.
 */
final class Push
{
    private const SPKI_KOPF = '3059301306072a8648ce3d020106082a8648ce3d030107034200';
    private const ERLAUBTE_WIRTE = '/(^|\.)(googleapis\.com|push\.apple\.com|mozilla\.com|mozaws\.net|windows\.com|microsoft\.com)$/';

    /** @var (callable(string,list<string>,string):int)|null */
    private $transport;

    /** @param (callable(string,list<string>,string):int)|null $transport nur fuer Tests */
    public function __construct(private readonly Database $db, private readonly string $absender, ?callable $transport = null)
    {
        $this->transport = $transport;
    }

    public static function b64(string $roh): string
    {
        return rtrim(strtr(base64_encode($roh), '+/', '-_'), '=');
    }

    public static function roh(string $b64): string
    {
        return (string) base64_decode(strtr($b64, '-_', '+/') . str_repeat('=', (4 - strlen($b64) % 4) % 4), true);
    }

    // --- Schluessel -------------------------------------------------------------

    /** @return array{privat:string,oeffentlich:string} PEM und der oeffentliche Punkt als base64url */
    public function schluessel(): array
    {
        $privat = $this->db->wert("SELECT wert FROM automat_einstellungen WHERE schluessel = 'push_privat'");
        $oeffentlich = $this->db->wert("SELECT wert FROM automat_einstellungen WHERE schluessel = 'push_oeffentlich'");
        if (is_string($privat) && $privat !== '' && is_string($oeffentlich) && $oeffentlich !== '') {
            return ['privat' => $privat, 'oeffentlich' => $oeffentlich];
        }
        [$pem, $punkt] = self::neuesPaar();
        $this->db->ausfuehren("DELETE FROM automat_einstellungen WHERE schluessel IN ('push_privat', 'push_oeffentlich')");
        $this->db->einfuegen('automat_einstellungen', ['schluessel' => 'push_privat', 'wert' => $pem]);
        $this->db->einfuegen('automat_einstellungen', ['schluessel' => 'push_oeffentlich', 'wert' => self::b64($punkt)]);

        return ['privat' => $pem, 'oeffentlich' => self::b64($punkt)];
    }

    /** @return array{0:string,1:string} PEM des privaten Schluessels, oeffentlicher Punkt (65 Bytes) */
    public static function neuesPaar(): array
    {
        $paar = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($paar === false || !openssl_pkey_export($paar, $pem)) {
            throw new AutomatFehler('Der Server kann keine Schlüssel für Mitteilungen erzeugen.');
        }
        $ec = openssl_pkey_get_details($paar)['ec'];

        return [$pem, "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)];
    }

    // --- Abos -------------------------------------------------------------------

    public function abonnieren(?int $kaeuferId, ?int $anbieterinId, string $endpunkt, string $p256dh, string $auth): void
    {
        $wirt = (string) parse_url($endpunkt, PHP_URL_HOST);
        if (!str_starts_with($endpunkt, 'https://') || strlen($endpunkt) > 1000 || preg_match(self::ERLAUBTE_WIRTE, $wirt) !== 1) {
            throw new AutomatFehler('Dieser Browser liefert keine gültige Adresse für Mitteilungen.');
        }
        if (strlen(self::roh($p256dh)) !== 65 || strlen(self::roh($auth)) !== 16 || ($kaeuferId === null && $anbieterinId === null)) {
            throw new AutomatFehler('Die Anmeldung für Mitteilungen ist unvollständig.');
        }
        $hash = hash('sha256', $endpunkt);
        $this->db->ausfuehren('DELETE FROM automat_push_abos WHERE endpunkt_hash = ?', [$hash]);
        $this->db->einfuegen('automat_push_abos', [
            'kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId, 'endpunkt_hash' => $hash, 'endpunkt' => $endpunkt,
            'p256dh' => $p256dh, 'auth' => $auth, 'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    public function abbestellen(string $endpunkt): void
    {
        $this->db->ausfuehren('DELETE FROM automat_push_abos WHERE endpunkt_hash = ?', [hash('sha256', $endpunkt)]);
    }

    /** Beim Abmelden: Das Geraet gehoert danach niemandem mehr. */
    public function alleVon(?int $kaeuferId, ?int $anbieterinId): int
    {
        return (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_push_abos WHERE (kaeufer_id IS NOT NULL AND kaeufer_id = ?) OR (anbieterin_id IS NOT NULL AND anbieterin_id = ?)',
            [$kaeuferId ?? 0, $anbieterinId ?? 0]
        );
    }

    // --- Senden -----------------------------------------------------------------

    /** @return int wie viele Geraete die Mitteilung angenommen haben */
    public function anKaeufer(int $id, string $titel, string $text, string $url): int
    {
        return $this->anAbos($this->db->alle('SELECT * FROM automat_push_abos WHERE kaeufer_id = ? LIMIT 10', [$id]), $titel, $text, $url);
    }

    public function anAnbieterin(int $id, string $titel, string $text, string $url): int
    {
        return $this->anAbos($this->db->alle('SELECT * FROM automat_push_abos WHERE anbieterin_id = ? LIMIT 10', [$id]), $titel, $text, $url);
    }

    /** Alle, die einer Anbieterin folgen. Gedeckelt, damit ein Beitrag den Server nicht aufhaelt. */
    public function anFollower(int $anbieterinId, string $titel, string $text, string $url, int $grenze = 200): int
    {
        return $this->anAbos($this->db->alle(
            'SELECT p.* FROM automat_push_abos p JOIN automat_folgen f ON f.kaeufer_id = p.kaeufer_id
             WHERE f.anbieterin_id = ? ORDER BY p.id DESC LIMIT ' . $grenze,
            [$anbieterinId]
        ), $titel, $text, $url);
    }

    /** @param list<array<string,mixed>> $abos */
    private function anAbos(array $abos, string $titel, string $text, string $url): int
    {
        if ($abos === []) {
            return 0;
        }
        $paar = $this->schluessel();
        $nutzlast = (string) json_encode(['titel' => mb_substr($titel, 0, 80), 'text' => mb_substr($text, 0, 160), 'url' => $url], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ok = 0;
        foreach ($abos as $abo) {
            try {
                $koerper = self::verschluesseln($nutzlast, self::roh((string) $abo['p256dh']), self::roh((string) $abo['auth']));
                $teile = parse_url((string) $abo['endpunkt']);
                $kopf = [
                    'Content-Type: application/octet-stream',
                    'Content-Encoding: aes128gcm',
                    'TTL: 86400',
                    'Urgency: normal',
                    'Authorization: vapid t=' . self::jwt($paar['privat'], ($teile['scheme'] ?? 'https') . '://' . ($teile['host'] ?? ''), $this->absender) . ', k=' . $paar['oeffentlich'],
                ];
                $status = ($this->transport ?? [self::class, 'perCurl'])((string) $abo['endpunkt'], $kopf, $koerper);
            } catch (\Throwable) {
                $status = 0;
            }
            if ($status >= 200 && $status < 300) {
                $ok++;
            } elseif ($status === 404 || $status === 410) {
                $this->db->ausfuehren('DELETE FROM automat_push_abos WHERE id = ?', [(int) $abo['id']]);
            }
        }

        return $ok;
    }

    /** @param list<string> $kopf */
    public static function perCurl(string $url, array $kopf, string $koerper): int
    {
        if (!function_exists('curl_init')) {
            return 0;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $koerper, CURLOPT_HTTPHEADER => $kopf, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        curl_exec($c);
        $status = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);

        return $status;
    }

    // --- Kryptografie -----------------------------------------------------------

    private static function pemAusPunkt(string $punkt): string
    {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::SPKI_KOPF) . $punkt), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /**
     * RFC 8291: Nutzlast fuer genau ein Geraet verschluesseln.
     *
     * @param string $geraet oeffentlicher Punkt des Geraets (65 Bytes) @param string $geheimnis 16 Bytes
     */
    public static function verschluesseln(string $nutzlast, string $geraet, string $geheimnis, ?string $salz = null, ?array $paar = null): string
    {
        [$pem, $punkt] = $paar ?? self::neuesPaar();
        $gemeinsam = openssl_pkey_derive(self::pemAusPunkt($geraet), $pem, 32);
        if ($gemeinsam === false) {
            throw new AutomatFehler('Schlüsseltausch fehlgeschlagen.');
        }
        $salz ??= random_bytes(16);
        $ikm = hash_hkdf('sha256', $gemeinsam, 32, "WebPush: info\0" . $geraet . $punkt, $geheimnis);
        $schluessel = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salz);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salz);
        $geheim = openssl_encrypt($nutzlast . "\x02", 'aes-128-gcm', $schluessel, OPENSSL_RAW_DATA, $nonce, $marke);
        if ($geheim === false) {
            throw new AutomatFehler('Verschlüsselung fehlgeschlagen.');
        }

        return $salz . pack('N', 4096) . chr(65) . $punkt . $geheim . $marke;
    }

    /** VAPID-Token: ES256, zwoelf Stunden gueltig. */
    public static function jwt(string $privatPem, string $ziel, string $absender, ?int $jetzt = null): string
    {
        $eingabe = self::b64('{"typ":"JWT","alg":"ES256"}') . '.' . self::b64((string) json_encode(
            ['aud' => $ziel, 'exp' => ($jetzt ?? time()) + 43200, 'sub' => $absender],
            JSON_UNESCAPED_SLASHES
        ));
        if (!openssl_sign($eingabe, $der, $privatPem, OPENSSL_ALGO_SHA256)) {
            throw new AutomatFehler('Signatur fehlgeschlagen.');
        }

        return $eingabe . '.' . self::b64(self::derZuRoh($der));
    }

    /** OpenSSL liefert DER, der Standard will r und s roh hintereinander. */
    private static function derZuRoh(string $der): string
    {
        $pos = 2 + (ord($der[1]) > 0x80 ? ord($der[1]) - 0x80 : 0);
        $teile = [];
        for ($i = 0; $i < 2; $i++) {
            $laenge = ord($der[$pos + 1]);
            $teile[] = str_pad(ltrim(substr($der, $pos + 2, $laenge), "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $laenge;
        }

        return $teile[0] . $teile[1];
    }
}
