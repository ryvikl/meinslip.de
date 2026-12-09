<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/** Interesse von Kaeufern ("Mehr von ...", "Persoenliche Antwort") und Bewerbungen. */
final class Anfragen
{
    public const MEHR = 'mehr';
    public const ANTWORT = 'antwort';

    public const ARTEN = [
        self::MEHR => 'Mehr von ihr',
        self::ANTWORT => 'Persönliche Antwort',
    ];

    /** Mehr nimmt ein einzelnes Stueck nicht an, sonst wird es Spam. */
    private const HOECHSTENS_JE_STUECK = 5;

    public function __construct(private readonly Database $db)
    {
    }

    /** Liefert true, wenn die Anfrage neu erfasst wurde. */
    public function erfassen(int $stueckId, string $art, string $nachricht = '', string $kontakt = '', ?int $kaeuferId = null): bool
    {
        if (!array_key_exists($art, self::ARTEN)) {
            throw new AutomatFehler('Unbekannte Anfrage.');
        }

        if ($art === self::MEHR) {
            $vorhanden = $this->db->wert(
                'SELECT COUNT(*) FROM automat_anfragen WHERE stueck_id = ? AND art = ?',
                [$stueckId, self::MEHR]
            );
            if ((int) $vorhanden > 0) {
                return false;
            }
        }

        $gesamt = (int) $this->db->wert('SELECT COUNT(*) FROM automat_anfragen WHERE stueck_id = ?', [$stueckId]);
        if ($gesamt >= self::HOECHSTENS_JE_STUECK) {
            throw new AutomatFehler('Zu diesem Stück liegen schon genug Anfragen vor. Wir melden uns.');
        }

        $kontakt = trim($kontakt);
        if (mb_strlen($kontakt) > 190) {
            throw new AutomatFehler('Die Kontaktangabe ist zu lang.');
        }

        $this->db->einfuegen('automat_anfragen', [
            'stueck_id' => $stueckId,
            'art' => $art,
            'nachricht' => mb_substr(trim($nachricht), 0, 1000),
            'kontakt' => $kontakt === '' ? null : $kontakt,
            'erledigt' => 0,
            'kaeufer_id' => $kaeuferId,
            'angelegt_am' => Zeit::jetzt(),
        ]);

        return true;
    }

    /** @return list<array<string,mixed>> */
    public function alle(?int $stueckId = null): array
    {
        $sql = 'SELECT q.*, s.artikelnummer, s.ist_test, a.pseudonym, k.email AS konto_email FROM automat_anfragen q
                JOIN automat_stuecke s ON s.id = q.stueck_id
                LEFT JOIN automat_kaeufer k ON k.id = q.kaeufer_id
                JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id';
        $werte = [];
        if ($stueckId !== null) {
            $sql .= ' WHERE q.stueck_id = ?';
            $werte[] = $stueckId;
        }

        return $this->db->alle($sql . ' ORDER BY q.erledigt ASC, q.id DESC', $werte);
    }

    public function erledigt(int $id, bool $erledigt): void
    {
        $this->db->ausfuehren('UPDATE automat_anfragen SET erledigt = ? WHERE id = ?', [$erledigt ? 1 : 0, $id]);
    }

    public function offen(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_anfragen WHERE erledigt = 0');
    }

    // --- Bewerbungen ------------------------------------------------------

    public function bewerbungErfassen(string $pseudonym, string $kontakt, string $stadt, string $nachricht): void
    {
        $pseudonym = trim($pseudonym);
        $kontakt = trim($kontakt);
        if ($pseudonym === '' || mb_strlen($pseudonym) > 60) {
            throw new AutomatFehler('Bitte gib einen Namen oder ein Pseudonym an.');
        }
        if ($kontakt === '' || mb_strlen($kontakt) > 190) {
            throw new AutomatFehler('Bitte gib an, wie wir dich erreichen können.');
        }

        $heute = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_bewerbungen WHERE angelegt_am >= ?',
            [gmdate('Y-m-d H:i:s', time() - 3600)]
        );
        if ($heute >= 30) {
            throw new AutomatFehler('Gerade gehen sehr viele Anfragen ein. Bitte versuch es später noch einmal.');
        }

        $this->db->einfuegen('automat_bewerbungen', [
            'pseudonym' => $pseudonym,
            'kontakt' => $kontakt,
            'stadt' => mb_substr(trim($stadt), 0, 120) ?: null,
            'nachricht' => mb_substr(trim($nachricht), 0, 2000),
            'erledigt' => 0,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function bewerbungen(): array
    {
        return $this->db->alle('SELECT * FROM automat_bewerbungen ORDER BY erledigt ASC, id DESC');
    }

    public function bewerbungErledigt(int $id, bool $erledigt): void
    {
        $this->db->ausfuehren('UPDATE automat_bewerbungen SET erledigt = ? WHERE id = ?', [$erledigt ? 1 : 0, $id]);
    }

    public function bewerbungenOffen(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_bewerbungen WHERE erledigt = 0');
    }
}
