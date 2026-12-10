<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Wunschbestellung: Ein Kaeufer beschreibt, was er sich wuenscht. Die
 * Anbieterin nimmt mit einem Preis an oder lehnt ab. Alles Weitere laeuft
 * im Chat, dort steht jeder Schritt als Nachricht.
 */
final class Wuensche
{
    public const OFFEN = 'offen';
    public const ANGENOMMEN = 'angenommen';
    public const ABGELEHNT = 'abgelehnt';
    public const ERLEDIGT = 'erledigt';
    public const ZURUECKGEZOGEN = 'zurueckgezogen';
    public const TRAGEDAUER = ['egal', '1 Tag', '2 Tage', '3 Tage', 'länger'];
    public const MAX_OFFEN = 5;

    public function __construct(private readonly Database $db)
    {
    }

    private static function cent(string $eingabe): ?int
    {
        $eingabe = str_replace(',', '.', trim($eingabe));
        if ($eingabe === '') {
            return null;
        }
        if (!is_numeric($eingabe) || (float) $eingabe <= 0 || (float) $eingabe > Shop::MAX_PREIS_CENT / 100) {
            throw new AutomatFehler('Bitte gib einen Betrag zwischen 1 und ' . (int) (Shop::MAX_PREIS_CENT / 100) . ' Euro an.');
        }

        return (int) round((float) $eingabe * 100);
    }

    /** @return array{0:int,1:int} Wunsch und Unterhaltung */
    public function anfragen(int $kaeuferId, int $anbieterinId, string $text, string $tragedauer = '', string $budget = ''): array
    {
        $a = $this->db->eine('SELECT id, pause, wuensche_an FROM automat_anbieterinnen WHERE id = ? AND aktiv = 1', [$anbieterinId])
            ?? throw new AutomatFehler('Dieses Profil gibt es nicht mehr.');
        if ((int) $a['pause'] === 1 || (int) $a['wuensche_an'] === 0) {
            throw new AutomatFehler('Dieses Profil nimmt gerade keine Wünsche an.');
        }
        if ((new Verbund($this->db))->istEigenerShop($kaeuferId, $anbieterinId)) {
            throw new AutomatFehler('Das ist dein eigener Shop. Wünsche kommen von anderen.');
        }
        if (trim((string) $this->db->wert('SELECT name FROM automat_kaeufer WHERE id = ?', [$kaeuferId])) === '') {
            throw new AutomatFehler('Gib dir zuerst einen Benutzernamen.');
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        if (mb_strlen($text) < 10) {
            throw new AutomatFehler('Beschreib deinen Wunsch etwas genauer.');
        }
        $text = mb_substr($text, 0, 1500);
        $tragedauer = in_array($tragedauer, self::TRAGEDAUER, true) ? $tragedauer : null;
        $budgetCent = self::cent($budget);
        if ((int) $this->db->wert("SELECT COUNT(*) FROM automat_wuensche WHERE kaeufer_id = ? AND status = 'offen'", [$kaeuferId]) >= self::MAX_OFFEN) {
            throw new AutomatFehler('Du hast schon mehrere offene Wünsche. Warte erst auf Antwort.');
        }

        $chat = new Chat($this->db);
        $uid = $chat->unterhaltung($kaeuferId, $anbieterinId);
        $zeilen = ['Wunschbestellung', $text];
        if ($tragedauer !== null) {
            $zeilen[] = 'Tragedauer: ' . $tragedauer;
        }
        if ($budgetCent !== null) {
            $zeilen[] = 'Budget: ' . number_format($budgetCent / 100, 2, ',', '.') . ' €';
        }
        // Blockade, Sperre und Drosselung prueft der Chat.
        $chat->senden($uid, Chat::KAEUFER, implode("\n", $zeilen));
        $jetzt = Zeit::jetzt();
        $id = $this->db->einfuegen('automat_wuensche', [
            'kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId, 'text' => $text, 'tragedauer' => $tragedauer,
            'budget_cent' => $budgetCent, 'status' => self::OFFEN, 'geaendert_am' => $jetzt, 'angelegt_am' => $jetzt,
        ]);

        return [$id, $uid];
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_wuensche WHERE id = ?', [$id]);
    }

    private function eigener(int $id, int $anbieterinId): array
    {
        $w = $this->finden($id);
        if ($w === null || (int) $w['anbieterin_id'] !== $anbieterinId) {
            throw new AutomatFehler('Wunsch nicht gefunden.');
        }

        return $w;
    }

    private function setzen(array $w, string $status, ?int $preis, string $antwort, string $von, string $nachricht): int
    {
        $antwort = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $antwort)), 0, 500);
        $this->db->ausfuehren(
            'UPDATE automat_wuensche SET status = ?, preis_cent = COALESCE(?, preis_cent), antwort = COALESCE(?, antwort), geaendert_am = ? WHERE id = ?',
            [$status, $preis, $antwort === '' ? null : $antwort, Zeit::jetzt(), (int) $w['id']]
        );
        $chat = new Chat($this->db);
        $uid = $chat->unterhaltung((int) $w['kaeufer_id'], (int) $w['anbieterin_id']);
        try {
            $chat->senden($uid, $von, $nachricht . ($antwort === '' ? '' : "\n" . $antwort));
        } catch (AutomatFehler) {
            // Der Status zaehlt, auch wenn der Chat gerade gesperrt ist.
        }

        return $uid;
    }

    /** @return int die Unterhaltung */
    public function annehmen(int $id, int $anbieterinId, string $preis, string $antwort = ''): int
    {
        $w = $this->eigener($id, $anbieterinId);
        if ($w['status'] !== self::OFFEN) {
            throw new AutomatFehler('Dieser Wunsch ist schon beantwortet.');
        }
        $cent = self::cent($preis) ?? throw new AutomatFehler('Nenn bitte deinen Preis.');

        return $this->setzen($w, self::ANGENOMMEN, $cent, $antwort, Chat::ANBIETERIN, 'Wunsch angenommen für ' . number_format($cent / 100, 2, ',', '.') . ' €.');
    }

    public function ablehnen(int $id, int $anbieterinId, string $antwort = ''): int
    {
        $w = $this->eigener($id, $anbieterinId);
        if ($w['status'] !== self::OFFEN) {
            throw new AutomatFehler('Dieser Wunsch ist schon beantwortet.');
        }

        return $this->setzen($w, self::ABGELEHNT, null, $antwort, Chat::ANBIETERIN, 'Diesen Wunsch kann ich leider nicht erfüllen.');
    }

    public function erledigen(int $id, int $anbieterinId): int
    {
        $w = $this->eigener($id, $anbieterinId);
        if ($w['status'] !== self::ANGENOMMEN) {
            throw new AutomatFehler('Nur angenommene Wünsche lassen sich abschließen.');
        }

        return $this->setzen($w, self::ERLEDIGT, null, '', Chat::ANBIETERIN, 'Dein Wunsch ist erledigt. Wenn du magst, lass eine Bewertung da.');
    }

    public function zurueckziehen(int $id, int $kaeuferId): void
    {
        $w = $this->finden($id);
        if ($w === null || (int) $w['kaeufer_id'] !== $kaeuferId || $w['status'] !== self::OFFEN) {
            throw new AutomatFehler('Dieser Wunsch lässt sich nicht mehr zurückziehen.');
        }
        $this->setzen($w, self::ZURUECKGEZOGEN, null, '', Chat::KAEUFER, 'Ich ziehe meinen Wunsch zurück.');
    }

    /** @return list<array<string,mixed>> */
    public function fuerAnbieterin(int $anbieterinId): array
    {
        return $this->db->alle(
            "SELECT w.*, k.name AS kaeufer_name, k.verifiziert_am AS kaeufer_verifiziert,
                    (SELECT u.id FROM automat_unterhaltungen u WHERE u.kaeufer_id = w.kaeufer_id AND u.anbieterin_id = w.anbieterin_id) AS unterhaltung_id
             FROM automat_wuensche w JOIN automat_kaeufer k ON k.id = w.kaeufer_id
             WHERE w.anbieterin_id = ? AND w.status <> 'zurueckgezogen'
             ORDER BY CASE w.status WHEN 'offen' THEN 0 WHEN 'angenommen' THEN 1 ELSE 2 END, w.id DESC LIMIT 100",
            [$anbieterinId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function fuerKaeufer(int $kaeuferId): array
    {
        return $this->db->alle(
            'SELECT w.*, a.pseudonym, a.shop_slug, a.verifiziert_am,
                    (SELECT u.id FROM automat_unterhaltungen u WHERE u.kaeufer_id = w.kaeufer_id AND u.anbieterin_id = w.anbieterin_id) AS unterhaltung_id,
                    (SELECT b.id FROM automat_bewertungen b WHERE b.wunsch_id = w.id) AS bewertung_id
             FROM automat_wuensche w JOIN automat_anbieterinnen a ON a.id = w.anbieterin_id
             WHERE w.kaeufer_id = ? ORDER BY w.id DESC LIMIT 100',
            [$kaeuferId]
        );
    }

    public function offene(int $anbieterinId): int
    {
        return (int) $this->db->wert("SELECT COUNT(*) FROM automat_wuensche WHERE anbieterin_id = ? AND status = 'offen'", [$anbieterinId]);
    }
}
