<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Nachrichten zwischen einem Kaeuferkonto und einer Anbieterin. Je Paar
 * gibt es genau eine Unterhaltung; einzelne Nachrichten koennen sich auf
 * einen Artikel beziehen oder eine Kaufanfrage sein.
 *
 * Die Anbieterin sieht nie die E-Mail-Adresse des Kaeufers, nur seinen
 * Anzeigenamen. Sie kann eine Unterhaltung sperren.
 */
final class Chat
{
    public const KAEUFER = 'kaeufer';
    public const ANBIETERIN = 'anbieterin';
    public const MAX_ZEICHEN = 4000;
    /** Nachrichten je Seite und Stunde in einer Unterhaltung. */
    public const MAX_JE_STUNDE = 40;

    /** Nach so vielen Tagen ohne Nachricht liegt eine Unterhaltung im Archiv. */
    public const ARCHIV_TAGE = 14;

    public function __construct(private readonly Database $db)
    {
    }

    /** Findet oder beginnt die Unterhaltung zwischen beiden. */
    public function unterhaltung(int $kaeuferId, int $anbieterinId): int
    {
        $id = $this->db->wert(
            'SELECT id FROM automat_unterhaltungen WHERE kaeufer_id = ? AND anbieterin_id = ?',
            [$kaeuferId, $anbieterinId]
        );
        if ($id !== null) {
            return (int) $id;
        }
        if ((new Verbund($this->db))->istEigenerShop($kaeuferId, $anbieterinId)) {
            throw new AutomatFehler('Das ist dein eigener Shop. Dir selbst kannst du nicht schreiben.');
        }
        $jetzt = Zeit::jetzt();

        return $this->db->einfuegen('automat_unterhaltungen', [
            'kaeufer_id' => $kaeuferId,
            'anbieterin_id' => $anbieterinId,
            'letzte_am' => $jetzt,
            'angelegt_am' => $jetzt,
        ]);
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine(
            'SELECT u.*, a.pseudonym, a.shop_slug, a.verifiziert_am AS shop_verifiziert, k.name AS kaeufer_name, k.verifiziert_am AS kaeufer_verifiziert, k.profilbild AS kaeufer_bild,
                    CASE WHEN a.aktiv = 1 AND a.alter_status = \'geprueft\' THEN a.profilbild ELSE NULL END AS shop_bild
             FROM automat_unterhaltungen u
             JOIN automat_anbieterinnen a ON a.id = u.anbieterin_id
             JOIN automat_kaeufer k ON k.id = u.kaeufer_id
             WHERE u.id = ?',
            [$id]
        );
    }

    /**
     * Profilbild des Gegenuebers: Adresse des Bilds oder null, dazu der Anfangsbuchstabe als Ersatz.
     *
     * @param array<string,mixed> $u
     * @return array{url:?string,buchstabe:string}
     */
    public static function gegenueberBild(array $u, string $ich): array
    {
        if ($ich === self::KAEUFER) {
            $url = empty($u['shop_bild']) ? null : '/shop/bild/profil/' . (int) $u['anbieterin_id'] . '?g=160';
            $name = (string) ($u['pseudonym'] ?? '');
        } else {
            $url = empty($u['kaeufer_bild']) ? null : '/kaeufer/bild/' . (int) $u['kaeufer_id'] . '?g=160';
            $name = self::kaeuferName($u);
        }

        return ['url' => $url, 'buchstabe' => mb_strtoupper(mb_substr($name, 0, 1))];
    }

    public static function kaeuferName(array $u): string
    {
        $name = trim((string) ($u['kaeufer_name'] ?? ''));

        return $name !== '' ? $name : t('automatshop.kaeufer_nr', ['nr' => (string) (int) $u['kaeufer_id']]);
    }

    /**
     * Foto oder Sprachnachricht fuer den Chat annehmen.
     *
     * @param array<string,mixed> $datei ein Eintrag aus $_FILES
     * @param (callable(string):bool)|null $istHochgeladen nur fuer Tests
     * @return array{art:string,datei:string,typ:string}
     */
    public function anhangAnnehmen(array $datei, ?callable $istHochgeladen = null): array
    {
        $fehler = (int) ($datei['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($fehler === UPLOAD_ERR_INI_SIZE || $fehler === UPLOAD_ERR_FORM_SIZE) {
            throw new AutomatFehler('Die Datei ist größer, als der Server annimmt.');
        }
        $quelle = (string) ($datei['tmp_name'] ?? '');
        if ($fehler !== UPLOAD_ERR_OK || !($istHochgeladen ?? static fn (string $p): bool => is_uploaded_file($p))($quelle)) {
            throw new AutomatFehler('Die Datei kam nicht vollständig an.');
        }
        $erkannt = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($quelle);
        if (str_starts_with($erkannt, 'image/')) {
            $bild = (new Profil($this->db, $istHochgeladen))->bildAnnehmen($datei);
            Profil::dateiWeg($bild['vorschau']);

            return ['art' => 'bild', 'datei' => $bild['bild'], 'typ' => 'image/jpeg'];
        }
        if ((int) filesize($quelle) > 5 * 1024 * 1024) {
            throw new AutomatFehler('Sprachnachrichten dürfen höchstens 5 MB groß sein.');
        }
        [$name, $typ] = Audio::speichern($quelle, $istHochgeladen === null);

        return ['art' => 'audio', 'datei' => $name, 'typ' => $typ];
    }

    /** @param array{art:string,datei:string,typ:string}|null $anhang aus anhangAnnehmen() */
    public function senden(int $unterhaltungId, string $von, string $text, ?int $artikelId = null, bool $kaufanfrage = false, ?array $anhang = null): int
    {
        if (!in_array($von, [self::KAEUFER, self::ANBIETERIN], true)) {
            throw new AutomatFehler('Unbekannter Absender.');
        }
        $u = $this->finden($unterhaltungId) ?? throw new AutomatFehler('Unterhaltung nicht gefunden.');
        if ($u['gesperrt_am'] !== null) {
            throw new AutomatFehler($von === self::KAEUFER
                ? 'Diese Unterhaltung wurde beendet. Du kannst keine Nachrichten mehr schicken.'
                : 'Du hast diese Unterhaltung gesperrt. Gib sie zuerst wieder frei.');
        }
        if ((new Blockaden($this->db))->zwischen((int) $u['kaeufer_id'], (int) $u['anbieterin_id'])) {
            throw new AutomatFehler('Zwischen euch ist eine Blockade gesetzt. Nachrichten gehen gerade nicht.');
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        if ($text === '' && $anhang === null) {
            throw new AutomatFehler('Die Nachricht ist leer.');
        }
        if (mb_strlen($text) > self::MAX_ZEICHEN) {
            throw new AutomatFehler('Die Nachricht ist zu lang (höchstens ' . self::MAX_ZEICHEN . ' Zeichen).');
        }
        $grenze = gmdate('Y-m-d H:i:s', time() - 3600);
        $zuletzt = (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_chat_nachrichten WHERE unterhaltung_id = ? AND von = ? AND angelegt_am > ?',
            [$unterhaltungId, $von, $grenze]
        );
        if ($zuletzt >= self::MAX_JE_STUNDE) {
            throw new AutomatFehler('Zu viele Nachrichten in kurzer Zeit. Bitte warte etwas.');
        }
        if ($artikelId !== null) {
            $passt = $this->db->wert('SELECT id FROM automat_artikel WHERE id = ? AND anbieterin_id = ?', [$artikelId, (int) $u['anbieterin_id']]);
            $artikelId = $passt === null ? null : $artikelId;
        }

        $jetzt = Zeit::jetzt();

        return $this->db->transaktion(function () use ($unterhaltungId, $von, $text, $artikelId, $kaufanfrage, $jetzt, $anhang): int {
            $id = $this->db->einfuegen('automat_chat_nachrichten', [
                'unterhaltung_id' => $unterhaltungId,
                'von' => $von,
                'text' => $text,
                'artikel_id' => $artikelId,
                'ist_kaufanfrage' => $kaufanfrage ? 1 : 0,
                'datei' => $anhang['datei'] ?? null,
                'datei_art' => $anhang['art'] ?? null,
                'datei_typ' => $anhang['typ'] ?? null,
                'angelegt_am' => $jetzt,
            ]);
            $spalte = $von === self::KAEUFER ? 'kaeufer_gelesen_am' : 'anbieterin_gelesen_am';
            $this->db->ausfuehren("UPDATE automat_unterhaltungen SET letzte_am = ?, {$spalte} = ? WHERE id = ?", [$jetzt, $jetzt, $unterhaltungId]);

            return $id;
        });
    }

    /** Anhang einer Nachricht dieser Unterhaltung. @return array{pfad:string,typ:string,art:string}|null */
    public function anhang(int $unterhaltungId, int $nachrichtId): ?array
    {
        $n = $this->db->eine('SELECT datei, datei_art, datei_typ FROM automat_chat_nachrichten WHERE id = ? AND unterhaltung_id = ?', [$nachrichtId, $unterhaltungId]);
        if ($n === null || $n['datei'] === null) {
            return null;
        }
        $pfad = $n['datei_art'] === 'audio' ? Audio::pfad((string) $n['datei']) : Medien::pfad((string) $n['datei']);

        return $pfad === null ? null : ['pfad' => $pfad, 'typ' => (string) $n['datei_typ'], 'art' => (string) $n['datei_art']];
    }

    /** @return list<array<string,mixed>> */
    public function nachrichten(int $unterhaltungId): array
    {
        return $this->db->alle(
            'SELECT n.*, r.titel AS artikel_titel, r.preis_cent AS artikel_preis, r.status AS artikel_status
             FROM automat_chat_nachrichten n LEFT JOIN automat_artikel r ON r.id = n.artikel_id
             WHERE n.unterhaltung_id = ? ORDER BY n.id ASC',
            [$unterhaltungId]
        );
    }

    public function gelesen(int $unterhaltungId, string $seite): void
    {
        $spalte = $seite === self::KAEUFER ? 'kaeufer_gelesen_am' : 'anbieterin_gelesen_am';
        $this->db->ausfuehren("UPDATE automat_unterhaltungen SET {$spalte} = ? WHERE id = ?", [Zeit::jetzt(), $unterhaltungId]);
    }

    /** @return list<array<string,mixed>> */
    public function fuerKaeufer(int $kaeuferId): array
    {
        return $this->liste('u.kaeufer_id = ?', $kaeuferId, self::KAEUFER);
    }

    /** @return list<array<string,mixed>> */
    public function fuerAnbieterin(int $anbieterinId): array
    {
        return $this->liste('u.anbieterin_id = ?', $anbieterinId, self::ANBIETERIN);
    }

    /**
     * Ein Postfach fuer alles: was im Shop ankommt und was das Konto selbst
     * an andere Shops geschrieben hat, das Neueste oben. Jede Zeile weiss,
     * von welcher Seite sie stammt und wohin sie fuehrt.
     *
     * @return list<array<string,mixed>>
     */
    public function fuerBeide(int $kaeuferId, int $anbieterinId): array
    {
        $alle = [];
        foreach ($this->fuerAnbieterin($anbieterinId) as $u) {
            $alle[] = $u + ['seite' => self::ANBIETERIN, 'basis' => '/mein-bereich/nachrichten'];
        }
        foreach ($this->fuerKaeufer($kaeuferId) as $u) {
            $alle[] = $u + ['seite' => self::KAEUFER, 'basis' => '/konto/nachrichten'];
        }
        usort($alle, static fn (array $x, array $y): int => strcmp((string) $y['letzte_am'], (string) $x['letzte_am']));

        return $alle;
    }

    /** @return list<array<string,mixed>> */
    private function liste(string $bedingung, int $id, string $seite): array
    {
        $gelesen = $seite === self::KAEUFER ? 'u.kaeufer_gelesen_am' : 'u.anbieterin_gelesen_am';
        $andere = $seite === self::KAEUFER ? self::ANBIETERIN : self::KAEUFER;
        $liste = $this->db->alle(
            "SELECT u.*, a.pseudonym, a.shop_slug, a.verifiziert_am AS shop_verifiziert, k.name AS kaeufer_name, k.verifiziert_am AS kaeufer_verifiziert, k.profilbild AS kaeufer_bild,
                    CASE WHEN a.aktiv = 1 AND a.alter_status = 'geprueft' THEN a.profilbild ELSE NULL END AS shop_bild,
                    (SELECT COUNT(*) FROM automat_chat_nachrichten n WHERE n.unterhaltung_id = u.id AND n.von = ?
                       AND ({$gelesen} IS NULL OR n.angelegt_am > {$gelesen})) AS ungelesen,
                    (SELECT n.text FROM automat_chat_nachrichten n WHERE n.unterhaltung_id = u.id ORDER BY n.id DESC LIMIT 1) AS letzte_text,
                    (SELECT n.artikel_id FROM automat_chat_nachrichten n WHERE n.unterhaltung_id = u.id AND n.artikel_id IS NOT NULL ORDER BY n.id DESC LIMIT 1) AS bezug_id
             FROM automat_unterhaltungen u
             JOIN automat_anbieterinnen a ON a.id = u.anbieterin_id
             JOIN automat_kaeufer k ON k.id = u.kaeufer_id
             WHERE {$bedingung} AND EXISTS (SELECT 1 FROM automat_chat_nachrichten n WHERE n.unterhaltung_id = u.id)
             ORDER BY u.letzte_am DESC",
            [$andere, $id]
        );

        return $this->mitBezug($liste, $seite);
    }

    /**
     * Haengt an jede Unterhaltung den Artikel, um den es zuletzt ging, und ob sie im Archiv liegt.
     *
     * Ins Archiv rutscht eine Unterhaltung nach 14 Tagen ohne Nachricht, oder wenn der Artikel
     * weg ist und seither niemand mehr geschrieben hat. Ungelesenes bleibt immer vorn.
     *
     * @param list<array<string,mixed>> $liste
     * @return list<array<string,mixed>>
     */
    private function mitBezug(array $liste, string $seite): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (array $u): int => (int) ($u['bezug_id'] ?? 0), $liste))));
        $artikel = [];
        if ($ids !== []) {
            $zeilen = $this->db->alle(
                'SELECT r.id, r.titel, r.status, r.geaendert_am,
                        (SELECT b.id FROM automat_artikel_bilder b WHERE b.artikel_id = r.id ORDER BY b.reihenfolge ASC, b.id ASC LIMIT 1) AS bild
                 FROM automat_artikel r WHERE r.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                $ids
            );
            foreach ($zeilen as $r) {
                $artikel[(int) $r['id']] = $r;
            }
        }
        $grenze = gmdate('Y-m-d H:i:s', time() - self::ARCHIV_TAGE * 86400);

        foreach ($liste as &$u) {
            $bezugId = (int) ($u['bezug_id'] ?? 0);
            $r = $artikel[$bezugId] ?? null;
            $u['bezug'] = null;
            $weg = false;
            if ($bezugId > 0) {
                $status = $r === null ? null : (string) $r['status'];
                $da = in_array($status, [Shop::ONLINE, Shop::RESERVIERT], true);
                // Geht nach dem Verkauf noch etwas hin und her, bleibt die Unterhaltung vorn.
                $weg = !$da && ($r === null || (string) $u['letzte_am'] <= (string) ($r['geaendert_am'] ?? ''));
                if ($r !== null) {
                    $oeffentlich = $da || $status === Shop::VERKAUFT;
                    $bild = $r['bild'] === null ? null : (int) $r['bild'];
                    $u['bezug'] = [
                        'id' => $bezugId,
                        'titel' => (string) $r['titel'],
                        'da' => $da,
                        'bild' => $bild === null ? null : ($seite === self::ANBIETERIN
                            ? '/mein-bereich/artikel-bild/' . $bild . '?g=160'
                            : ($oeffentlich ? '/shop/bild/' . $bild . '?g=160' : null)),
                    ];
                }
            }
            $u['artikel_weg'] = $weg;
            $u['archiviert'] = (int) $u['ungelesen'] === 0 && ($weg || (string) $u['letzte_am'] < $grenze);
        }
        unset($u);

        return $liste;
    }

    /**
     * Teilt die Liste in Posteingang und Archiv, fuer die Ansicht.
     *
     * @param list<array<string,mixed>> $alle
     * @return array{liste:list<array<string,mixed>>,archiv:bool,imArchiv:int,gesamt:int}
     */
    public static function aufteilen(array $alle, bool $archiv): array
    {
        $alt = array_values(array_filter($alle, static fn (array $u): bool => !empty($u['archiviert'])));
        $neu = array_values(array_filter($alle, static fn (array $u): bool => empty($u['archiviert'])));

        return ['liste' => $archiv ? $alt : $neu, 'archiv' => $archiv, 'imArchiv' => count($alt), 'gesamt' => count($alle)];
    }

    public function ungelesen(string $seite, int $id): int
    {
        return array_sum(array_map(
            static fn (array $u): int => (int) $u['ungelesen'],
            $seite === self::KAEUFER ? $this->fuerKaeufer($id) : $this->fuerAnbieterin($id)
        ));
    }

    public function sperren(int $unterhaltungId, bool $gesperrt): void
    {
        $this->db->ausfuehren('UPDATE automat_unterhaltungen SET gesperrt_am = ? WHERE id = ?', [$gesperrt ? Zeit::jetzt() : null, $unterhaltungId]);
    }

    /** Fuer den Adminbereich: Zahl der Unterhaltungen und Nachrichten. @return array{unterhaltungen:int,nachrichten:int} */
    public function zahlen(): array
    {
        return [
            'unterhaltungen' => (int) $this->db->wert('SELECT COUNT(*) FROM automat_unterhaltungen'),
            'nachrichten' => (int) $this->db->wert('SELECT COUNT(*) FROM automat_chat_nachrichten'),
        ];
    }
}
