<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;
use MeinSlip\Domain\Media\Bilder;
use MeinSlip\Domain\Media\MedienFehler;

/**
 * Das oeffentliche Profil einer Anbieterin: Bild, Status, Angaben, Beitraege,
 * Follower und Herzen. Der Shop haengt am selben Profil.
 */
final class Profil
{
    public const MAX_BEITRAG = 1000;
    public const MAX_BEITRAEGE_JE_TAG = 20;
    public const MAX_SCHLAGWORTE = 8;

    /** @param (callable(string):bool)|null $istHochgeladen nur fuer Tests */
    public function __construct(private readonly Database $db, private $istHochgeladen = null)
    {
    }

    // --- Angaben ----------------------------------------------------------------

    /**
     * Mit Postleitzahl kommt die Region aus der PLZ-Liste. Oeffentlich steht
     * nur der Ort, Land und PLZ bleiben bei uns. Ohne PLZ bleibt der Ort, wie
     * er eingetragen ist (aeltere Profile haben dort freien Text).
     *
     * @param array<string,mixed> $daten vorstellung, land, plz, ort, schlagworte, pause
     */
    public function aendern(int $id, array $daten, ?Postleitzahlen $orte = null): void
    {
        $ort = self::zeile((string) ($daten['ort'] ?? ''), 60);
        $land = null;
        $plz = null;
        if (trim((string) ($daten['plz'] ?? '')) !== '') {
            $wahl = Shop::standort(['plz' => $daten['plz'], 'land' => $daten['land'] ?? 'DE', 'ort' => $daten['ort'] ?? ''], $orte);
            [$land, $plz, $ort] = [$wahl['land'], $wahl['plz'], mb_substr((string) $wahl['ort'], 0, 60)];
        }
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET vorstellung = ?, land = ?, plz = ?, ort = ?, schlagworte = ?, pause = ? WHERE id = ?',
            [
                mb_substr(trim((string) ($daten['vorstellung'] ?? '')), 0, 2000),
                $land,
                $plz,
                $ort,
                implode(', ', self::schlagworte((string) ($daten['schlagworte'] ?? ''))) ?: null,
                empty($daten['pause']) ? 0 : 1,
                $id,
            ]
        );
    }

    public function statusSetzen(int $id, string $text): void
    {
        $text = self::zeile($text, 140);
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET status_text = ?, status_am = ? WHERE id = ?',
            [$text, $text === null ? null : Zeit::jetzt(), $id]
        );
    }

    /** @return list<string> */
    public static function schlagworte(?string $roh): array
    {
        $liste = [];
        foreach (preg_split('~[,#\n]+~u', (string) $roh) ?: [] as $wort) {
            $wort = mb_substr(trim(preg_replace('~\s+~u', ' ', $wort) ?? ''), 0, 24);
            if ($wort !== '' && !in_array(mb_strtolower($wort), array_map('mb_strtolower', $liste), true)) {
                $liste[] = $wort;
            }
        }

        return array_slice($liste, 0, self::MAX_SCHLAGWORTE);
    }

    private static function zeile(string $text, int $laenge): ?string
    {
        $text = mb_substr(trim(preg_replace('~\s+~u', ' ', $text) ?? ''), 0, $laenge);

        return $text === '' ? null : $text;
    }

    // --- Profilbild -------------------------------------------------------------

    /** @param array<string,mixed> $datei ein Eintrag aus $_FILES */
    public function bildSetzen(int $id, array $datei): void
    {
        $neu = $this->bildAnnehmen($datei);
        $alt = $this->db->wert('SELECT profilbild FROM automat_anbieterinnen WHERE id = ?', [$id]);
        // Die unscharfe Fassung braucht ein Profilbild nicht: Es ist bewusst oeffentlich.
        self::dateiWeg($neu['vorschau']);
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET profilbild = ? WHERE id = ?', [$neu['bild'], $id]);
        // Ein Bild fuer alles: Das Kaeuferkonto zum Shop zeigt dasselbe.
        $this->db->ausfuehren('UPDATE automat_kaeufer SET profilbild = ? WHERE id = (SELECT kaeufer_id FROM automat_anbieterinnen WHERE id = ?)', [$neu['bild'], $id]);
        self::dateiWeg(is_string($alt) ? $alt : null);
    }

    /** Profilbild eines Kaeufers. Sichtbar fuer Shops, denen er schreibt oder folgt. */
    public function kaeuferBildSetzen(int $kaeuferId, array $datei): void
    {
        if ((new Verbund($this->db))->hatShop($kaeuferId)) {
            throw new AutomatFehler('Dein Bild kommt aus deinem Shop. Ändere es dort.');
        }
        $neu = $this->bildAnnehmen($datei);
        $alt = $this->db->wert('SELECT profilbild FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
        self::dateiWeg($neu['vorschau']);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET profilbild = ? WHERE id = ?', [$neu['bild'], $kaeuferId]);
        self::dateiWeg(is_string($alt) ? $alt : null);
    }

    public function kaeuferBildEntfernen(int $kaeuferId): void
    {
        if ((new Verbund($this->db))->hatShop($kaeuferId)) {
            return;
        }
        $alt = $this->db->wert('SELECT profilbild FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET profilbild = NULL WHERE id = ?', [$kaeuferId]);
        self::dateiWeg(is_string($alt) ? $alt : null);
    }

    public function bildEntfernen(int $id): void
    {
        $alt = $this->db->wert('SELECT profilbild FROM automat_anbieterinnen WHERE id = ?', [$id]);
        $this->db->ausfuehren('UPDATE automat_anbieterinnen SET profilbild = NULL WHERE id = ?', [$id]);
        $this->db->ausfuehren('UPDATE automat_kaeufer SET profilbild = NULL WHERE id = (SELECT kaeufer_id FROM automat_anbieterinnen WHERE id = ?)', [$id]);
        self::dateiWeg(is_string($alt) ? $alt : null);
    }

    /** @param array<string,mixed> $datei @return array{bild:string,vorschau:string} */
    public function bildAnnehmen(array $datei): array
    {
        $verzeichnis = Medien::verzeichnis();
        if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0770, true) && !is_dir($verzeichnis)) {
            throw new AutomatFehler('Der Medienspeicher ist nicht beschreibbar.');
        }
        try {
            $ergebnis = (new Bilder($this->istHochgeladen))->annehmen($datei, $verzeichnis);
        } catch (MedienFehler $f) {
            throw new AutomatFehler(match ($f->schluessel()) {
                'upload_zu_gross' => 'Das Foto ist größer, als der Server annimmt.',
                default => 'Das Foto ließ sich nicht verarbeiten (' . $f->schluessel() . '). Erlaubt: JPEG, PNG, WebP bis 8 MB.',
            });
        }

        Fassungen::erzeugen($ergebnis['pfad']);

        return ['bild' => basename($ergebnis['pfad']), 'vorschau' => basename($ergebnis['vorschau_pfad'])];
    }

    public static function dateiWeg(?string $name): void
    {
        $pfad = $name === null ? null : Medien::pfad($name);
        if ($pfad !== null) {
            Fassungen::loeschen($pfad);
            @unlink($pfad);
        }
    }

    // --- Beitraege --------------------------------------------------------------

    /** @param array<string,mixed>|null $datei ein Eintrag aus $_FILES oder null */
    public function beitragAnlegen(int $anbieterinId, string $text, ?array $datei = null, ?string $jetzt = null, bool $nurFollower = false): int
    {
        $text = mb_substr(trim($text), 0, self::MAX_BEITRAG);
        $mitBild = $datei !== null && (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $video = $mitBild ? $this->videoAnnehmen($datei) : null;
        if ($video !== null) {
            $mitBild = false;
        }
        if ($text === '' && !$mitBild && $video === null) {
            throw new AutomatFehler('Schreib etwas oder häng ein Foto an.');
        }
        $jetzt ??= Zeit::jetzt();
        $seit = gmdate('Y-m-d H:i:s', strtotime($jetzt . ' UTC') - 86400);
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_beitraege WHERE anbieterin_id = ? AND angelegt_am >= ?', [$anbieterinId, $seit]) >= self::MAX_BEITRAEGE_JE_TAG) {
            throw new AutomatFehler('Das waren genug Beiträge für heute. Morgen geht es weiter.');
        }
        $bild = $mitBild ? $this->bildAnnehmen($datei) : null;

        return $this->db->einfuegen('automat_beitraege', [
            'anbieterin_id' => $anbieterinId,
            'text' => $text,
            'bild' => $bild['bild'] ?? null,
            'vorschau' => $bild['vorschau'] ?? null,
            'video' => $video['datei'] ?? null,
            'video_typ' => $video['typ'] ?? null,
            'nur_follower' => $nurFollower ? 1 : 0,
            'angelegt_am' => $jetzt,
        ]);
    }

    public const MAX_VIDEO_BYTES = 60 * 1024 * 1024;
    private const VIDEO_TYPEN = [
        'video/mp4' => ['mp4', 'video/mp4'],
        'video/quicktime' => ['mov', 'video/quicktime'],
        'video/webm' => ['webm', 'video/webm'],
        'video/x-m4v' => ['m4v', 'video/mp4'],
    ];

    /**
     * Ist die Datei ein Video, wird sie uebernommen. Bei allem anderen
     * kommt null zurueck, dann ist es ein Foto.
     *
     * @param array<string,mixed> $datei @return array{datei:string,typ:string}|null
     */
    private function videoAnnehmen(array $datei): ?array
    {
        $fehler = (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($fehler === UPLOAD_ERR_INI_SIZE || $fehler === UPLOAD_ERR_FORM_SIZE) {
            throw new AutomatFehler('Die Datei ist größer, als der Server annimmt.');
        }
        $quelle = (string) ($datei['tmp_name'] ?? '');
        if ($fehler !== UPLOAD_ERR_OK || !is_file($quelle)) {
            return null;
        }
        $erkannt = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($quelle);
        if (!str_starts_with($erkannt, 'video/')) {
            return null;
        }
        if (!isset(self::VIDEO_TYPEN[$erkannt])) {
            throw new AutomatFehler('Dieses Videoformat geht nicht. Erlaubt: MP4, MOV, WebM.');
        }
        if ((int) filesize($quelle) > self::MAX_VIDEO_BYTES) {
            throw new AutomatFehler('Das Video ist größer als 60 MB. Kürze es oder nimm es in kleinerer Auflösung auf.');
        }
        $hochgeladen = $this->istHochgeladen ?? static fn (string $p): bool => is_uploaded_file($p);
        if (!$hochgeladen($quelle)) {
            throw new AutomatFehler('Ungültiger Upload.');
        }
        $verzeichnis = Medien::verzeichnis();
        if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0770, true) && !is_dir($verzeichnis)) {
            throw new AutomatFehler('Der Medienspeicher ist nicht beschreibbar.');
        }
        [$endung, $typ] = self::VIDEO_TYPEN[$erkannt];
        $name = bin2hex(random_bytes(16)) . '.' . $endung;
        $ok = $this->istHochgeladen === null ? move_uploaded_file($quelle, $verzeichnis . '/' . $name) : copy($quelle, $verzeichnis . '/' . $name);
        if (!$ok) {
            throw new AutomatFehler('Das Video konnte nicht gespeichert werden.');
        }
        @chmod($verzeichnis . '/' . $name, 0640);

        return ['datei' => $name, 'typ' => $typ];
    }

    /** @return array<string,mixed>|null */
    public function beitrag(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_beitraege WHERE id = ?', [$id]);
    }

    public function beitragLoeschen(int $id, int $anbieterinId): void
    {
        $b = $this->beitrag($id);
        if ($b === null || (int) $b['anbieterin_id'] !== $anbieterinId) {
            return;
        }
        $this->db->ausfuehren('DELETE FROM automat_herzen WHERE beitrag_id = ?', [$id]);
        $this->db->ausfuehren('DELETE FROM automat_kommentare WHERE beitrag_id = ?', [$id]);
        $this->db->ausfuehren('DELETE FROM automat_beitraege WHERE id = ?', [$id]);
        self::dateiWeg($b['bild']);
        self::dateiWeg($b['vorschau']);
        self::dateiWeg($b['video'] ?? null);
    }

    /**
     * Beitraege einer Anbieterin, neueste zuerst, mit Herzen.
     *
     * @return list<array<string,mixed>>
     */
    public function beitraege(int $anbieterinId, ?int $kaeuferId = null, int $grenze = 60): array
    {
        return $this->db->alle(
            'SELECT b.*, (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id) AS herzen,
                    (SELECT COUNT(*) FROM automat_kommentare c WHERE c.beitrag_id = b.id) AS kommentare,
                    (SELECT COUNT(*) FROM automat_folgen f WHERE f.anbieterin_id = b.anbieterin_id AND f.kaeufer_id = ?) AS folge,
                    (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id AND h.kaeufer_id = ?) AS meins
             FROM automat_beitraege b WHERE b.anbieterin_id = ? ORDER BY b.id DESC LIMIT ' . $grenze,
            [$kaeuferId ?? 0, $kaeuferId ?? 0, $anbieterinId]
        );
    }

    /**
     * Ein einzelner Beitrag mit allem, was die Karte braucht. Nur von
     * sichtbaren Profilen.
     *
     * @return array<string,mixed>|null
     */
    public function einBeitrag(int $id, bool $mitTest, ?int $kaeuferId = null): ?array
    {
        return $this->db->eine(
            'SELECT b.*, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am,
                    (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id) AS herzen,
                    (SELECT COUNT(*) FROM automat_kommentare c WHERE c.beitrag_id = b.id) AS kommentare,
                    (SELECT COUNT(*) FROM automat_folgen f WHERE f.anbieterin_id = b.anbieterin_id AND f.kaeufer_id = ?) AS folge,
                    (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id AND h.kaeufer_id = ?) AS meins
             FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
             WHERE b.id = ? AND a.aktiv = 1 AND a.alter_status = ?' . ($mitTest ? '' : ' AND a.ist_test = 0'),
            [$kaeuferId ?? 0, $kaeuferId ?? 0, $id, Anbieterinnen::ALTER_GEPRUEFT]
        );
    }

    /** Herz setzen oder zuruecknehmen. @return bool ob es jetzt gesetzt ist */
    public function herz(int $beitragId, int $kaeuferId): bool
    {
        $da = $this->db->wert('SELECT id FROM automat_herzen WHERE beitrag_id = ? AND kaeufer_id = ?', [$beitragId, $kaeuferId]);
        if ($da !== null) {
            $this->db->ausfuehren('DELETE FROM automat_herzen WHERE id = ?', [(int) $da]);

            return false;
        }
        $this->db->einfuegen('automat_herzen', ['beitrag_id' => $beitragId, 'kaeufer_id' => $kaeuferId, 'angelegt_am' => Zeit::jetzt()]);

        return true;
    }

    // --- Follower ---------------------------------------------------------------

    /** Folgen oder entfolgen. @return bool ob jetzt gefolgt wird */
    public function folgen(int $kaeuferId, int $anbieterinId): bool
    {
        if ((new Verbund($this->db))->istEigenerShop($kaeuferId, $anbieterinId)) {
            throw new AutomatFehler('Das ist dein eigener Shop. Dir selbst kannst du nicht folgen.');
        }
        if (!$this->folgt($kaeuferId, $anbieterinId) && (new Blockaden($this->db))->zwischen($kaeuferId, $anbieterinId)) {
            throw new AutomatFehler('Diesem Profil kannst du gerade nicht folgen.');
        }
        if ($this->folgt($kaeuferId, $anbieterinId)) {
            $this->db->ausfuehren('DELETE FROM automat_folgen WHERE kaeufer_id = ? AND anbieterin_id = ?', [$kaeuferId, $anbieterinId]);

            return false;
        }
        $this->db->einfuegen('automat_folgen', ['kaeufer_id' => $kaeuferId, 'anbieterin_id' => $anbieterinId, 'angelegt_am' => Zeit::jetzt()]);

        return true;
    }

    public function folgt(int $kaeuferId, int $anbieterinId): bool
    {
        return $this->db->wert('SELECT id FROM automat_folgen WHERE kaeufer_id = ? AND anbieterin_id = ?', [$kaeuferId, $anbieterinId]) !== null;
    }

    /** Wem ein Kaeufer folgt, fuer sein Konto. @return list<array<string,mixed>> */
    public function gefolgt(int $kaeuferId): array
    {
        return $this->db->alle(
            "SELECT a.id, a.pseudonym, a.shop_slug, a.profilbild, a.status_text, a.verifiziert_am FROM automat_folgen f
             JOIN automat_anbieterinnen a ON a.id = f.anbieterin_id
             WHERE f.kaeufer_id = ? AND a.aktiv = 1 AND a.alter_status = ? ORDER BY f.id DESC",
            [$kaeuferId, Anbieterinnen::ALTER_GEPRUEFT]
        );
    }

    /** Wer einer Anbieterin folgt, neueste zuerst. Nur fuer sie selbst gedacht. @return list<array<string,mixed>> */
    public function follower(int $anbieterinId): array
    {
        return $this->db->alle(
            'SELECT k.id, k.name, k.profilbild, k.verifiziert_am, f.angelegt_am FROM automat_folgen f
             JOIN automat_kaeufer k ON k.id = f.kaeufer_id WHERE f.anbieterin_id = ? ORDER BY f.id DESC LIMIT 500',
            [$anbieterinId]
        );
    }

    /** @return array{beitraege:int,artikel:int,verkauft:int,follower:int} */
    public function zahlen(int $anbieterinId): array
    {
        $z = fn (string $sql): int => (int) $this->db->wert($sql, [$anbieterinId]);

        return [
            'beitraege' => $z('SELECT COUNT(*) FROM automat_beitraege WHERE anbieterin_id = ?'),
            'artikel' => $z("SELECT COUNT(*) FROM automat_artikel WHERE anbieterin_id = ? AND status IN ('online', 'reserviert')"),
            'verkauft' => $z("SELECT COUNT(*) FROM automat_artikel WHERE anbieterin_id = ? AND status = 'verkauft'")
                + $z("SELECT COUNT(*) FROM automat_stuecke WHERE anbieterin_id = ? AND status = 'verkauft'"),
            'follower' => $z('SELECT COUNT(*) FROM automat_folgen WHERE anbieterin_id = ?'),
        ];
    }

    // --- Timeline ---------------------------------------------------------------

    /**
     * Beitraege aller sichtbaren Anbieterinnen, neueste zuerst.
     *
     * @param int|null $nurGefolgt Kaeufer-ID: dann nur Beitraege von Profilen, denen er folgt
     * @return list<array<string,mixed>>
     */
    public function timeline(bool $mitTest, ?int $kaeuferId = null, ?int $nurGefolgt = null, int $vor = 0, int $grenze = 20): array
    {
        $sql = 'SELECT b.*, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am,
                       (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id) AS herzen,
                       (SELECT COUNT(*) FROM automat_kommentare c WHERE c.beitrag_id = b.id) AS kommentare,
                       (SELECT COUNT(*) FROM automat_folgen f WHERE f.anbieterin_id = b.anbieterin_id AND f.kaeufer_id = ?) AS folge,
                       (SELECT COUNT(*) FROM automat_herzen h WHERE h.beitrag_id = b.id AND h.kaeufer_id = ?) AS meins
                FROM automat_beitraege b JOIN automat_anbieterinnen a ON a.id = b.anbieterin_id
                WHERE a.aktiv = 1 AND a.alter_status = ?' . ($mitTest ? '' : ' AND a.ist_test = 0');
        $werte = [$kaeuferId ?? 0, $kaeuferId ?? 0, Anbieterinnen::ALTER_GEPRUEFT];
        if ($kaeuferId !== null) {
            $sql .= ' AND b.anbieterin_id NOT IN (SELECT anbieterin_id FROM automat_blockaden WHERE kaeufer_id = ?)';
            $werte[] = $kaeuferId;
        }
        if ($nurGefolgt !== null) {
            $sql .= ' AND b.anbieterin_id IN (SELECT anbieterin_id FROM automat_folgen WHERE kaeufer_id = ?)';
            $werte[] = $nurGefolgt;
        }
        if ($vor > 0) {
            $sql .= ' AND b.id < ?';
            $werte[] = $vor;
        }

        return $this->db->alle($sql . ' ORDER BY b.id DESC LIMIT ' . max(1, min(50, $grenze)), $werte);
    }

    // --- Wischen ----------------------------------------------------------------

    /** Umkreise in Kilometern, die sich fuer die Vorschlaege einstellen lassen. */
    public const UMKREISE = [10, 25, 50, 100, 250];

    /**
     * Artikel zum Durchwischen: online, sichtbar, vom Kaeufer noch nicht
     * entschieden, das Neueste zuerst. Mit $mitte nur, was im Umkreis liegt:
     * Es zaehlt der Ort des Artikels, sonst der des Shops. Der eigene Shop
     * fehlt: ueber das Konto des Kaeufers oder ueber $ohneShop.
     *
     * @param array{lat:float,lng:float}|null $mitte
     * @return list<array<string,mixed>>
     */
    public function stapel(bool $mitTest, ?int $kaeuferId, int $grenze = 20, ?array $mitte = null, int $umkreisKm = 50, ?Postleitzahlen $orte = null, ?int $ohneShop = null): array
    {
        $sql = "SELECT r.id, r.anbieterin_id, r.titel, r.preis_cent, r.beschreibung, r.uebergabe, r.lat_e4, r.lng_e4, a.pseudonym, a.shop_slug, a.profilbild, a.verifiziert_am,
                       a.land AS shop_land, a.plz AS shop_plz, COALESCE(r.ort, a.ort) AS ort,
                       (SELECT b.id FROM automat_artikel_bilder b WHERE b.artikel_id = r.id ORDER BY b.reihenfolge ASC, b.id ASC LIMIT 1) AS titelbild
                FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
                WHERE r.status = 'online' AND a.aktiv = 1 AND a.alter_status = ?" . ($mitTest ? '' : ' AND a.ist_test = 0 AND r.ist_test = 0');
        $werte = [Anbieterinnen::ALTER_GEPRUEFT];
        if ($kaeuferId !== null) {
            $sql .= ' AND r.id NOT IN (SELECT artikel_id FROM automat_wischen WHERE kaeufer_id = ?) AND (a.kaeufer_id IS NULL OR a.kaeufer_id <> ?)';
            array_push($werte, $kaeuferId, $kaeuferId);
        }
        if ($ohneShop !== null) {
            $sql .= ' AND r.anbieterin_id <> ?';
            $werte[] = $ohneShop;
        }
        $grenze = max(1, min(40, $grenze));
        if ($mitte === null) {
            return $this->db->alle($sql . ' ORDER BY r.id DESC LIMIT ' . $grenze, $werte);
        }

        $orte ??= new Postleitzahlen();
        $shopOrte = [];
        $nah = [];
        foreach ($this->db->alle($sql . ' ORDER BY r.id DESC LIMIT 500', $werte) as $r) {
            $punkt = $r['lat_e4'] !== null && $r['lng_e4'] !== null ? ['lat' => (int) $r['lat_e4'] / 10000, 'lng' => (int) $r['lng_e4'] / 10000] : null;
            if ($punkt === null && trim((string) ($r['shop_plz'] ?? '')) !== '') {
                $schluessel = $r['shop_land'] . '|' . $r['shop_plz'];
                $shopOrte[$schluessel] ??= $orte->zuPlz((string) $r['shop_plz'], $r['shop_land'] === null ? null : (string) $r['shop_land'])[0] ?? false;
                $punkt = $shopOrte[$schluessel] ?: null;
            }
            if ($punkt === null) {
                continue;
            }
            $r['entfernung'] = Postleitzahlen::entfernung($mitte['lat'], $mitte['lng'], (float) $punkt['lat'], (float) $punkt['lng']);
            if ($r['entfernung'] <= $umkreisKm) {
                $nah[] = $r;
            }
            if (count($nah) >= $grenze) {
                break;
            }
        }

        return $nah;
    }

    /**
     * Was das Konto fuer Entdecken eingestellt hat. Leerer Ort heisst: ueberall.
     *
     * @return array{wo:string,umkreis:int}
     */
    public function umkreis(int $kaeuferId): array
    {
        try {
            $z = $this->db->eine('SELECT entdecken_wo, entdecken_umkreis FROM automat_kaeufer WHERE id = ?', [$kaeuferId]);
        } catch (\Throwable) {
            // Vor der Migration fehlen die Spalten noch.
            $z = null;
        }
        $km = (int) ($z['entdecken_umkreis'] ?? 0);

        return ['wo' => trim((string) ($z['entdecken_wo'] ?? '')), 'umkreis' => in_array($km, self::UMKREISE, true) ? $km : 50];
    }

    /** Merkt sich Ort und Umkreis. Ein leerer Ort schaltet den Umkreis ab. */
    public function umkreisSetzen(int $kaeuferId, string $wo, int $umkreisKm, ?Postleitzahlen $orte = null): void
    {
        $wo = mb_substr(trim($wo), 0, 80);
        if ($wo !== '') {
            $ort = ($orte ?? new Postleitzahlen())->finden($wo)
                ?? throw new AutomatFehler('Diesen Ort kennen wir nicht. Versuch es mit der Postleitzahl.');
            $wo = $ort['plz'] . ' ' . $ort['ort'];
        }
        $this->db->ausfuehren(
            'UPDATE automat_kaeufer SET entdecken_wo = ?, entdecken_umkreis = ? WHERE id = ?',
            [$wo === '' ? null : $wo, in_array($umkreisKm, self::UMKREISE, true) ? $umkreisKm : 50, $kaeuferId]
        );
    }

    public function wischen(int $kaeuferId, int $artikelId, bool $merken): void
    {
        if ($this->db->wert("SELECT id FROM automat_artikel WHERE id = ? AND status IN ('online', 'reserviert', 'verkauft')", [$artikelId]) === null) {
            return;
        }
        $da = $this->db->wert('SELECT id FROM automat_wischen WHERE kaeufer_id = ? AND artikel_id = ?', [$kaeuferId, $artikelId]);
        if ($da !== null) {
            $this->db->ausfuehren('UPDATE automat_wischen SET gemerkt = ? WHERE id = ?', [$merken ? 1 : 0, (int) $da]);

            return;
        }
        $this->db->einfuegen('automat_wischen', ['kaeufer_id' => $kaeuferId, 'artikel_id' => $artikelId, 'gemerkt' => $merken ? 1 : 0, 'angelegt_am' => Zeit::jetzt()]);
    }

    /** Alles Ausgeblendete wieder zeigen, die Merkliste bleibt. */
    public function stapelZuruecksetzen(int $kaeuferId): void
    {
        $this->db->ausfuehren('DELETE FROM automat_wischen WHERE kaeufer_id = ? AND gemerkt = 0', [$kaeuferId]);
    }

    /** @return list<array<string,mixed>> */
    public function merkliste(int $kaeuferId): array
    {
        return $this->db->alle(
            "SELECT r.id, r.titel, r.preis_cent, r.status, a.pseudonym, a.shop_slug,
                    (SELECT b.id FROM automat_artikel_bilder b WHERE b.artikel_id = r.id ORDER BY b.reihenfolge ASC, b.id ASC LIMIT 1) AS titelbild
             FROM automat_wischen w JOIN automat_artikel r ON r.id = w.artikel_id JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id
             WHERE w.kaeufer_id = ? AND w.gemerkt = 1 AND r.status IN ('online', 'reserviert', 'verkauft') AND a.aktiv = 1 AND a.alter_status = ?
             ORDER BY w.id DESC",
            [$kaeuferId, Anbieterinnen::ALTER_GEPRUEFT]
        );
    }
}
