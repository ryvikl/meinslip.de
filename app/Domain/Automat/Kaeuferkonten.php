<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Konten fuer Kaeufer. Nur E-Mail und Passwort, kein Klarname.
 * Gespeichert werden Passwort-Hash und Hashes der Sitzungstoken.
 */
final class Kaeuferkonten
{
    public const SITZUNG_TAGE = 90;
    private const SPERRE_VERSUCHE = 10;
    private const SPERRE_MINUTEN = 15;
    private const LEERER_HASH = '$2y$10$c6pLkmAwfWl2Dtg4n52v8uxjdf4N5jzu4KG9Kudc7l8DDUKV72pWm';

    public function __construct(private readonly Database $db)
    {
    }

    public function registrieren(string $email, string $passwort, bool $volljaehrig, ?string $benutzername = null): int
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new AutomatFehler('Bitte gib eine gültige E-Mail-Adresse an.');
        }
        if (strlen($passwort) < 8) {
            throw new AutomatFehler('Dein Passwort braucht mindestens 8 Zeichen.');
        }
        if (!$volljaehrig) {
            throw new AutomatFehler('Die Inhalte sind nur für Volljährige. Bitte bestätige, dass du mindestens 18 bist.');
        }
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_kaeufer WHERE email = ?', [$email]) > 0) {
            throw new AutomatFehler('Mit dieser E-Mail gibt es schon ein Konto. Bitte melde dich an.');
        }

        $name = $benutzername === null ? null : $this->benutzernamePruefen($benutzername);

        return $this->db->einfuegen('automat_kaeufer', [
            'email' => $email,
            'name' => $name,
            'passwort_hash' => password_hash($passwort, PASSWORD_DEFAULT),
            'volljaehrig_bestaetigt_am' => Zeit::jetzt(),
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** Prueft die Daten und liefert die Konto-ID oder wirft. */
    public function pruefen(string $email, string $passwort, string $quelle): int
    {
        $quelleHash = hash('sha256', 'kaeufer|' . $quelle);
        $grenze = gmdate('Y-m-d H:i:s', time() - self::SPERRE_MINUTEN * 60);
        $versuche = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_anmeldeversuche WHERE quelle_hash = ? AND angelegt_am >= ?',
            [$quelleHash, $grenze]
        );
        if ($versuche >= self::SPERRE_VERSUCHE) {
            throw new AutomatFehler('Zu viele Fehlversuche. Bitte warte 15 Minuten.');
        }

        $konto = $this->db->eine('SELECT * FROM automat_kaeufer WHERE email = ?', [strtolower(trim($email))]);
        if (!password_verify($passwort, (string) ($konto['passwort_hash'] ?? self::LEERER_HASH)) || $konto === null) {
            $this->db->einfuegen('automat_anmeldeversuche', ['quelle_hash' => $quelleHash, 'angelegt_am' => Zeit::jetzt()]);
            throw new AutomatFehler('E-Mail oder Passwort stimmen nicht.');
        }
        $this->db->ausfuehren('DELETE FROM automat_anmeldeversuche WHERE quelle_hash = ?', [$quelleHash]);

        return (int) $konto['id'];
    }

    public function sitzungStarten(int $kaeuferId): string
    {
        $this->db->ausfuehren('DELETE FROM automat_kaeufer_sitzungen WHERE laeuft_ab_am < ?', [Zeit::jetzt()]);
        $token = bin2hex(random_bytes(32));
        $this->db->einfuegen('automat_kaeufer_sitzungen', [
            'kaeufer_id' => $kaeuferId,
            'token_hash' => hash('sha256', $token),
            'laeuft_ab_am' => gmdate('Y-m-d H:i:s', time() + self::SITZUNG_TAGE * 86400),
            'angelegt_am' => Zeit::jetzt(),
        ]);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET zuletzt_angemeldet_am = ? WHERE id = ?', [Zeit::jetzt(), $kaeuferId]);

        return $token;
    }

    /** @return array<string,mixed>|null */
    public function sitzung(?string $token): ?array
    {
        if ($token === null || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $this->db->eine(
            'SELECT k.id, k.email, k.name, k.profilbild, k.verifiziert_am, k.verifizierung_angefragt_am, k.vorname, k.nachname, k.geburtstag, k.land, k.plz, k.ort FROM automat_kaeufer_sitzungen s JOIN automat_kaeufer k ON k.id = s.kaeufer_id
             WHERE s.token_hash = ? AND s.laeuft_ab_am > ?',
            [hash('sha256', $token), Zeit::jetzt()]
        );
    }

    /**
     * Dasselbe wie sitzung(), nur ueber die ID. Wer im Shop angemeldet ist,
     * ist damit auch in seinem Konto angemeldet.
     *
     * @return array<string,mixed>|null
     */
    public function konto(int $id): ?array
    {
        return $this->db->eine(
            'SELECT k.id, k.email, k.name, k.profilbild, k.verifiziert_am, k.verifizierung_angefragt_am, k.vorname, k.nachname, k.geburtstag, k.land, k.plz, k.ort FROM automat_kaeufer k WHERE k.id = ?',
            [$id]
        );
    }

    public function abmelden(?string $token): void
    {
        if ($token !== null) {
            $this->db->ausfuehren('DELETE FROM automat_kaeufer_sitzungen WHERE token_hash = ?', [hash('sha256', $token)]);
        }
    }

    /** @return list<array<string,mixed>> eingeloeste Stuecke des Kontos */
    public function stuecke(int $kaeuferId): array
    {
        return $this->db->alle(
            'SELECT s.code, s.artikelnummer, s.eingeloest_am, s.ist_test, a.pseudonym
             FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             WHERE s.kaeufer_id = ? ORDER BY s.eingeloest_am DESC',
            [$kaeuferId]
        );
    }

    /**
     * Prueft einen Benutzernamen: 3 bis 24 Zeichen, Buchstaben, Ziffern, Punkt,
     * Unterstrich und Bindestrich, und er darf noch niemandem gehoeren.
     */
    public function benutzernamePruefen(string $name, ?int $ausserId = null): string
    {
        $name = trim($name);
        if (preg_match('/^[\p{L}\p{N}][\p{L}\p{N}._-]{2,23}$/u', $name) !== 1) {
            throw new AutomatFehler('Der Benutzername braucht 3 bis 24 Zeichen: Buchstaben, Ziffern, Punkt, Unterstrich oder Bindestrich.');
        }
        $belegt = $this->db->wert(
            'SELECT id FROM automat_kaeufer WHERE LOWER(name) = ? AND id <> ?',
            [mb_strtolower($name), $ausserId ?? 0]
        );
        // Shops und Konten teilen sich die Namen: Niemand nennt sich wie ein fremder Shop.
        $belegt ??= $this->db->wert(
            'SELECT id FROM automat_anbieterinnen WHERE (pseudonym = ? OR LOWER(pseudonym) = ?) AND (kaeufer_id IS NULL OR kaeufer_id <> ?)',
            [$name, mb_strtolower($name), $ausserId ?? 0]
        );
        if ($belegt !== null) {
            throw new AutomatFehler('Diesen Benutzernamen gibt es schon. Such dir einen anderen aus.');
        }

        return $name;
    }

    /** Der Benutzername ist das, was andere sehen. */
    public function nameSetzen(int $kaeuferId, string $name): void
    {
        if ((new Verbund($this->db))->hatShop($kaeuferId)) {
            throw new AutomatFehler('Dein Name kommt aus deinem Shop. Dort ändert ihn das Team für dich.');
        }
        $this->db->ausfuehren('UPDATE automat_kaeufer SET name = ? WHERE id = ?', [$this->benutzernamePruefen($name, $kaeuferId), $kaeuferId]);
    }

    /**
     * Setzt Tag, Monat und Jahr aus dem Formular zu einem Datum zusammen.
     * Alles leer heisst: kein Geburtstag. Halb ausgefuellt faellt bei der Pruefung durch.
     */
    public static function geburtstagAus(string $tag, string $monat, string $jahr, string $sonst = ''): string
    {
        [$tag, $monat, $jahr] = [trim($tag), trim($monat), trim($jahr)];
        if ($tag === '' && $monat === '' && $jahr === '') {
            return trim($sonst);
        }
        if (!ctype_digit($tag) || !ctype_digit($monat) || !ctype_digit($jahr)) {
            return 'unvollstaendig';
        }

        return sprintf('%04d-%02d-%02d', (int) $jahr, (int) $monat, (int) $tag);
    }

    /**
     * Das ganze Profil. Vor- und Nachname sieht nur das Team, fuer die
     * Verifizierung. Alles ausser dem Benutzernamen ist freiwillig.
     *
     * @param array<string,mixed> $daten benutzername, vorname, nachname, geburtstag, land, plz, ort
     */
    public function profilAendern(int $kaeuferId, array $daten, ?Postleitzahlen $orte = null, ?string $heute = null): void
    {
        // Mit Shop steht der Name fest: Er kommt von dort.
        $name = (new Verbund($this->db))->hatShop($kaeuferId)
            ? (string) $this->db->wert('SELECT name FROM automat_kaeufer WHERE id = ?', [$kaeuferId])
            : $this->benutzernamePruefen((string) ($daten['benutzername'] ?? ''), $kaeuferId);
        $zeile = static fn (string $k): ?string => (($w = mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) ($daten[$k] ?? ''))), 0, 60)) === '' ? null : $w);

        $geburtstag = trim((string) ($daten['geburtstag'] ?? ''));
        if ($geburtstag === '') {
            $geburtstag = null;
        } else {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $geburtstag);
            if ($d === false || $d->format('Y-m-d') !== $geburtstag) {
                throw new AutomatFehler($geburtstag === 'unvollstaendig'
                    ? 'Bitte gib deinen Geburtstag vollständig an: Tag, Monat und Jahr.'
                    : 'Diesen Tag gibt es nicht. Schau noch einmal auf deinen Geburtstag.');
            }
            $alter = $d->diff(new \DateTimeImmutable($heute ?? gmdate('Y-m-d')))->y;
            if ($d > new \DateTimeImmutable($heute ?? gmdate('Y-m-d')) || $alter < 18 || $alter > 120) {
                throw new AutomatFehler('MeinSlip ist nur für Volljährige. Der Geburtstag passt dazu nicht.');
            }
        }

        $ort = ['land' => null, 'plz' => null, 'ort' => null];
        $plz = trim((string) ($daten['plz'] ?? ''));
        if ($plz !== '') {
            $land = strtoupper(trim((string) ($daten['land'] ?? 'DE')));
            $land = in_array($land, Postleitzahlen::LAENDER, true) ? $land : 'DE';
            $treffer = ($orte ?? new Postleitzahlen())->zuPlz($plz, $land);
            if ($treffer === []) {
                throw new AutomatFehler('Diese Postleitzahl kennen wir für das gewählte Land nicht.');
            }
            $wahl = $treffer[0];
            foreach ($treffer as $t) {
                if ($t['ort'] === trim((string) ($daten['ort'] ?? ''))) {
                    $wahl = $t;
                }
            }
            $ort = ['land' => $wahl['land'], 'plz' => $wahl['plz'], 'ort' => $wahl['ort']];
        }

        $this->db->ausfuehren(
            'UPDATE automat_kaeufer SET name = ?, vorname = ?, nachname = ?, geburtstag = ?, land = ?, plz = ?, ort = ? WHERE id = ?',
            [$name, $zeile('vorname'), $zeile('nachname'), $geburtstag, $ort['land'], $ort['plz'], $ort['ort'], $kaeuferId]
        );
    }

    public function anzahl(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_kaeufer');
    }
}
