<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Ein Konto fuer alles. Zu jedem Shop gehoert genau ein Kaeuferkonto: Wer
 * verkauft, folgt, kommentiert und kauft mit derselben Anmeldung.
 *
 * Der Shop gibt dabei vor, was andere sehen: Name und Profilbild stehen im
 * Kaeuferkonto nur als Kopie, das Passwort ebenso.
 */
final class Verbund
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Der Shop zu diesem Konto, wenn es einen gibt und sein Zugang offen ist.
     *
     * @return array<string,mixed>|null
     */
    public function shopZu(int $kaeuferId): ?array
    {
        return $this->db->eine(
            'SELECT * FROM automat_anbieterinnen WHERE kaeufer_id = ? AND alter_status <> ? AND passwort_hash IS NOT NULL',
            [$kaeuferId, Anbieterinnen::ALTER_ABGELEHNT]
        );
    }

    /** Das Kaeuferkonto, das zu diesem Shop gehoert. */
    public function kontoZu(int $anbieterinId): ?int
    {
        $id = $this->db->wert('SELECT kaeufer_id FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);

        return $id === null ? null : (int) $id;
    }

    /** Gehoert der Shop diesem Konto? Sich selbst folgt, schreibt und bewertet niemand. */
    public function istEigenerShop(int $kaeuferId, int $anbieterinId): bool
    {
        return $this->kontoZu($anbieterinId) === $kaeuferId;
    }

    /** Traegt das Konto den Namen eines Shops? Dann aendert es ihn dort, nicht hier. */
    public function hatShop(int $kaeuferId): bool
    {
        return $this->db->wert('SELECT id FROM automat_anbieterinnen WHERE kaeufer_id = ?', [$kaeuferId]) !== null;
    }

    /**
     * Eroeffnet zu einem Kaeuferkonto den eigenen Shop. Er traegt den
     * Benutzernamen, die Anmeldung bleibt dieselbe. Sichtbar wird er erst,
     * wenn das Team die Volljaehrigkeit geprueft hat: Bis dahin steht er auf
     * „Pruefung offen“ und taucht nirgends auf.
     */
    public function eroeffnen(int $kaeuferId): int
    {
        $konto = $this->db->eine('SELECT id, email, name, passwort_hash, profilbild FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
        if ($konto === null) {
            throw new AutomatFehler('Dieses Konto gibt es nicht mehr.');
        }
        if ($this->hatShop($kaeuferId)) {
            throw new AutomatFehler('Zu diesem Konto gibt es schon einen Shop.');
        }
        $name = trim((string) ($konto['name'] ?? ''));
        if ($name === '') {
            throw new AutomatFehler('Such dir zuerst einen Benutzernamen aus. So heißt dann auch dein Shop.');
        }
        if ((string) ($konto['passwort_hash'] ?? '') === '') {
            throw new AutomatFehler('Leg zuerst ein Passwort für dein Konto fest.');
        }
        $email = strtolower(trim((string) $konto['email']));
        if ($this->db->wert('SELECT id FROM automat_anbieterinnen WHERE email = ?', [$email]) !== null) {
            throw new AutomatFehler('Zu deiner E-Mail-Adresse gibt es schon einen Shop-Zugang. Schreib uns kurz, dann verbinden wir beides.');
        }

        $id = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_OFFEN, 'aktiv' => 1]);
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET email = ?, passwort_hash = ?, profilbild = ?, kaeufer_id = ? WHERE id = ?',
            [$email, (string) $konto['passwort_hash'], $konto['profilbild'], $kaeuferId, $id]
        );
        $this->angleichen($id);

        return $id;
    }

    /** Shops, deren Volljaehrigkeit das Team noch pruefen muss. */
    public function offenePruefungen(): int
    {
        return (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_anbieterinnen WHERE aktiv = 1 AND ist_test = 0 AND alter_status = ?',
            [Anbieterinnen::ALTER_OFFEN]
        );
    }

    /**
     * Haengt den Shop an das Kaeuferkonto mit derselben E-Mail, oder legt eines
     * an. Es gilt danach das Passwort des Shops. Sitzungen, die es im
     * uebernommenen Konto schon gab, enden: Bei der Registrierung hat niemand
     * geprueft, wem die Adresse gehoert.
     */
    public function verbinden(int $anbieterinId): ?int
    {
        $shop = $this->db->eine('SELECT * FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);
        $email = strtolower(trim((string) ($shop['email'] ?? '')));
        if ($shop === null || $email === '' || ($shop['passwort_hash'] ?? null) === null) {
            return null;
        }
        if (($shop['kaeufer_id'] ?? null) !== null) {
            return (int) $shop['kaeufer_id'];
        }

        $konto = $this->db->eine('SELECT id, profilbild FROM automat_kaeufer WHERE email = ?', [$email]);
        if ($konto === null) {
            $kontoId = $this->db->einfuegen('automat_kaeufer', [
                'email' => $email,
                'passwort_hash' => (string) $shop['passwort_hash'],
                'volljaehrig_bestaetigt_am' => $shop['alter_geprueft_am'] ?? Zeit::jetzt(),
                'angelegt_am' => Zeit::jetzt(),
            ]);
        } else {
            $kontoId = (int) $konto['id'];
            if ($this->hatShop($kontoId)) {
                return null;
            }
            $this->db->ausfuehren('DELETE FROM automat_kaeufer_sitzungen WHERE kaeufer_id = ?', [$kontoId]);
            // Hat der Shop noch kein Bild, wandert das des Kontos hinueber.
            if ($shop['profilbild'] === null && $konto['profilbild'] !== null) {
                $this->db->ausfuehren('UPDATE automat_anbieterinnen SET profilbild = ? WHERE id = ?', [$konto['profilbild'], $anbieterinId]);
            }
        }
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET kaeufer_id = ? WHERE id = ?', [$kontoId, $anbieterinId]);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET passwort_hash = ? WHERE id = ?', [(string) $shop['passwort_hash'], $kontoId]);
        $this->angleichen($anbieterinId);

        return $kontoId;
    }

    /**
     * Schreibt Name, Bild und Haken des Shops ins Kaeuferkonto. Der Name gehoert
     * dem Shop: Traegt ihn ein anderes Konto, muss es sich einen neuen aussuchen.
     */
    public function angleichen(int $anbieterinId): void
    {
        $shop = $this->db->eine('SELECT kaeufer_id, pseudonym, profilbild, verifiziert_am FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);
        if ($shop === null || $shop['kaeufer_id'] === null) {
            return;
        }
        $kontoId = (int) $shop['kaeufer_id'];
        $name = mb_substr(trim((string) $shop['pseudonym']), 0, 40);
        $altesBild = $this->db->wert('SELECT profilbild FROM automat_kaeufer WHERE id = ?', [$kontoId]);

        $this->db->ausfuehren(
            'UPDATE automat_kaeufer SET name = NULL WHERE id <> ? AND (name = ? OR LOWER(name) = ?)',
            [$kontoId, $name, mb_strtolower($name)]
        );
        $this->db->ausfuehren(
            'UPDATE automat_kaeufer SET name = ?, profilbild = ?, verifiziert_am = ?, verifizierung_angefragt_am = NULL WHERE id = ?',
            [$name, $shop['profilbild'], $shop['verifiziert_am'], $kontoId]
        );

        if (is_string($altesBild) && $altesBild !== $shop['profilbild']) {
            Profil::dateiWeg($altesBild);
        }
    }

    /**
     * Neues Passwort im Shop gilt auch fuers Kaeuferkonto. Wer noch mit dem
     * alten angemeldet ist, fliegt raus.
     */
    public function passwortUebernehmen(int $anbieterinId): void
    {
        $shop = $this->db->eine('SELECT kaeufer_id, passwort_hash FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);
        if ($shop === null || $shop['kaeufer_id'] === null || $shop['passwort_hash'] === null) {
            return;
        }
        $this->db->ausfuehren('UPDATE automat_kaeufer SET passwort_hash = ? WHERE id = ?', [(string) $shop['passwort_hash'], (int) $shop['kaeufer_id']]);
        $this->db->ausfuehren('DELETE FROM automat_kaeufer_sitzungen WHERE kaeufer_id = ?', [(int) $shop['kaeufer_id']]);
    }

    /**
     * Neue Login-Adresse im Shop: Das Konto zieht mit. Gehoert die Adresse
     * schon einem anderen Konto, loest sich die Verbindung und entsteht mit
     * dem naechsten Passwort neu.
     */
    public function emailUebernehmen(int $anbieterinId, string $email): void
    {
        $kontoId = $this->kontoZu($anbieterinId);
        if ($kontoId === null) {
            return;
        }
        $belegt = $this->db->wert('SELECT id FROM automat_kaeufer WHERE email = ? AND id <> ?', [$email, $kontoId]);
        if ($belegt === null) {
            $this->db->ausfuehren('UPDATE automat_kaeufer SET email = ? WHERE id = ?', [$email, $kontoId]);

            return;
        }
        // Die Bilddatei gehoert dem Shop, das alte Konto verliert nur den Verweis.
        $this->db->ausfuehren('UPDATE automat_kaeufer SET profilbild = NULL WHERE id = ?', [$kontoId]);
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET kaeufer_id = NULL WHERE id = ?', [$anbieterinId]);
    }
}
