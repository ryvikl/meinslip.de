<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Meldungen an das Team: Beitrag, Kommentar, Artikel, Shop oder Kaeufer.
 * Das Team entscheidet, ob etwas entfernt wird.
 */
final class Meldestelle
{
    public const ZIELE = ['beitrag', 'kommentar', 'artikel', 'bewertung', 'shop', 'kaeufer'];
    public const GRUENDE = ['spam', 'belaestigung', 'minderjaehrig', 'betrug', 'verboten', 'sonstiges'];
    public const MAX_JE_TAG = 20;

    public function __construct(private readonly Database $db)
    {
    }

    public function melden(string $melderArt, int $melderId, string $zielArt, int $zielId, string $grund, string $notiz = ''): void
    {
        if (!in_array($melderArt, [Blockaden::KAEUFER, Blockaden::ANBIETERIN], true) || !in_array($zielArt, self::ZIELE, true)) {
            throw new AutomatFehler('Das lässt sich nicht melden.');
        }
        if (!in_array($grund, self::GRUENDE, true)) {
            throw new AutomatFehler('Bitte wähle einen Grund.');
        }
        if ($this->ziel($zielArt, $zielId) === null) {
            throw new AutomatFehler('Das gibt es nicht mehr.');
        }
        $offen = $this->db->wert(
            'SELECT id FROM automat_gemeldet WHERE melder_art = ? AND melder_id = ? AND ziel_art = ? AND ziel_id = ? AND erledigt_am IS NULL',
            [$melderArt, $melderId, $zielArt, $zielId]
        );
        if ($offen !== null) {
            return;
        }
        $heute = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_gemeldet WHERE melder_art = ? AND melder_id = ? AND angelegt_am > ?',
            [$melderArt, $melderId, gmdate('Y-m-d H:i:s', time() - 86400)]
        );
        if ($heute >= self::MAX_JE_TAG) {
            throw new AutomatFehler('Du hast heute schon viel gemeldet. Schreib uns bitte direkt.');
        }
        $notiz = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $notiz)), 0, 500);
        $this->db->einfuegen('automat_gemeldet', [
            'melder_art' => $melderArt, 'melder_id' => $melderId, 'ziel_art' => $zielArt, 'ziel_id' => $zielId,
            'grund' => $grund, 'notiz' => $notiz === '' ? null : $notiz, 'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    public function offene(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_gemeldet WHERE erledigt_am IS NULL');
    }

    /**
     * @return array{offen:list<array<string,mixed>>,erledigt:list<array<string,mixed>>}
     */
    public function uebersicht(): array
    {
        $mit = function (array $zeilen): array {
            foreach ($zeilen as &$z) {
                $z['ziel'] = $this->ziel((string) $z['ziel_art'], (int) $z['ziel_id']);
                $z['melder'] = $z['melder_art'] === Blockaden::KAEUFER
                    ? (string) ($this->db->wert('SELECT COALESCE(name, email) FROM automat_kaeufer WHERE id = ?', [(int) $z['melder_id']]) ?? '')
                    : (string) ($this->db->wert('SELECT pseudonym FROM automat_anbieterinnen WHERE id = ?', [(int) $z['melder_id']]) ?? '');
            }

            return $zeilen;
        };

        return [
            'offen' => $mit($this->db->alle('SELECT * FROM automat_gemeldet WHERE erledigt_am IS NULL ORDER BY id ASC LIMIT 200')),
            'erledigt' => $mit($this->db->alle('SELECT * FROM automat_gemeldet WHERE erledigt_am IS NOT NULL ORDER BY erledigt_am DESC, id DESC LIMIT 50')),
        ];
    }

    /**
     * Schliesst eine Meldung. Mit $entfernen verschwindet der Inhalt:
     * Beitrag und Kommentar werden geloescht, ein Artikel geht zurueck in
     * den Entwurf. Shops und Kaeufer sperrt das Team ueber deren eigene Seite.
     */
    public function erledigen(int $id, bool $entfernen): void
    {
        $m = $this->db->eine('SELECT * FROM automat_gemeldet WHERE id = ?', [$id]) ?? throw new AutomatFehler('Meldung nicht gefunden.');
        $zielId = (int) $m['ziel_id'];
        if ($entfernen) {
            switch ($m['ziel_art']) {
                case 'kommentar':
                    $this->db->ausfuehren('DELETE FROM automat_kommentare WHERE id = ?', [$zielId]);
                    break;
                case 'beitrag':
                    $b = $this->db->eine('SELECT anbieterin_id FROM automat_beitraege WHERE id = ?', [$zielId]);
                    if ($b !== null) {
                        $this->db->ausfuehren('DELETE FROM automat_kommentare WHERE beitrag_id = ?', [$zielId]);
                        (new Profil($this->db))->beitragLoeschen($zielId, (int) $b['anbieterin_id']);
                    }
                    break;
                case 'bewertung':
                    $this->db->ausfuehren('DELETE FROM automat_bewertungen WHERE id = ?', [$zielId]);
                    break;
                case 'artikel':
                    $this->db->ausfuehren("UPDATE automat_artikel SET status = 'entwurf' WHERE id = ?", [$zielId]);
                    break;
                default:
                    throw new AutomatFehler('Profile sperrst du auf ihrer eigenen Seite.');
            }
        }
        // Alle offenen Meldungen zum selben Ziel sind damit beantwortet.
        $this->db->ausfuehren(
            'UPDATE automat_gemeldet SET erledigt_am = ?, ergebnis = ? WHERE ziel_art = ? AND ziel_id = ? AND erledigt_am IS NULL',
            [Zeit::jetzt(), $entfernen ? 'entfernt' : 'ok', (string) $m['ziel_art'], $zielId]
        );
    }

    /** Was gemeldet wurde, kurz fuer die Liste. @return array{text:string,wer:string,link:?string}|null */
    private function ziel(string $art, int $id): ?array
    {
        $z = match ($art) {
            'beitrag' => $this->db->eine('SELECT b.text, a.pseudonym AS wer, a.id AS anb FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id WHERE b.id = ?', [$id]),
            'kommentar' => $this->db->eine('SELECT c.text, COALESCE(k.name, a.pseudonym) AS wer, c.beitrag_id FROM automat_kommentare c LEFT JOIN automat_kaeufer k ON k.id = c.kaeufer_id LEFT JOIN automat_anbieterinnen a ON a.id = c.anbieterin_id WHERE c.id = ?', [$id]),
            'artikel' => $this->db->eine('SELECT r.titel AS text, a.pseudonym AS wer, a.shop_slug FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id WHERE r.id = ?', [$id]),
            'bewertung' => $this->db->eine('SELECT b.text, k.name AS wer, a.shop_slug FROM automat_bewertungen b JOIN automat_kaeufer k ON k.id = b.kaeufer_id JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id WHERE b.id = ?', [$id]),
            'shop' => $this->db->eine('SELECT vorstellung AS text, pseudonym AS wer, shop_slug FROM automat_anbieterinnen WHERE id = ?', [$id]),
            'kaeufer' => $this->db->eine('SELECT email AS text, name AS wer FROM automat_kaeufer WHERE id = ?', [$id]),
            default => null,
        };
        if ($z === null) {
            return null;
        }
        $link = match ($art) {
            'beitrag' => '/beitrag/' . $id,
            'kommentar' => '/beitrag/' . (int) $z['beitrag_id'] . '#kommentar-' . $id,
            'artikel' => '/shop/' . $z['shop_slug'] . '/' . $id,
            'bewertung' => '/shop/' . $z['shop_slug'] . '?zeige=bewertungen',
            'shop' => '/admin/anbieterinnen/' . $id,
            default => null,
        };

        return ['text' => mb_substr(trim((string) ($z['text'] ?? '')), 0, 160), 'wer' => (string) ($z['wer'] ?? ''), 'link' => $link];
    }
}
