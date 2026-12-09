<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Stories: ein Foto, auf Wunsch mit einer Zeile Text. Nach 24 Stunden ist
 * die Story weg, auch die Datei.
 */
final class Stories
{
    public const DAUER_SEKUNDEN = 86400;
    public const MAX_JE_TAG = 12;
    public const MAX_TEXT = 200;

    /** @param (callable(string):bool)|null $istHochgeladen nur fuer Tests */
    public function __construct(private readonly Database $db, private $istHochgeladen = null)
    {
    }

    private static function ab(?string $jetzt): string
    {
        return gmdate('Y-m-d H:i:s', strtotime(($jetzt ?? Zeit::jetzt()) . ' UTC') - self::DAUER_SEKUNDEN);
    }

    /** @param array<string,mixed>|null $datei ein Eintrag aus $_FILES */
    public function anlegen(int $anbieterinId, ?array $datei, string $text = '', ?string $jetzt = null): int
    {
        if ($datei === null || (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new AutomatFehler('Eine Story braucht ein Foto.');
        }
        $jetzt ??= Zeit::jetzt();
        $this->aufraeumen($jetzt);
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_stories WHERE anbieterin_id = ? AND angelegt_am >= ?', [$anbieterinId, self::ab($jetzt)]) >= self::MAX_JE_TAG) {
            throw new AutomatFehler('Das waren genug Stories für heute.');
        }
        $bild = (new Profil($this->db, $this->istHochgeladen))->bildAnnehmen($datei);
        $text = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, self::MAX_TEXT);

        return $this->db->einfuegen('automat_stories', [
            'anbieterin_id' => $anbieterinId, 'bild' => $bild['bild'], 'vorschau' => $bild['vorschau'],
            'text' => $text === '' ? null : $text, 'angelegt_am' => $jetzt,
        ]);
    }

    public function loeschen(int $id, int $anbieterinId): void
    {
        $s = $this->db->eine('SELECT * FROM automat_stories WHERE id = ? AND anbieterin_id = ?', [$id, $anbieterinId]);
        if ($s !== null) {
            $this->weg($s);
        }
    }

    /** Abgelaufene Stories samt Dateien entfernen. */
    public function aufraeumen(?string $jetzt = null): int
    {
        $alte = $this->db->alle('SELECT * FROM automat_stories WHERE angelegt_am < ? LIMIT 200', [self::ab($jetzt)]);
        foreach ($alte as $s) {
            $this->weg($s);
        }

        return count($alte);
    }

    /** @param array<string,mixed> $s */
    private function weg(array $s): void
    {
        $this->db->ausfuehren('DELETE FROM automat_story_blicke WHERE story_id = ?', [(int) $s['id']]);
        $this->db->ausfuehren('DELETE FROM automat_stories WHERE id = ?', [(int) $s['id']]);
        Profil::dateiWeg($s['bild']);
        Profil::dateiWeg($s['vorschau']);
    }

    /** @return array<string,mixed>|null eine laufende Story */
    public function finden(int $id, ?string $jetzt = null): ?array
    {
        return $this->db->eine('SELECT * FROM automat_stories WHERE id = ? AND angelegt_am >= ?', [$id, self::ab($jetzt)]);
    }

    /** Laufende Stories einer Anbieterin, aelteste zuerst. @return list<array<string,mixed>> */
    public function von(int $anbieterinId, ?int $kaeuferId = null, ?string $jetzt = null): array
    {
        return $this->db->alle(
            'SELECT s.*, (SELECT COUNT(*) FROM automat_story_blicke g WHERE g.story_id = s.id) AS blicke,
                    (SELECT COUNT(*) FROM automat_story_blicke g WHERE g.story_id = s.id AND g.kaeufer_id = ?) AS gesehen
             FROM automat_stories s WHERE s.anbieterin_id = ? AND s.angelegt_am >= ? ORDER BY s.id ASC',
            [$kaeuferId ?? 0, $anbieterinId, self::ab($jetzt)]
        );
    }

    public function hat(int $anbieterinId, ?string $jetzt = null): bool
    {
        return $this->db->wert('SELECT id FROM automat_stories WHERE anbieterin_id = ? AND angelegt_am >= ? LIMIT 1', [$anbieterinId, self::ab($jetzt)]) !== null;
    }

    /**
     * Die Leiste ueber der Timeline: Profile mit laufender Story. Erst die,
     * denen der Kaeufer folgt und die er noch nicht ganz gesehen hat.
     *
     * @return list<array<string,mixed>>
     */
    public function leiste(bool $mitTest, ?int $kaeuferId = null, ?string $jetzt = null, int $grenze = 30): array
    {
        $k = $kaeuferId ?? 0;
        $zeilen = $this->db->alle(
            'SELECT a.id, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am, COUNT(s.id) AS anzahl, MAX(s.id) AS neueste,
                    SUM(CASE WHEN EXISTS (SELECT 1 FROM automat_story_blicke g WHERE g.story_id = s.id AND g.kaeufer_id = ?) THEN 1 ELSE 0 END) AS gesehen,
                    (SELECT COUNT(*) FROM automat_folgen f WHERE f.anbieterin_id = a.id AND f.kaeufer_id = ?) AS folgt
             FROM automat_stories s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             WHERE s.angelegt_am >= ? AND a.aktiv = 1 AND a.alter_status = ?' . ($mitTest ? '' : ' AND a.ist_test = 0') . '
               AND a.id NOT IN (SELECT anbieterin_id FROM automat_blockaden WHERE kaeufer_id = ?)
             GROUP BY a.id, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am',
            [$k, $k, self::ab($jetzt), Anbieterinnen::ALTER_GEPRUEFT, $k]
        );
        foreach ($zeilen as &$z) {
            $z['offen'] = (int) $z['gesehen'] < (int) $z['anzahl'];
        }
        unset($z);
        usort($zeilen, static fn (array $x, array $y): int => [$y['offen'], (int) $y['folgt'], (int) $y['neueste']] <=> [$x['offen'], (int) $x['folgt'], (int) $x['neueste']]);

        return array_slice($zeilen, 0, $grenze);
    }

    public function gesehen(int $storyId, int $kaeuferId): void
    {
        if ($this->db->wert('SELECT id FROM automat_story_blicke WHERE story_id = ? AND kaeufer_id = ?', [$storyId, $kaeuferId]) === null) {
            $this->db->einfuegen('automat_story_blicke', ['story_id' => $storyId, 'kaeufer_id' => $kaeuferId, 'angelegt_am' => Zeit::jetzt()]);
        }
    }
}
