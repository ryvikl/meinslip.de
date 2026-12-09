<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Kommentare unter Beitraegen. Schreiben duerfen Kaeufer mit Benutzernamen
 * und die Anbieterin unter ihren eigenen Beitraegen. Loeschen darf, wer
 * geschrieben hat, und die Anbieterin, der der Beitrag gehoert.
 */
final class Kommentare
{
    public const MAX_ZEICHEN = 500;
    public const MAX_JE_STUNDE = 30;

    public function __construct(private readonly Database $db)
    {
    }

    public function schreiben(int $beitragId, ?int $kaeuferId, ?int $anbieterinId, string $text): int
    {
        $beitrag = $this->db->eine('SELECT id, anbieterin_id FROM automat_beitraege WHERE id = ?', [$beitragId])
            ?? throw new AutomatFehler('Diesen Beitrag gibt es nicht mehr.');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            throw new AutomatFehler('Der Kommentar ist leer.');
        }
        if (mb_strlen($text) > self::MAX_ZEICHEN) {
            throw new AutomatFehler('Der Kommentar ist zu lang (höchstens ' . self::MAX_ZEICHEN . ' Zeichen).');
        }

        if ($anbieterinId !== null) {
            if ((int) $beitrag['anbieterin_id'] !== $anbieterinId) {
                throw new AutomatFehler('Als Anbieterin kommentierst du nur unter deinen eigenen Beiträgen.');
            }
            $kaeuferId = null;
            $spalte = 'anbieterin_id';
            $wer = $anbieterinId;
        } elseif ($kaeuferId !== null) {
            $name = $this->db->wert('SELECT name FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
            if (trim((string) $name) === '') {
                throw new AutomatFehler('Gib dir zuerst einen Benutzernamen.');
            }
            if ((new Blockaden($this->db))->zwischen($kaeuferId, (int) $beitrag['anbieterin_id'])) {
                throw new AutomatFehler('Hier kannst du nicht kommentieren.');
            }
            $spalte = 'kaeufer_id';
            $wer = $kaeuferId;
        } else {
            throw new AutomatFehler('Bitte melde dich an.');
        }

        $zuletzt = (int) $this->db->wert(
            "SELECT COUNT(*) FROM automat_kommentare WHERE {$spalte} = ? AND angelegt_am > ?",
            [$wer, gmdate('Y-m-d H:i:s', time() - 3600)]
        );
        if ($zuletzt >= self::MAX_JE_STUNDE) {
            throw new AutomatFehler('Zu viele Kommentare in kurzer Zeit. Bitte warte etwas.');
        }

        return $this->db->einfuegen('automat_kommentare', [
            'beitrag_id' => $beitragId, 'kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId,
            'text' => $text, 'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @return bool ob geloescht wurde */
    public function loeschen(int $id, ?int $kaeuferId, ?int $anbieterinId): bool
    {
        $k = $this->db->eine(
            'SELECT c.*, b.anbieterin_id AS besitzerin FROM automat_kommentare c JOIN automat_beitraege b ON b.id = c.beitrag_id WHERE c.id = ?',
            [$id]
        );
        if ($k === null) {
            return false;
        }
        $darf = ($kaeuferId !== null && (int) ($k['kaeufer_id'] ?? 0) === $kaeuferId)
            || ($anbieterinId !== null && (int) $k['besitzerin'] === $anbieterinId);
        if ($darf) {
            $this->db->ausfuehren('DELETE FROM automat_kommentare WHERE id = ?', [$id]);
        }

        return $darf;
    }

    /** @return list<array<string,mixed>> aelteste zuerst */
    public function zuBeitrag(int $beitragId, int $grenze = 200): array
    {
        return $this->db->alle(
            'SELECT c.id, c.text, c.angelegt_am, c.kaeufer_id, c.anbieterin_id,
                    k.name AS kaeufer_name, k.profilbild AS kaeufer_bild, k.verifiziert_am AS kaeufer_verifiziert,
                    a.pseudonym, a.shop_slug, a.profilbild AS shop_bild, a.verifiziert_am AS shop_verifiziert
             FROM automat_kommentare c
             LEFT JOIN automat_kaeufer k ON k.id = c.kaeufer_id
             LEFT JOIN automat_anbieterinnen a ON a.id = c.anbieterin_id
             WHERE c.beitrag_id = ? ORDER BY c.id ASC LIMIT ' . $grenze,
            [$beitragId]
        );
    }
}
