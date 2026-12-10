<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;
use MeinSlip\Domain\Media\Bilder;
use MeinSlip\Domain\Media\MedienFehler;

/**
 * Eigene Shops der Anbieterinnen: Artikel mit Preis, Beschreibung und Fotos.
 *
 * Sichtbar ist ein Shop nur, wenn die Anbieterin aktiv und ihr Alter
 * geprueft ist. Fotos liegen wie alle Medien ausserhalb von public/. Gaeste
 * sehen nur die unscharfe Vorschau, angemeldete Konten das Foto.
 *
 * Bezahlt wird noch nicht online. "Kaufen" ist eine Anfrage im Chat.
 */
final class Shop
{
    public const ENTWURF = 'entwurf';
    public const ONLINE = 'online';
    public const RESERVIERT = 'reserviert';
    public const VERKAUFT = 'verkauft';
    public const STATUS = [self::ENTWURF, self::ONLINE, self::RESERVIERT, self::VERKAUFT];
    /** Was im Shop erscheint. */
    public const OEFFENTLICH = [self::ONLINE, self::RESERVIERT, self::VERKAUFT];
    /** Kategorien zum Filtern. Die Namen stehen in den Sprachdateien (automatshop.kat_*). */
    public const KATEGORIEN = ['slips', 'strings', 'bhs', 'sets', 'dessous', 'struempfe', 'socken', 'sport', 'bademode', 'schuhe', 'sonstiges'];
    public const MAX_BILDER = 8;
    public const MAX_PREIS_CENT = 100000;

    public function __construct(private readonly Database $db)
    {
    }

    public static function slugAus(string $name): string
    {
        $s = strtr(mb_strtolower(trim($name)), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        if (class_exists(\Normalizer::class)) {
            $s = (string) preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($s, \Normalizer::FORM_D));
        }
        $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');

        $s = substr($s, 0, 60);

        // "bild" ist als Pfad belegt (/shop/bild/{id}).
        return $s === 'bild' ? 'bild-shop' : $s;
    }

    /** Shop-Adresse der Anbieterin; legt sie beim ersten Mal an. */
    public function slugFuer(int $anbieterinId): string
    {
        $a = $this->db->eine('SELECT id, pseudonym, shop_slug FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);
        if ($a === null) {
            throw new AutomatFehler('Anbieterin nicht gefunden.');
        }
        if (($a['shop_slug'] ?? '') !== '') {
            return (string) $a['shop_slug'];
        }
        $basis = self::slugAus((string) $a['pseudonym']) ?: 'shop-' . $anbieterinId;
        $slug = $basis;
        for ($i = 2; $this->db->wert('SELECT id FROM automat_anbieterinnen WHERE shop_slug = ?', [$slug]) !== null; $i++) {
            $slug = $basis . '-' . $i;
        }
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET shop_slug = ? WHERE id = ?', [$slug, $anbieterinId]);

        return $slug;
    }

    // --- Oeffentlich ------------------------------------------------------------

    private static function sichtbarBedingung(bool $mitTest, string $a = 'a'): string
    {
        return "{$a}.aktiv = 1 AND {$a}.alter_status = '" . Anbieterinnen::ALTER_GEPRUEFT . "'"
            . ($mitTest ? '' : " AND {$a}.ist_test = 0");
    }

    /** Shops mit mindestens einem Artikel online. @return list<array<string,mixed>> */
    public function shops(bool $mitTest): array
    {
        $shops = $this->db->alle(
            "SELECT a.id, a.pseudonym, a.vorstellung, a.shop_slug, a.ist_test, a.profilbild, a.status_text, a.verifiziert_am,
                    SUM(CASE WHEN r.status = 'online' THEN 1 ELSE 0 END) AS online
             FROM automat_anbieterinnen a JOIN automat_artikel r ON r.anbieterin_id = a.id
             WHERE " . self::sichtbarBedingung($mitTest) . ($mitTest ? '' : ' AND r.ist_test = 0') . "
               AND r.status IN ('online', 'reserviert')
             GROUP BY a.id, a.pseudonym, a.vorstellung, a.shop_slug, a.ist_test, a.profilbild, a.status_text, a.verifiziert_am
             ORDER BY online DESC, a.pseudonym ASC"
        );
        foreach ($shops as &$s) {
            $s['shop_slug'] = $s['shop_slug'] ?: $this->slugFuer((int) $s['id']);
            $s['titelbild'] = $this->db->wert(
                "SELECT b.id FROM automat_artikel_bilder b JOIN automat_artikel r ON r.id = b.artikel_id
                 WHERE r.anbieterin_id = ? AND r.status IN ('online', 'reserviert') ORDER BY r.id DESC, b.reihenfolge ASC LIMIT 1",
                [(int) $s['id']]
            );
        }
        unset($s);

        return $shops;
    }

    /** @return array<string,mixed>|null */
    public function shopPerSlug(string $slug, bool $mitTest): ?array
    {
        return $this->db->eine(
            'SELECT a.id, a.pseudonym, a.vorstellung, a.shop_slug, a.ist_test, a.profilbild, a.status_text, a.status_am, a.ort, a.schlagworte, a.pause, a.verifiziert_am, a.wuensche_an FROM automat_anbieterinnen a
             WHERE a.shop_slug = ? AND ' . self::sichtbarBedingung($mitTest),
            [$slug]
        );
    }

    /** @return list<array<string,mixed>> */
    public function shopArtikel(int $anbieterinId, bool $mitTest): array
    {
        $artikel = $this->db->alle(
            "SELECT * FROM automat_artikel WHERE anbieterin_id = ? AND status IN ('online', 'reserviert', 'verkauft')"
            . ($mitTest ? '' : ' AND ist_test = 0')
            . " ORDER BY CASE status WHEN 'online' THEN 0 WHEN 'reserviert' THEN 1 ELSE 2 END, id DESC",
            [$anbieterinId]
        );

        return $this->mitTitelbild($artikel);
    }

    /** Artikel samt Anbieterin, nur wenn oeffentlich. @return array<string,mixed>|null */
    public function oeffentlicherArtikel(int $id, bool $mitTest): ?array
    {
        return $this->db->eine(
            "SELECT r.*, a.pseudonym, a.vorstellung, a.shop_slug, a.verifiziert_am, a.profilbild FROM automat_artikel r
             JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
             WHERE r.id = ? AND r.status IN ('online', 'reserviert', 'verkauft') AND " . self::sichtbarBedingung($mitTest)
            . ($mitTest ? '' : ' AND r.ist_test = 0'),
            [$id]
        );
    }

    /** Neueste Artikel ueber alle Shops, fuer die Startseite. @return list<array<string,mixed>> */
    public function neueste(bool $mitTest, int $anzahl = 6): array
    {
        $artikel = $this->db->alle(
            "SELECT r.*, a.pseudonym, a.shop_slug, a.verifiziert_am FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
             WHERE r.status = 'online' AND " . self::sichtbarBedingung($mitTest) . ($mitTest ? '' : ' AND r.ist_test = 0') . '
             ORDER BY r.id DESC LIMIT ' . max(1, min(24, $anzahl))
        );

        return $this->mitTitelbild($artikel);
    }

    /** @param list<array<string,mixed>> $artikel @return list<array<string,mixed>> */
    private function mitTitelbild(array $artikel): array
    {
        foreach ($artikel as &$r) {
            $r['titelbild'] = $this->db->wert(
                'SELECT id FROM automat_artikel_bilder WHERE artikel_id = ? ORDER BY reihenfolge ASC, id ASC LIMIT 1',
                [(int) $r['id']]
            );
        }
        unset($r);

        return $artikel;
    }

    // --- Verwaltung durch die Anbieterin ------------------------------------------

    /** @return list<array<string,mixed>> */
    public function artikelVon(int $anbieterinId): array
    {
        return $this->mitTitelbild($this->db->alle(
            "SELECT * FROM automat_artikel WHERE anbieterin_id = ?
             ORDER BY CASE status WHEN 'online' THEN 0 WHEN 'reserviert' THEN 1 WHEN 'entwurf' THEN 2 ELSE 3 END, id DESC",
            [$anbieterinId]
        ));
    }

    /** @return list<array<string,mixed>> */
    public function alle(): array
    {
        return $this->db->alle(
            'SELECT r.*, a.pseudonym FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id ORDER BY r.id DESC'
        );
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_artikel WHERE id = ?', [$id]);
    }

    /** @param array<string,mixed> $daten @return array<string,mixed> */
    public static function pruefen(array $daten): array
    {
        $titel = trim((string) ($daten['titel'] ?? ''));
        if (mb_strlen($titel) < 3 || mb_strlen($titel) > 120) {
            throw new AutomatFehler('Der Titel braucht 3 bis 120 Zeichen.');
        }
        $beschreibung = rtrim(str_replace("\r\n", "\n", (string) ($daten['beschreibung'] ?? '')));
        if (mb_strlen($beschreibung) > 3000) {
            throw new AutomatFehler('Die Beschreibung darf höchstens 3000 Zeichen lang sein.');
        }
        $preis = self::preisInCent((string) ($daten['preis'] ?? ''));
        $versand = trim((string) ($daten['versand'] ?? ''));
        if (mb_strlen($versand) > 200) {
            throw new AutomatFehler('Der Versandhinweis darf höchstens 200 Zeichen lang sein.');
        }
        $status = (string) ($daten['status'] ?? self::ENTWURF);
        if (!in_array($status, self::STATUS, true)) {
            throw new AutomatFehler('Unbekannter Status.');
        }

        $kategorie = trim((string) ($daten['kategorie'] ?? ''));
        if ($kategorie !== '' && !in_array($kategorie, self::KATEGORIEN, true)) {
            throw new AutomatFehler('Diese Kategorie gibt es nicht.');
        }

        return ['titel' => $titel, 'beschreibung' => $beschreibung, 'preis_cent' => $preis, 'versand' => $versand, 'status' => $status, 'kategorie' => $kategorie === '' ? null : $kategorie];
    }

    /**
     * Standort aus dem Formular: Postleitzahl und Land muessen zusammenpassen,
     * der Ort kommt aus den hinterlegten Daten. Persoenliche Uebergabe geht
     * nur mit Standort — sonst wuesste niemand, wo.
     *
     * @param array<string,mixed> $daten
     * @return array{land:?string,plz:?string,ort:?string,lat_e4:?int,lng_e4:?int,uebergabe:int}
     */
    public static function standort(array $daten, ?Postleitzahlen $plz = null): array
    {
        $uebergabe = !empty($daten['uebergabe']);
        $eingabe = trim((string) ($daten['plz'] ?? ''));
        if ($eingabe === '') {
            if ($uebergabe) {
                throw new AutomatFehler('Für die persönliche Übergabe brauchen wir eine Postleitzahl.');
            }

            return ['land' => null, 'plz' => null, 'ort' => null, 'lat_e4' => null, 'lng_e4' => null, 'uebergabe' => 0];
        }
        $land = strtoupper(trim((string) ($daten['land'] ?? 'DE')));
        if (!in_array($land, Postleitzahlen::LAENDER, true)) {
            $land = 'DE';
        }
        $orte = ($plz ?? new Postleitzahlen())->zuPlz($eingabe, $land);
        if ($orte === []) {
            throw new AutomatFehler('Diese Postleitzahl kennen wir für das gewählte Land nicht.');
        }
        $wahl = $orte[0];
        foreach ($orte as $o) {
            if ($o['ort'] === trim((string) ($daten['ort'] ?? ''))) {
                $wahl = $o;
            }
        }

        return [
            'land' => $wahl['land'], 'plz' => $wahl['plz'], 'ort' => $wahl['ort'],
            'lat_e4' => (int) round($wahl['lat'] * 10000), 'lng_e4' => (int) round($wahl['lng'] * 10000),
            'uebergabe' => $uebergabe ? 1 : 0,
        ];
    }

    /**
     * Suche ueber alle Shops: Text, nur mit persoenlicher Uebergabe, im Umkreis
     * eines Ortes. Mit Ort wird nach Entfernung sortiert, sonst nach Neuheit.
     *
     * @param array{lat:float,lng:float}|null $mitte
     * @return list<array<string,mixed>>
     */
    public function suchen(bool $mitTest, string $text = '', bool $nurUebergabe = false, ?array $mitte = null, int $umkreisKm = 50, int $grenze = 60, string $kategorie = ''): array
    {
        $sql = "SELECT r.*, a.pseudonym, a.shop_slug, a.verifiziert_am FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
                WHERE r.status = 'online' AND " . self::sichtbarBedingung($mitTest) . ($mitTest ? '' : ' AND r.ist_test = 0');
        $werte = [];
        foreach (array_slice(array_filter(preg_split('/\s+/u', mb_strtolower(trim($text))) ?: []), 0, 5) as $wort) {
            $sql .= ' AND (LOWER(r.titel) LIKE ? OR LOWER(r.beschreibung) LIKE ? OR LOWER(a.pseudonym) LIKE ? OR LOWER(a.schlagworte) LIKE ? OR LOWER(r.ort) LIKE ?)';
            $muster = '%' . str_replace(['%', '_', '\\'], '', ltrim($wort, '#')) . '%';
            array_push($werte, $muster, $muster, $muster, $muster, $muster);
        }
        if ($nurUebergabe) {
            $sql .= ' AND r.uebergabe = 1';
        }
        if (in_array($kategorie, self::KATEGORIEN, true)) {
            $sql .= ' AND r.kategorie = ?';
            $werte[] = $kategorie;
        }
        if ($mitte !== null) {
            $sql .= ' AND r.lat_e4 IS NOT NULL';
        }
        $artikel = $this->db->alle($sql . ' ORDER BY r.id DESC LIMIT 500', $werte);
        if ($mitte !== null) {
            foreach ($artikel as &$r) {
                $r['entfernung'] = Postleitzahlen::entfernung($mitte['lat'], $mitte['lng'], (int) $r['lat_e4'] / 10000, (int) $r['lng_e4'] / 10000);
            }
            unset($r);
            $artikel = array_values(array_filter($artikel, static fn (array $r): bool => $r['entfernung'] <= $umkreisKm));
            usort($artikel, static fn (array $x, array $y): int => $x['entfernung'] <=> $y['entfernung']);
        }

        return $this->mitTitelbild(array_slice($artikel, 0, max(1, $grenze)));
    }

    /** "25", "25,50", "25.5 €" werden zu Cent. */
    public static function preisInCent(string $eingabe): int
    {
        $s = trim(str_replace(['€', 'EUR', ' '], '', $eingabe));
        if (!preg_match('/^\d{1,4}([.,]\d{1,2})?$/', $s)) {
            throw new AutomatFehler('Bitte einen Preis in Euro angeben, zum Beispiel 35 oder 34,90.');
        }
        [$euro, $cent] = array_pad(preg_split('/[.,]/', $s) ?: [], 2, '0');
        $wert = (int) $euro * 100 + (int) str_pad(substr($cent, 0, 2), 2, '0');
        if ($wert < 100 || $wert > self::MAX_PREIS_CENT) {
            throw new AutomatFehler('Der Preis muss zwischen 1 € und 1.000 € liegen.');
        }

        return $wert;
    }

    /** @param array<string,mixed> $daten */
    public function anlegen(int $anbieterinId, array $daten): int
    {
        $werte = self::pruefen($daten);
        $istTest = (int) $this->db->wert('SELECT ist_test FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]);
        $this->slugFuer($anbieterinId);

        return $this->db->einfuegen('automat_artikel', $werte + self::standort($daten) + [
            'anbieterin_id' => $anbieterinId,
            'ist_test' => $istTest,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @param array<string,mixed> $daten */
    public function aendern(int $id, array $daten): void
    {
        $w = self::pruefen($daten);
        $o = self::standort($daten);
        $this->db->ausfuehren(
            'UPDATE automat_artikel SET titel = ?, beschreibung = ?, preis_cent = ?, versand = ?, status = ?, kategorie = ?,
                    land = ?, plz = ?, ort = ?, lat_e4 = ?, lng_e4 = ?, uebergabe = ?, geaendert_am = ? WHERE id = ?',
            [$w['titel'], $w['beschreibung'], $w['preis_cent'], $w['versand'], $w['status'], $w['kategorie'],
                $o['land'], $o['plz'], $o['ort'], $o['lat_e4'], $o['lng_e4'], $o['uebergabe'], Zeit::jetzt(), $id]
        );
    }

    public function statusSetzen(int $id, string $status): void
    {
        if (!in_array($status, self::STATUS, true)) {
            throw new AutomatFehler('Unbekannter Status.');
        }
        $this->db->ausfuehren('UPDATE automat_artikel SET status = ?, geaendert_am = ? WHERE id = ?', [$status, Zeit::jetzt(), $id]);
    }

    public function loeschen(int $id): void
    {
        foreach ($this->bilder($id) as $b) {
            $this->bildLoeschen((int) $b['id']);
        }
        $this->db->ausfuehren('DELETE FROM automat_artikel WHERE id = ?', [$id]);
    }

    // --- Fotos ----------------------------------------------------------------------

    /** @return list<array<string,mixed>> */
    public function bilder(int $artikelId): array
    {
        return $this->db->alle('SELECT * FROM automat_artikel_bilder WHERE artikel_id = ? ORDER BY reihenfolge ASC, id ASC', [$artikelId]);
    }

    /** @return array<string,mixed>|null */
    public function bild(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_artikel_bilder WHERE id = ?', [$id]);
    }

    /**
     * @param array<string,mixed> $datei ein Eintrag aus $_FILES
     * @param (callable(string):bool)|null $istHochgeladen nur fuer Tests
     */
    public function bildHinzufuegen(int $artikelId, array $datei, ?callable $istHochgeladen = null): int
    {
        $anzahl = (int) $this->db->wert('SELECT COUNT(*) FROM automat_artikel_bilder WHERE artikel_id = ?', [$artikelId]);
        if ($anzahl >= self::MAX_BILDER) {
            throw new AutomatFehler('Höchstens ' . self::MAX_BILDER . ' Fotos pro Artikel.');
        }
        $verzeichnis = Medien::verzeichnis();
        if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0770, true) && !is_dir($verzeichnis)) {
            throw new AutomatFehler('Der Medienspeicher ist nicht beschreibbar.');
        }
        try {
            $ergebnis = (new Bilder($istHochgeladen))->annehmen($datei, $verzeichnis);
        } catch (MedienFehler $f) {
            throw new AutomatFehler(match ($f->schluessel()) {
                'upload_zu_gross' => 'Ein Foto ist größer, als der Server annimmt.',
                default => 'Das Foto ließ sich nicht verarbeiten (' . $f->schluessel() . '). Erlaubt: JPEG, PNG, WebP bis 8 MB.',
            });
        }

        Fassungen::erzeugen($ergebnis['pfad']);

        return $this->db->einfuegen('automat_artikel_bilder', [
            'artikel_id' => $artikelId,
            'datei' => basename($ergebnis['pfad']),
            'vorschau' => basename($ergebnis['vorschau_pfad']),
            'reihenfolge' => $anzahl,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    public function bildLoeschen(int $id): void
    {
        $bild = $this->bild($id);
        if ($bild === null) {
            return;
        }
        $this->db->ausfuehren('DELETE FROM automat_artikel_bilder WHERE id = ?', [$id]);
        foreach ([(string) $bild['datei'], (string) $bild['vorschau']] as $name) {
            $pfad = Medien::pfad($name);
            if ($pfad !== null) {
                Fassungen::loeschen($pfad);
                @unlink($pfad);
            }
        }
    }
}
