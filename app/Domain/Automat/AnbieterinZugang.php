<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Login fuer Anbieterinnen.
 *
 * Es gibt keine offene Registrierung: Der Admin legt die Anbieterin an und
 * erzeugt einen Einladungslink. Darueber setzt sie ihr Passwort. Gespeichert
 * werden nur Hashes von Passwort, Einladung und Sitzungstoken.
 */
final class AnbieterinZugang
{
    public const SITZUNG_TAGE = 30;
    public const EINLADUNG_TAGE = 7;
    private const SPERRE_VERSUCHE = 8;
    private const SPERRE_MINUTEN = 15;
    private const LEERER_HASH = '$2y$10$c6pLkmAwfWl2Dtg4n52v8uxjdf4N5jzu4KG9Kudc7l8DDUKV72pWm';

    public function __construct(private readonly Database $db)
    {
    }

    /** Setzt die Login-E-Mail und liefert ein neues Einladungstoken. */
    public function einladen(int $anbieterinId, string $email): string
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new AutomatFehler('Bitte eine gültige E-Mail-Adresse für den Login angeben.');
        }
        $anbieterin = $this->db->eine('SELECT * FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId])
            ?? throw new AutomatFehler('Anbieterin nicht gefunden.');
        if ($anbieterin['alter_status'] === Anbieterinnen::ALTER_ABGELEHNT) {
            throw new AutomatFehler('Abgelehnte Anbieterinnen bekommen keinen Zugang.');
        }
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE email = ? AND id <> ?', [$email, $anbieterinId]) > 0) {
            throw new AutomatFehler('Diese E-Mail-Adresse nutzt schon eine andere Anbieterin.');
        }

        $token = bin2hex(random_bytes(24));
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET email = ?, einladung_hash = ?, einladung_bis = ? WHERE id = ?',
            [$email, hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + self::EINLADUNG_TAGE * 86400), $anbieterinId]
        );
        if ($email !== strtolower(trim((string) ($anbieterin['email'] ?? '')))) {
            (new Verbund($this->db))->emailUebernehmen($anbieterinId, $email);
        }

        return $token;
    }

    /** @return array<string,mixed>|null */
    public function einladung(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }

        return $this->db->eine(
            'SELECT * FROM automat_anbieterinnen WHERE einladung_hash = ? AND einladung_bis > ? AND alter_status <> ?',
            [hash('sha256', $token), Zeit::jetzt(), Anbieterinnen::ALTER_ABGELEHNT]
        );
    }

    /** Loest die Einladung ein und liefert die ID der Anbieterin. */
    public function passwortSetzen(string $token, string $passwort, string $wiederholung): int
    {
        $anbieterin = $this->einladung($token) ?? throw new AutomatFehler('Der Link ist abgelaufen oder wurde schon benutzt.');
        self::passwortPruefen($passwort, $wiederholung);
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET passwort_hash = ?, einladung_hash = NULL, einladung_bis = NULL WHERE id = ?',
            [password_hash($passwort, PASSWORD_DEFAULT), (int) $anbieterin['id']]
        );
        $this->db->ausfuehren('DELETE FROM automat_anbieterin_sitzungen WHERE anbieterin_id = ?', [(int) $anbieterin['id']]);
        // Ein Konto fuer alles: Der Shop bekommt sein Kaeuferkonto, mit demselben Passwort.
        $verbund = new Verbund($this->db);
        $verbund->verbinden((int) $anbieterin['id']);
        $verbund->passwortUebernehmen((int) $anbieterin['id']);

        return (int) $anbieterin['id'];
    }

    public function anmelden(string $email, string $passwort, string $quelle): int
    {
        $quelleHash = hash('sha256', 'anbieterin|' . $quelle);
        $grenze = gmdate('Y-m-d H:i:s', time() - self::SPERRE_MINUTEN * 60);
        $versuche = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_anmeldeversuche WHERE quelle_hash = ? AND angelegt_am >= ?',
            [$quelleHash, $grenze]
        );
        if ($versuche >= self::SPERRE_VERSUCHE) {
            throw new AutomatFehler('Zu viele Fehlversuche. Bitte warte 15 Minuten.');
        }

        $email = strtolower(trim($email));
        $konto = $email === '' ? null : $this->db->eine('SELECT * FROM automat_anbieterinnen WHERE email = ?', [$email]);
        $hash = (string) ($konto['passwort_hash'] ?? '');
        if (!password_verify($passwort, $hash !== '' ? $hash : self::LEERER_HASH) || $konto === null || $hash === '') {
            $this->db->einfuegen('automat_anmeldeversuche', ['quelle_hash' => $quelleHash, 'angelegt_am' => Zeit::jetzt()]);
            throw new AutomatFehler('E-Mail oder Passwort stimmen nicht.');
        }
        if ($konto['alter_status'] === Anbieterinnen::ALTER_ABGELEHNT) {
            throw new AutomatFehler('Dein Zugang ist gesperrt.');
        }
        $this->db->ausfuehren('DELETE FROM automat_anmeldeversuche WHERE quelle_hash = ?', [$quelleHash]);

        return (int) $konto['id'];
    }

    public function sitzungStarten(int $anbieterinId): string
    {
        $this->db->ausfuehren('DELETE FROM automat_anbieterin_sitzungen WHERE laeuft_ab_am < ?', [Zeit::jetzt()]);
        $token = bin2hex(random_bytes(32));
        $this->db->einfuegen('automat_anbieterin_sitzungen', [
            'anbieterin_id' => $anbieterinId,
            'token_hash' => hash('sha256', $token),
            'laeuft_ab_am' => gmdate('Y-m-d H:i:s', time() + self::SITZUNG_TAGE * 86400),
            'angelegt_am' => Zeit::jetzt(),
        ]);
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET zuletzt_angemeldet_am = ? WHERE id = ?', [Zeit::jetzt(), $anbieterinId]);

        return $token;
    }

    /** @return array<string,mixed>|null */
    public function sitzung(?string $token): ?array
    {
        if ($token === null || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $this->db->eine(
            'SELECT a.* FROM automat_anbieterin_sitzungen s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             WHERE s.token_hash = ? AND s.laeuft_ab_am > ? AND a.alter_status <> ? AND a.passwort_hash IS NOT NULL',
            [hash('sha256', $token), Zeit::jetzt(), Anbieterinnen::ALTER_ABGELEHNT]
        );
    }

    public function abmelden(?string $token): void
    {
        if ($token !== null) {
            $this->db->ausfuehren('DELETE FROM automat_anbieterin_sitzungen WHERE token_hash = ?', [hash('sha256', $token)]);
        }
    }

    public function passwortAendern(int $id, string $alt, string $neu, string $wiederholung): void
    {
        $hash = (string) $this->db->wert('SELECT passwort_hash FROM automat_anbieterinnen WHERE id = ?', [$id]);
        if ($hash === '' || !password_verify($alt, $hash)) {
            throw new AutomatFehler('Das bisherige Passwort stimmt nicht.');
        }
        self::passwortPruefen($neu, $wiederholung);
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET passwort_hash = ? WHERE id = ?', [password_hash($neu, PASSWORD_DEFAULT), $id]);
        $this->db->ausfuehren('DELETE FROM automat_anbieterin_sitzungen WHERE anbieterin_id = ?', [$id]);
        (new Verbund($this->db))->passwortUebernehmen($id);
    }

    /** Admin entzieht den Zugang: Passwort, Einladung und Sitzungen weg. */
    public function sperren(int $id): void
    {
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET passwort_hash = NULL, einladung_hash = NULL, einladung_bis = NULL WHERE id = ?',
            [$id]
        );
        $this->db->ausfuehren('DELETE FROM automat_anbieterin_sitzungen WHERE anbieterin_id = ?', [$id]);
    }

    private static function passwortPruefen(string $passwort, string $wiederholung): void
    {
        if (strlen($passwort) < 10) {
            throw new AutomatFehler('Das Passwort braucht mindestens 10 Zeichen.');
        }
        if ($passwort !== $wiederholung) {
            throw new AutomatFehler('Die beiden Passwörter stimmen nicht überein.');
        }
    }
}
