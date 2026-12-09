<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Anmelden mit Einmalcode statt Passwort.
 *
 * Der Code ist sechsstellig, gilt eine Viertelstunde und genau einmal. Nach
 * fuenf falschen Eingaben ist er verbrannt. Ob es zu einer E-Mail ein Konto
 * gibt, verraet keine der Antworten nach aussen.
 */
final class Anmeldecodes
{
    public const GUELTIG_MINUTEN = 15;
    private const MAX_VERSUCHE = 5;
    private const MAX_JE_ADRESSE = 3;
    private const MAX_JE_QUELLE = 10;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Legt einen Code an, wenn es zu der Adresse ein Konto gibt.
     *
     * @return string|null der Code im Klartext, zum Verschicken. null, wenn es
     *         kein Konto gibt oder gerade zu viele Codes angefordert wurden.
     */
    public function anfordern(string $email, string $quelle, ?string $jetzt = null): ?string
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new AutomatFehler('Bitte gib eine gültige E-Mail-Adresse an.');
        }
        $jetzt ??= Zeit::jetzt();
        $grenze = gmdate('Y-m-d H:i:s', strtotime($jetzt . ' UTC') - self::GUELTIG_MINUTEN * 60);
        $quelleHash = hash('sha256', 'code-anfrage|' . $quelle);
        $jeQuelle = (int) $this->db->wert('SELECT COUNT(*) FROM automat_anmeldeversuche WHERE quelle_hash = ? AND angelegt_am >= ?', [$quelleHash, $grenze]);
        if ($jeQuelle >= self::MAX_JE_QUELLE) {
            throw new AutomatFehler('Zu viele Anfragen. Bitte warte 15 Minuten.');
        }
        $this->db->einfuegen('automat_anmeldeversuche', ['quelle_hash' => $quelleHash, 'angelegt_am' => $jetzt]);
        $this->db->ausfuehren('DELETE FROM automat_anmeldecodes WHERE laeuft_ab_am < ?', [$grenze]);

        if ($this->konto($email) === null) {
            return null;
        }
        $offen = (int) $this->db->wert('SELECT COUNT(*) FROM automat_anmeldecodes WHERE email = ? AND angelegt_am >= ?', [$email, $grenze]);
        if ($offen >= self::MAX_JE_ADRESSE) {
            return null;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->db->einfuegen('automat_anmeldecodes', [
            'email' => $email,
            'code_hash' => self::hash($email, $code),
            'versuche' => 0,
            'laeuft_ab_am' => gmdate('Y-m-d H:i:s', strtotime($jetzt . ' UTC') + self::GUELTIG_MINUTEN * 60),
            'angelegt_am' => $jetzt,
        ]);

        return $code;
    }

    /**
     * Prueft den Code und liefert das Konto dazu.
     *
     * @return array{kaeufer:?int,anbieterin:?int}
     */
    public function einloesen(string $email, string $code, ?string $jetzt = null): array
    {
        $email = strtolower(trim($email));
        $code = preg_replace('~\D~', '', $code) ?? '';
        $jetzt ??= Zeit::jetzt();
        $fehler = new AutomatFehler('Der Code stimmt nicht oder ist abgelaufen. Fordere einfach einen neuen an.');

        $offene = $this->db->alle(
            'SELECT * FROM automat_anmeldecodes WHERE email = ? AND benutzt_am IS NULL AND laeuft_ab_am > ? AND versuche < ? ORDER BY id DESC',
            [$email, $jetzt, self::MAX_VERSUCHE]
        );
        if ($offene === [] || strlen($code) !== 6) {
            throw $fehler;
        }
        $treffer = null;
        foreach ($offene as $zeile) {
            if (hash_equals((string) $zeile['code_hash'], self::hash($email, $code))) {
                $treffer = $zeile;
                break;
            }
        }
        if ($treffer === null) {
            $this->db->ausfuehren('UPDATE automat_anmeldecodes SET versuche = versuche + 1 WHERE email = ? AND benutzt_am IS NULL', [$email]);
            throw $fehler;
        }
        $konto = $this->konto($email);
        if ($konto === null) {
            throw $fehler;
        }
        // Alle offenen Codes der Adresse sind damit erledigt, nicht nur dieser.
        $this->db->ausfuehren('UPDATE automat_anmeldecodes SET benutzt_am = ? WHERE email = ? AND benutzt_am IS NULL', [$jetzt, $email]);

        return $konto;
    }

    /**
     * Konten zu einer Adresse. Eine Person kann Kaeufer und Anbieterin zugleich sein.
     *
     * @return array{kaeufer:?int,anbieterin:?int}|null
     */
    public function konto(string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }
        $kaeufer = $this->db->wert('SELECT id FROM automat_kaeufer WHERE email = ?', [$email]);
        $anbieterin = $this->db->wert(
            "SELECT id FROM automat_anbieterinnen WHERE email = ? AND passwort_hash IS NOT NULL AND passwort_hash <> '' AND alter_status <> ?",
            [$email, Anbieterinnen::ALTER_ABGELEHNT]
        );
        $k = is_numeric($kaeufer) ? (int) $kaeufer : null;
        $a = is_numeric($anbieterin) ? (int) $anbieterin : null;

        return $k === null && $a === null ? null : ['kaeufer' => $k, 'anbieterin' => $a];
    }

    private static function hash(string $email, string $code): string
    {
        return hash('sha256', $email . '|' . $code);
    }
}
