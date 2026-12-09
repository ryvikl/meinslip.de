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

    public function registrieren(string $email, string $passwort, bool $volljaehrig): int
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

        return $this->db->einfuegen('automat_kaeufer', [
            'email' => $email,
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
            'SELECT k.id, k.email, k.name, k.profilbild, k.verifiziert_am, k.verifizierung_angefragt_am FROM automat_kaeufer_sitzungen s JOIN automat_kaeufer k ON k.id = s.kaeufer_id
             WHERE s.token_hash = ? AND s.laeuft_ab_am > ?',
            [hash('sha256', $token), Zeit::jetzt()]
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

    /** Anzeigename im Chat. Leer heisst: "Käufer #123". */
    public function nameSetzen(int $kaeuferId, string $name): void
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $name));
        if ($name !== '' && (mb_strlen($name) < 2 || mb_strlen($name) > 40)) {
            throw new AutomatFehler('Der Name braucht 2 bis 40 Zeichen.');
        }
        if (str_contains($name, '@') || preg_match('#https?://|www\.#i', $name)) {
            throw new AutomatFehler('Bitte keine E-Mail-Adresse oder Links im Namen.');
        }
        $this->db->ausfuehren('UPDATE automat_kaeufer SET name = ? WHERE id = ?', [$name === '' ? null : $name, $kaeuferId]);
    }

    public function anzahl(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_kaeufer');
    }
}
