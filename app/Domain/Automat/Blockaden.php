<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Wer wen nicht mehr sehen will. Eine Blockade gilt in beide Richtungen:
 * kein Chat, kein Folgen, keine Kommentare, egal wer sie gesetzt hat.
 * Aufheben kann sie nur, wer sie gesetzt hat.
 */
final class Blockaden
{
    public const KAEUFER = 'kaeufer';
    public const ANBIETERIN = 'anbieterin';

    public function __construct(private readonly Database $db)
    {
    }

    public function setzen(string $von, int $kaeuferId, int $anbieterinId): void
    {
        self::seite($von);
        if (!$this->gesetzt($von, $kaeuferId, $anbieterinId)) {
            $this->db->einfuegen('automat_blockaden', [
                'kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId, 'von' => $von, 'angelegt_am' => Zeit::jetzt(),
            ]);
        }
        $this->db->ausfuehren('DELETE FROM automat_folgen WHERE kaeufer_id = ? AND anbieterin_id = ?', [$kaeuferId, $anbieterinId]);
    }

    public function aufheben(string $von, int $kaeuferId, int $anbieterinId): void
    {
        self::seite($von);
        $this->db->ausfuehren('DELETE FROM automat_blockaden WHERE kaeufer_id = ? AND anbieterin_id = ? AND von = ?', [$kaeuferId, $anbieterinId, $von]);
    }

    public function gesetzt(string $von, int $kaeuferId, int $anbieterinId): bool
    {
        return $this->db->wert('SELECT id FROM automat_blockaden WHERE kaeufer_id = ? AND anbieterin_id = ? AND von = ?', [$kaeuferId, $anbieterinId, $von]) !== null;
    }

    /** Egal von welcher Seite. */
    public function zwischen(int $kaeuferId, int $anbieterinId): bool
    {
        return $this->db->wert('SELECT id FROM automat_blockaden WHERE kaeufer_id = ? AND anbieterin_id = ?', [$kaeuferId, $anbieterinId]) !== null;
    }

    /** Shops, die ein Kaeufer blockiert hat. @return list<array<string,mixed>> */
    public function vonKaeufer(int $kaeuferId): array
    {
        return $this->db->alle(
            "SELECT a.id, a.pseudonym, a.shop_slug FROM automat_blockaden b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE b.kaeufer_id = ? AND b.von = 'kaeufer' ORDER BY b.id DESC",
            [$kaeuferId]
        );
    }

    /** Kaeufer, die eine Anbieterin blockiert hat. @return list<array<string,mixed>> */
    public function vonAnbieterin(int $anbieterinId): array
    {
        return $this->db->alle(
            "SELECT k.id, k.name FROM automat_blockaden b JOIN automat_kaeufer k ON k.id = b.kaeufer_id
             WHERE b.anbieterin_id = ? AND b.von = 'anbieterin' ORDER BY b.id DESC",
            [$anbieterinId]
        );
    }

    private static function seite(string $von): void
    {
        if (!in_array($von, [self::KAEUFER, self::ANBIETERIN], true)) {
            throw new AutomatFehler('Unbekannte Seite.');
        }
    }
}
