<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Anmeldung fuer den Adminbereich. Eigenes Konto, unabhaengig vom Marktplatz.
 * In der Datenbank stehen nur Passwort-Hash und Hashes der Sitzungstoken.
 */
final class AdminZugang
{
    public const SITZUNG_STUNDEN = 12;
    private const SPERRE_VERSUCHE = 8;
    private const SPERRE_MINUTEN = 15;

    public function __construct(private readonly Database $db)
    {
    }

    public function anzahl(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_admins');
    }

    public function anlegen(string $email, string $passwort): int
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AutomatFehler('Bitte eine gültige E-Mail-Adresse angeben.');
        }
        self::passwortPruefen($passwort);
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_admins WHERE email = ?', [$email]) > 0) {
            throw new AutomatFehler('Für diese Adresse gibt es schon einen Zugang.');
        }

        return $this->db->einfuegen('automat_admins', [
            'email' => $email,
            'passwort_hash' => password_hash($passwort, PASSWORD_DEFAULT),
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    public function passwortAendern(int $adminId, string $alt, string $neu): void
    {
        $admin = $this->db->eine('SELECT * FROM automat_admins WHERE id = ?', [$adminId]);
        if ($admin === null || !password_verify($alt, (string) $admin['passwort_hash'])) {
            throw new AutomatFehler('Das bisherige Passwort stimmt nicht.');
        }
        self::passwortPruefen($neu);
        $this->db->ausfuehren(
            'UPDATE automat_admins SET passwort_hash = ? WHERE id = ?',
            [password_hash($neu, PASSWORD_DEFAULT), $adminId]
        );
        // Alle anderen Sitzungen beenden.
        $this->db->ausfuehren('DELETE FROM automat_sitzungen WHERE admin_id = ?', [$adminId]);
    }

    /** Liefert ein Sitzungstoken oder wirft bei falschen Daten bzw. Sperre. */
    public function anmelden(string $email, string $passwort, string $quelle): string
    {
        $quelleHash = hash('sha256', 'anmeldung|' . $quelle);
        $grenze = gmdate('Y-m-d H:i:s', time() - self::SPERRE_MINUTEN * 60);

        $versuche = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_anmeldeversuche WHERE quelle_hash = ? AND angelegt_am >= ?',
            [$quelleHash, $grenze]
        );
        if ($versuche >= self::SPERRE_VERSUCHE) {
            throw new AutomatFehler('Zu viele Fehlversuche. Bitte in 15 Minuten erneut versuchen.');
        }

        $admin = $this->db->eine('SELECT * FROM automat_admins WHERE email = ?', [strtolower(trim($email))]);
        // Ohne Konto trotzdem einen Hash pruefen: gleiche Antwortzeit, kein Hinweis auf vorhandene Adressen.
        $hash = $admin['passwort_hash'] ?? '$2y$10$c6pLkmAwfWl2Dtg4n52v8uxjdf4N5jzu4KG9Kudc7l8DDUKV72pWm';

        if (!password_verify($passwort, (string) $hash) || $admin === null) {
            $this->db->einfuegen('automat_anmeldeversuche', ['quelle_hash' => $quelleHash, 'angelegt_am' => Zeit::jetzt()]);
            throw new AutomatFehler('E-Mail oder Passwort stimmen nicht.');
        }

        $this->db->ausfuehren('DELETE FROM automat_anmeldeversuche WHERE quelle_hash = ? OR angelegt_am < ?', [$quelleHash, $grenze]);
        $this->db->ausfuehren('DELETE FROM automat_sitzungen WHERE laeuft_ab_am < ?', [Zeit::jetzt()]);

        $token = bin2hex(random_bytes(32));
        $this->db->einfuegen('automat_sitzungen', [
            'admin_id' => (int) $admin['id'],
            'token_hash' => hash('sha256', $token),
            'laeuft_ab_am' => gmdate('Y-m-d H:i:s', time() + self::SITZUNG_STUNDEN * 3600),
            'angelegt_am' => Zeit::jetzt(),
        ]);
        $this->db->ausfuehren('UPDATE automat_admins SET zuletzt_angemeldet_am = ? WHERE id = ?', [Zeit::jetzt(), (int) $admin['id']]);

        return $token;
    }

    /** @return array<string,mixed>|null */
    public function sitzung(?string $token): ?array
    {
        if ($token === null || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $this->db->eine(
            'SELECT a.id, a.email FROM automat_sitzungen s JOIN automat_admins a ON a.id = s.admin_id
             WHERE s.token_hash = ? AND s.laeuft_ab_am > ?',
            [hash('sha256', $token), Zeit::jetzt()]
        );
    }

    public function abmelden(?string $token): void
    {
        if ($token !== null) {
            $this->db->ausfuehren('DELETE FROM automat_sitzungen WHERE token_hash = ?', [hash('sha256', $token)]);
        }
    }

    private static function passwortPruefen(string $passwort): void
    {
        if (strlen($passwort) < 12) {
            throw new AutomatFehler('Das Passwort braucht mindestens 12 Zeichen.');
        }
    }
}
