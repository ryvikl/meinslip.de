<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Wer welchen Automaten befuellt. Ein Mitarbeiter ist ein gewoehnliches
 * Konto, das der Admin einem oder mehreren Standorten zuweist. Er darf fuer
 * diese Standorte den Eingang bestaetigen und Stuecke einlegen, mehr nicht.
 */
final class Betreiber
{
    public function __construct(private readonly Database $db)
    {
    }

    public function zuweisen(int $standortId, string $email): void
    {
        $email = mb_strtolower(trim($email));
        $konto = $email === '' ? null : $this->db->eine('SELECT id FROM automat_kaeufer WHERE LOWER(email) = ?', [$email]);
        if ($konto === null) {
            throw new AutomatFehler('Zu dieser E-Mail gibt es kein Konto. Die Person muss sich erst registrieren.');
        }
        if ($this->db->wert('SELECT COUNT(*) FROM automat_standorte WHERE id = ?', [$standortId]) == 0) {
            throw new AutomatFehler('Unbekannter Automat.');
        }
        if ($this->darf((int) $konto['id'], $standortId)) {
            return;
        }
        $this->db->einfuegen('automat_betreiber', ['standort_id' => $standortId, 'kaeufer_id' => (int) $konto['id'], 'angelegt_am' => Zeit::jetzt()]);
    }

    public function entfernen(int $standortId, int $kaeuferId): void
    {
        $this->db->ausfuehren('DELETE FROM automat_betreiber WHERE standort_id = ? AND kaeufer_id = ?', [$standortId, $kaeuferId]);
    }

    /** @return list<array<string,mixed>> */
    public function vonStandort(int $standortId): array
    {
        return $this->db->alle(
            'SELECT k.id, k.email, k.name FROM automat_betreiber b JOIN automat_kaeufer k ON k.id = b.kaeufer_id WHERE b.standort_id = ? ORDER BY k.email ASC',
            [$standortId]
        );
    }

    /** @return list<int> Standorte, die dieses Konto befuellt. */
    public function standorteVon(int $kaeuferId): array
    {
        return array_map(
            static fn (array $z): int => (int) $z['standort_id'],
            $this->db->alle('SELECT standort_id FROM automat_betreiber WHERE kaeufer_id = ? ORDER BY standort_id ASC', [$kaeuferId])
        );
    }

    public function darf(int $kaeuferId, int $standortId): bool
    {
        return in_array($standortId, $this->standorteVon($kaeuferId), true);
    }
}
