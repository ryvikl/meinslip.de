<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Die Glocke oben in der Leiste: was seit dem letzten Blick passiert ist.
 *
 * Anbieterinnen sehen neue Follower, Herzen auf ihren Beitraegen und Artikel,
 * die jemand gemerkt hat. Kaeufer sehen, was die Shops tun, denen sie folgen:
 * neue Beitraege, neue Artikel, ein neuer Status.
 *
 * Nichts davon wird eigens gespeichert. Die Liste entsteht aus den Tabellen,
 * in denen die Dinge ohnehin stehen — nimmt jemand ein Herz zurueck, ist auch
 * der Eintrag weg. Gemerkt wird nur der Zeitpunkt des letzten Blicks.
 */
final class Glocke
{
    public const TAGE = 30;
    public const GRENZE = 60;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return list<array{art:string,zeit:string,wer:list<string>,anzahl:int,titel:string,ziel:?string,bild:?string,neu:bool}>
     */
    public function fuerAnbieterin(int $id, ?string $jetzt = null): array
    {
        $ab = $this->ab($jetzt);
        $gesehen = $this->gesehenAm('automat_anbieterinnen', $id);
        $liste = [];

        foreach ($this->db->alle(
            'SELECT f.angelegt_am, k.name, k.verifiziert_am FROM automat_folgen f JOIN automat_kaeufer k ON k.id = f.kaeufer_id
             WHERE f.anbieterin_id = ? AND f.angelegt_am >= ? ORDER BY f.id DESC LIMIT 200',
            [$id, $ab]
        ) as $z) {
            $liste[] = self::eintrag('folgt', (string) $z['angelegt_am'], [(string) ($z['name'] ?? '')], 1, '', null, null, $z['verifiziert_am'] !== null);
        }

        $herzen = $this->db->alle(
            'SELECT h.angelegt_am, k.name, k.verifiziert_am, b.id AS beitrag_id, b.text, b.bild FROM automat_herzen h
             JOIN automat_beitraege b ON b.id = h.beitrag_id JOIN automat_kaeufer k ON k.id = h.kaeufer_id
             WHERE b.anbieterin_id = ? AND h.angelegt_am >= ? ORDER BY h.id DESC LIMIT 500',
            [$id, $ab]
        );
        foreach (self::buendeln($herzen, 'beitrag_id') as $gruppe) {
            $erste = $gruppe[0];
            $liste[] = self::eintrag(
                'herz',
                (string) $erste['angelegt_am'],
                array_map(static fn (array $z): string => (string) ($z['name'] ?? ''), $gruppe),
                count($gruppe),
                self::kurz((string) ($erste['text'] ?? '')),
                '/mein-bereich',
                ($erste['bild'] ?? null) !== null ? '/mein-bereich/bild/beitrag/' . (int) $erste['beitrag_id'] : null,
                $erste['verifiziert_am'] !== null
            );
        }

        $kommentare = $this->db->alle(
            'SELECT c.angelegt_am, k.name, k.verifiziert_am, b.id AS beitrag_id, c.text, b.bild FROM automat_kommentare c
             JOIN automat_beitraege b ON b.id = c.beitrag_id JOIN automat_kaeufer k ON k.id = c.kaeufer_id
             WHERE b.anbieterin_id = ? AND c.angelegt_am >= ? ORDER BY c.id DESC LIMIT 500',
            [$id, $ab]
        );
        foreach (self::buendeln($kommentare, 'beitrag_id') as $gruppe) {
            $erste = $gruppe[0];
            $liste[] = self::eintrag(
                'kommentar',
                (string) $erste['angelegt_am'],
                $namen = array_values(array_unique(array_map(static fn (array $z): string => (string) ($z['name'] ?? ''), $gruppe))),
                count($namen),
                self::kurz((string) ($erste['text'] ?? '')),
                '/beitrag/' . (int) $erste['beitrag_id'] . '#kommentare',
                ($erste['bild'] ?? null) !== null ? '/mein-bereich/bild/beitrag/' . (int) $erste['beitrag_id'] : null,
                $erste['verifiziert_am'] !== null
            );
        }

        $gemerkt = $this->db->alle(
            'SELECT w.angelegt_am, k.name, k.verifiziert_am, r.id AS artikel_id, r.titel FROM automat_wischen w
             JOIN automat_artikel r ON r.id = w.artikel_id JOIN automat_kaeufer k ON k.id = w.kaeufer_id
             WHERE r.anbieterin_id = ? AND w.gemerkt = 1 AND w.angelegt_am >= ? ORDER BY w.id DESC LIMIT 500',
            [$id, $ab]
        );
        foreach (self::buendeln($gemerkt, 'artikel_id') as $gruppe) {
            $erste = $gruppe[0];
            $liste[] = self::eintrag(
                'gemerkt',
                (string) $erste['angelegt_am'],
                array_map(static fn (array $z): string => (string) ($z['name'] ?? ''), $gruppe),
                count($gruppe),
                (string) $erste['titel'],
                '/mein-bereich/artikel/' . (int) $erste['artikel_id'],
                null,
                $erste['verifiziert_am'] !== null
            );
        }

        return self::fertig($liste, $gesehen);
    }

    /**
     * @return list<array{art:string,zeit:string,wer:list<string>,anzahl:int,titel:string,ziel:?string,bild:?string,neu:bool}>
     */
    public function fuerKaeufer(int $id, bool $mitTest = false, ?string $jetzt = null): array
    {
        $ab = $this->ab($jetzt);
        $gesehen = $this->gesehenAm('automat_kaeufer', $id);
        $shop = 'a.aktiv = 1 AND a.alter_status = ?' . ($mitTest ? '' : ' AND a.ist_test = 0');
        $liste = [];

        foreach ($this->db->alle(
            "SELECT b.id, b.text, b.bild, b.angelegt_am, a.id AS anbieterin_id, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am
             FROM automat_beitraege b
             JOIN automat_folgen f ON f.anbieterin_id = b.anbieterin_id AND f.kaeufer_id = ?
             JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE {$shop} AND b.angelegt_am >= f.angelegt_am AND b.angelegt_am >= ? ORDER BY b.id DESC LIMIT 100",
            [$id, Anbieterinnen::ALTER_GEPRUEFT, $ab]
        ) as $z) {
            $liste[] = self::eintrag('beitrag', (string) $z['angelegt_am'], [(string) $z['pseudonym']], 1, self::kurz((string) ($z['text'] ?? '')), '/shop/' . $z['shop_slug'], self::profilbild($z), $z['verifiziert_am'] !== null);
        }

        foreach ($this->db->alle(
            "SELECT r.id, r.titel, r.angelegt_am, a.id AS anbieterin_id, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am
             FROM automat_artikel r
             JOIN automat_folgen f ON f.anbieterin_id = r.anbieterin_id AND f.kaeufer_id = ?
             JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
             WHERE {$shop} AND r.status = 'online'" . ($mitTest ? '' : ' AND r.ist_test = 0') . "
               AND r.angelegt_am >= f.angelegt_am AND r.angelegt_am >= ? ORDER BY r.id DESC LIMIT 100",
            [$id, Anbieterinnen::ALTER_GEPRUEFT, $ab]
        ) as $z) {
            $liste[] = self::eintrag('artikel', (string) $z['angelegt_am'], [(string) $z['pseudonym']], 1, (string) $z['titel'], '/shop/' . $z['shop_slug'] . '/' . (int) $z['id'], self::profilbild($z), $z['verifiziert_am'] !== null);
        }

        foreach ($this->db->alle(
            "SELECT a.id AS anbieterin_id, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am, a.status_text, a.status_am
             FROM automat_anbieterinnen a
             JOIN automat_folgen f ON f.anbieterin_id = a.id AND f.kaeufer_id = ?
             WHERE {$shop} AND a.status_text IS NOT NULL AND a.status_text <> ''
               AND a.status_am >= f.angelegt_am AND a.status_am >= ? LIMIT 100",
            [$id, Anbieterinnen::ALTER_GEPRUEFT, $ab]
        ) as $z) {
            $liste[] = self::eintrag('status', (string) $z['status_am'], [(string) $z['pseudonym']], 1, self::kurz((string) $z['status_text']), '/shop/' . $z['shop_slug'], self::profilbild($z), $z['verifiziert_am'] !== null);
        }

        return self::fertig($liste, $gesehen);
    }

    /** Wie viele Eintraege seit dem letzten Blick dazugekommen sind. */
    public function neu(?int $kaeuferId, ?int $anbieterinId, bool $mitTest = false): int
    {
        $liste = array_merge(
            $kaeuferId === null ? [] : $this->fuerKaeufer($kaeuferId, $mitTest),
            $anbieterinId === null ? [] : $this->fuerAnbieterin($anbieterinId)
        );

        return count(array_filter($liste, static fn (array $e): bool => $e['neu']));
    }

    public function gesehen(?int $kaeuferId, ?int $anbieterinId, ?string $jetzt = null): void
    {
        $jetzt ??= Zeit::jetzt();
        if ($kaeuferId !== null) {
            $this->db->ausfuehren('UPDATE automat_kaeufer SET glocke_gesehen_am = ? WHERE id = ?', [$jetzt, $kaeuferId]);
        }
        if ($anbieterinId !== null) {
            $this->db->ausfuehren('UPDATE automat_anbieterinnen SET glocke_gesehen_am = ? WHERE id = ?', [$jetzt, $anbieterinId]);
        }
    }

    private function ab(?string $jetzt): string
    {
        return gmdate('Y-m-d H:i:s', strtotime(($jetzt ?? Zeit::jetzt()) . ' UTC') - self::TAGE * 86400);
    }

    private function gesehenAm(string $tabelle, int $id): ?string
    {
        $wert = $this->db->wert("SELECT glocke_gesehen_am FROM {$tabelle} WHERE id = ?", [$id]);

        return $wert === null ? null : (string) $wert;
    }

    /**
     * Fasst Zeilen zum selben Beitrag oder Artikel zusammen. Die Zeilen kommen
     * neueste zuerst, die erste einer Gruppe bestimmt also die Zeit.
     *
     * @param list<array<string,mixed>> $zeilen
     * @return list<list<array<string,mixed>>>
     */
    private static function buendeln(array $zeilen, string $feld): array
    {
        $gruppen = [];
        foreach ($zeilen as $z) {
            $gruppen[(int) $z[$feld]][] = $z;
        }

        return array_values($gruppen);
    }

    /**
     * @param list<string> $wer
     * @return array{art:string,zeit:string,wer:list<string>,anzahl:int,titel:string,ziel:?string,bild:?string,neu:bool}
     */
    private static function eintrag(string $art, string $zeit, array $wer, int $anzahl, string $titel, ?string $ziel, ?string $bild, bool $haken = false): array
    {
        return ['art' => $art, 'zeit' => $zeit, 'wer' => array_values($wer), 'anzahl' => $anzahl, 'titel' => $titel, 'ziel' => $ziel, 'bild' => $bild, 'neu' => false, 'haken' => $haken];
    }

    /**
     * @param list<array<string,mixed>> $liste
     * @return list<array<string,mixed>>
     */
    private static function fertig(array $liste, ?string $gesehen): array
    {
        usort($liste, static fn (array $a, array $b): int => strcmp($b['zeit'], $a['zeit']));
        $liste = array_slice($liste, 0, self::GRENZE);
        foreach ($liste as &$e) {
            $e['neu'] = $gesehen === null || $e['zeit'] > $gesehen;
        }

        return $liste;
    }

    /** @param array<string,mixed> $z */
    private static function profilbild(array $z): ?string
    {
        return ($z['profilbild'] ?? null) !== null && $z['profilbild'] !== '' ? '/shop/bild/profil/' . (int) $z['anbieterin_id'] : null;
    }

    private static function kurz(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > 70 ? mb_substr($text, 0, 69) . '…' : $text;
    }
}
