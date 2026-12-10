<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Ein Konto fuer alles: Zu jedem Shop gehoert genau ein Kaeuferkonto. Damit
 * kann, wer verkauft, mit derselben Anmeldung auch folgen, kommentieren,
 * schreiben und kaufen.
 *
 * Bestehende Shops mit Login bekommen ihr Konto hier: das mit derselben
 * E-Mail, sonst ein neues. Es gelten Passwort, Name, Bild und Haken des
 * Shops. Alte Sitzungen eines uebernommenen Kontos enden, weil niemand
 * geprueft hat, wem die Adresse dort gehoerte.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: ein Konto für Shop und Kaufen';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl('ALTER TABLE automat_anbieterinnen ADD COLUMN ' . $d->fremdschluessel('kaeufer_id', true));
        $db->ddl($d->index('automat_anbieterinnen', ['kaeufer_id'], true));

        $jetzt = gmdate('Y-m-d H:i:s');
        $shops = $db->alle("SELECT id, email, passwort_hash, pseudonym, profilbild, alter_geprueft_am, verifiziert_am FROM automat_anbieterinnen
                            WHERE email IS NOT NULL AND email <> '' AND passwort_hash IS NOT NULL ORDER BY id");
        foreach ($shops as $s) {
            $email = strtolower(trim((string) $s['email']));
            $name = mb_substr(trim((string) $s['pseudonym']), 0, 40);
            $konto = $db->eine('SELECT id, profilbild FROM automat_kaeufer WHERE email = ?', [$email]);

            if ($konto === null) {
                $kontoId = $db->einfuegen('automat_kaeufer', [
                    'email' => $email,
                    'passwort_hash' => (string) $s['passwort_hash'],
                    'volljaehrig_bestaetigt_am' => $s['alter_geprueft_am'] ?? $jetzt,
                    'angelegt_am' => $jetzt,
                ]);
                $bild = $s['profilbild'];
            } else {
                $kontoId = (int) $konto['id'];
                if ((int) $db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE kaeufer_id = ?', [$kontoId]) > 0) {
                    continue;
                }
                $db->ausfuehren('DELETE FROM automat_kaeufer_sitzungen WHERE kaeufer_id = ?', [$kontoId]);
                // Hat der Shop noch kein Bild, wandert das des Kontos hinueber.
                $bild = $s['profilbild'] ?? $konto['profilbild'];
                if ($s['profilbild'] === null && $bild !== null) {
                    $db->ausfuehren('UPDATE automat_anbieterinnen SET profilbild = ? WHERE id = ?', [$bild, (int) $s['id']]);
                }
            }

            // Der Name gehoert dem Shop. Wer ihn sonst traegt, sucht sich einen neuen aus.
            $db->ausfuehren('UPDATE automat_kaeufer SET name = NULL WHERE id <> ? AND (name = ? OR LOWER(name) = ?)', [$kontoId, $name, mb_strtolower($name)]);
            $db->ausfuehren(
                'UPDATE automat_kaeufer SET name = ?, passwort_hash = ?, profilbild = ?, verifiziert_am = ?, verifizierung_angefragt_am = NULL WHERE id = ?',
                [$name, (string) $s['passwort_hash'], $bild, $s['verifiziert_am'], $kontoId]
            );
            $db->ausfuehren('UPDATE automat_anbieterinnen SET kaeufer_id = ? WHERE id = ?', [$kontoId, (int) $s['id']]);
        }
    }
};
