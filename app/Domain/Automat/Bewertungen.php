<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Bewertungen nur nach einem echten Geschaeft: ein verkaufter Artikel, den
 * der Kaeufer angefragt hat, oder ein erledigter Wunsch. Je Geschaeft eine.
 */
final class Bewertungen
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Was ein Kaeufer bei dieser Anbieterin noch bewerten darf.
     *
     * @return list<array{art:string,id:int,titel:string}>
     */
    public function offen(int $kaeuferId, int $anbieterinId): array
    {
        $liste = [];
        foreach ($this->db->alle(
            "SELECT DISTINCT r.id, r.titel FROM automat_chat_nachrichten n
             JOIN automat_unterhaltungen u ON u.id = n.unterhaltung_id
             JOIN automat_artikel r ON r.id = n.artikel_id
             WHERE u.kaeufer_id = ? AND u.anbieterin_id = ? AND n.ist_kaufanfrage = 1 AND r.status = 'verkauft'
               AND r.id NOT IN (SELECT artikel_id FROM automat_bewertungen WHERE kaeufer_id = ? AND artikel_id IS NOT NULL)
             ORDER BY r.id DESC",
            [$kaeuferId, $anbieterinId, $kaeuferId]
        ) as $z) {
            $liste[] = ['art' => 'artikel', 'id' => (int) $z['id'], 'titel' => (string) $z['titel']];
        }
        foreach ($this->db->alle(
            "SELECT w.id, w.text FROM automat_wuensche w
             WHERE w.kaeufer_id = ? AND w.anbieterin_id = ? AND w.status = 'erledigt'
               AND w.id NOT IN (SELECT wunsch_id FROM automat_bewertungen WHERE kaeufer_id = ? AND wunsch_id IS NOT NULL)
             ORDER BY w.id DESC",
            [$kaeuferId, $anbieterinId, $kaeuferId]
        ) as $z) {
            $liste[] = ['art' => 'wunsch', 'id' => (int) $z['id'], 'titel' => mb_substr((string) $z['text'], 0, 60)];
        }

        return $liste;
    }

    public function abgeben(int $kaeuferId, int $anbieterinId, string $art, int $id, int $sterne, string $text = ''): int
    {
        if ($sterne < 1 || $sterne > 5) {
            throw new AutomatFehler('Bitte vergib einen bis fünf Sterne.');
        }
        $darf = false;
        foreach ($this->offen($kaeuferId, $anbieterinId) as $o) {
            $darf = $darf || ($o['art'] === $art && $o['id'] === $id);
        }
        if (!$darf) {
            throw new AutomatFehler('Bewerten kannst du erst nach einem abgeschlossenen Kauf, und nur einmal.');
        }
        $text = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, 500);

        return $this->db->einfuegen('automat_bewertungen', [
            'kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId,
            'artikel_id' => $art === 'artikel' ? $id : null, 'wunsch_id' => $art === 'wunsch' ? $id : null,
            'sterne' => $sterne, 'text' => $text === '' ? null : $text, 'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @return array{anzahl:int,schnitt:float} */
    public function schnitt(int $anbieterinId): array
    {
        $z = $this->db->eine('SELECT COUNT(*) AS anzahl, AVG(sterne) AS schnitt FROM automat_bewertungen WHERE anbieterin_id = ?', [$anbieterinId]);

        return ['anzahl' => (int) ($z['anzahl'] ?? 0), 'schnitt' => round((float) ($z['schnitt'] ?? 0), 1)];
    }

    /** @return list<array<string,mixed>> neueste zuerst */
    public function fuer(int $anbieterinId, int $grenze = 50): array
    {
        return $this->db->alle(
            'SELECT b.id, b.sterne, b.text, b.angelegt_am, b.wunsch_id, k.name, k.verifiziert_am
             FROM automat_bewertungen b JOIN automat_kaeufer k ON k.id = b.kaeufer_id
             WHERE b.anbieterin_id = ? ORDER BY b.id DESC LIMIT ' . $grenze,
            [$anbieterinId]
        );
    }

    public function loeschen(int $id): void
    {
        $this->db->ausfuehren('DELETE FROM automat_bewertungen WHERE id = ?', [$id]);
    }
}
