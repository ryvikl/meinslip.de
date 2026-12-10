<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Physische Stuecke und ihr QR-Code.
 *
 * Der Code hat 22 Zeichen aus 31 Symbolen, gut 100 Bit Zufall. Erraten ist
 * damit ausgeschlossen. Eingeloest wird ausschliesslich per POST: Ein
 * Seitenaufruf, ein Messenger, der eine Linkvorschau baut, oder ein
 * Sicherheitsscanner verbrauchen den Code nicht.
 *
 * Eingeloest wird fuer ein Kaeuferkonto. Wer mit diesem Konto angemeldet ist,
 * kann den Inhalt auf jedem Geraet wieder oeffnen, alle anderen nicht.
 */
final class Stuecke
{
    public const ENTWURF = 'entwurf';
    /** Bei uns angekommen und gegengescannt, aber noch nicht im Automaten. */
    public const EINGEGANGEN = 'eingegangen';
    public const IM_AUTOMAT = 'im_automat';
    public const VERKAUFT = 'verkauft';
    public const ARCHIVIERT = 'archiviert';

    public const STATUS = [
        self::ENTWURF => 'Entwurf',
        self::EINGEGANGEN => 'Angekommen',
        self::IM_AUTOMAT => 'Im Automaten',
        self::VERKAUFT => 'Verkauft',
        self::ARCHIVIERT => 'Archiviert',
    ];

    private const ALPHABET = '23456789abcdefghjkmnpqrstuvwxyz';
    private const CODE_LAENGE = 22;

    public function __construct(private readonly Database $db)
    {
    }

    public static function neuerCode(): string
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::CODE_LAENGE; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    /** Nur Zeichen aus dem Alphabet in der richtigen Laenge. Spart Datenbankabfragen fuer Muell. */
    public static function codeFormGueltig(string $code): bool
    {
        return strlen($code) === self::CODE_LAENGE
            && strspn($code, self::ALPHABET) === self::CODE_LAENGE;
    }

    /** @return list<array<string,mixed>> */
    public function alle(?string $status = null, ?int $standortId = null): array
    {
        $sql = 'SELECT s.*, a.pseudonym, a.alter_status, o.name AS standort_name, (SELECT COUNT(*) FROM automat_medien m WHERE m.stueck_id = s.id) AS medien_anzahl,
                (SELECT r.titel FROM automat_artikel r WHERE r.id = s.artikel_id) AS artikel_titel,
                (SELECT COUNT(*) FROM automat_anfragen q WHERE q.stueck_id = s.id) AS anfragen,
                (SELECT COUNT(*) FROM automat_anfragen q WHERE q.stueck_id = s.id AND q.erledigt = 0) AS anfragen_offen
                FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
                LEFT JOIN automat_standorte o ON o.id = s.standort_id WHERE 1 = 1';
        $werte = [];
        if ($status !== null && array_key_exists($status, self::STATUS)) {
            $sql .= ' AND s.status = ?';
            $werte[] = $status;
        }
        if ($standortId !== null) {
            $sql .= ' AND s.standort_id = ?';
            $werte[] = $standortId;
        }

        return $this->db->alle($sql . ' ORDER BY s.id DESC', $werte);
    }

    /**
     * Was an diesen Automaten unterwegs ist, angekommen ist oder drin liegt.
     *
     * @param list<int> $standortIds
     * @return list<array<string,mixed>>
     */
    public function fuerStandorte(array $standortIds): array
    {
        if ($standortIds === []) {
            return [];
        }

        return $this->db->alle(
            'SELECT s.id, s.artikelnummer, s.status, s.standort_id, s.preis_cent, a.pseudonym, o.name AS standort_name,
             (SELECT r.titel FROM automat_artikel r WHERE r.id = s.artikel_id) AS artikel_titel
             FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             LEFT JOIN automat_standorte o ON o.id = s.standort_id
             WHERE s.status IN (?, ?, ?) AND s.standort_id IN (' . implode(',', array_fill(0, count($standortIds), '?')) . ')
             ORDER BY s.id DESC',
            array_merge([self::ENTWURF, self::EINGEGANGEN, self::IM_AUTOMAT], array_map('intval', $standortIds))
        );
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine(
            'SELECT s.*, a.pseudonym, a.alter_status, a.vorstellung, a.aktiv AS anbieterin_aktiv, o.name AS standort_name,
             (SELECT r.titel FROM automat_artikel r WHERE r.id = s.artikel_id) AS artikel_titel,
             (SELECT COUNT(*) FROM automat_medien m WHERE m.stueck_id = s.id) AS medien_anzahl
             FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             LEFT JOIN automat_standorte o ON o.id = s.standort_id WHERE s.id = ?',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public function perCode(string $code): ?array
    {
        if (!self::codeFormGueltig($code)) {
            return null;
        }

        return $this->db->eine(
            'SELECT s.*, a.pseudonym, a.alter_status, a.vorstellung, a.aktiv AS anbieterin_aktiv, o.name AS standort_name,
             (SELECT r.titel FROM automat_artikel r WHERE r.id = s.artikel_id) AS artikel_titel,
             (SELECT COUNT(*) FROM automat_medien m WHERE m.stueck_id = s.id) AS medien_anzahl
             FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             LEFT JOIN automat_standorte o ON o.id = s.standort_id WHERE s.code = ?',
            [$code]
        );
    }

    public function naechsteArtikelnummer(): string
    {
        $hoechste = 0;
        foreach ($this->db->alle("SELECT artikelnummer FROM automat_stuecke WHERE artikelnummer LIKE 'MS-%'") as $z) {
            $hoechste = max($hoechste, (int) substr((string) $z['artikelnummer'], 3));
        }

        return sprintf('MS-%04d', $hoechste + 1);
    }

    /** @param array<string,mixed> $daten */
    public function anlegen(array $daten, bool $istTest = false): int
    {
        $werte = $this->pruefen($daten);

        return $this->db->einfuegen('automat_stuecke', $werte + [
            'code' => $this->eindeutigerCode(),
            'audio_datei' => null,
            'audio_typ' => null,
            'status' => self::ENTWURF,
            'ist_test' => $istTest ? 1 : 0,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @param array<string,mixed> $daten */
    public function aendern(int $id, array $daten): void
    {
        $bisher = $this->finden($id) ?? throw new AutomatFehler('Stück nicht gefunden.');
        $werte = $this->pruefen($daten, $bisher);

        $this->db->ausfuehren(
            'UPDATE automat_stuecke SET anbieterin_id = :anbieterin_id, standort_id = :standort_id, artikelnummer = :artikelnummer,
             preis_cent = :preis_cent, nachricht_text = :nachricht_text, fach = :fach, notiz_intern = :notiz_intern
             WHERE id = :id',
            $werte + ['id' => $id]
        );
    }

    /** Stuecke einer Anbieterin fuer ihren eigenen Bereich. @return list<array<string,mixed>> */
    public function vonAnbieterin(int $anbieterinId): array
    {
        return $this->db->alle(
            'SELECT s.id, s.artikelnummer, s.status, s.eingeloest_am, s.im_automat_am, s.nachricht_text, s.audio_datei, s.ist_test, s.artikel_id,
             o.name AS standort_name, (SELECT r.titel FROM automat_artikel r WHERE r.id = s.artikel_id) AS artikel_titel,
             (SELECT COUNT(*) FROM automat_medien m WHERE m.stueck_id = s.id) AS medien_anzahl,
             (SELECT COUNT(*) FROM automat_anfragen q WHERE q.stueck_id = s.id) AS anfragen
             FROM automat_stuecke s LEFT JOIN automat_standorte o ON o.id = s.standort_id
             WHERE s.anbieterin_id = ? ORDER BY s.id DESC',
            [$anbieterinId]
        );
    }

    /**
     * Die Anbieterin bearbeitet ihre Nachricht selbst, aber nur solange das
     * Stueck ein Entwurf ist. Danach prueft der Admin und legt es in den
     * Automaten; ab da bleibt der Inhalt so, wie er geprueft wurde.
     *
     * @param array<string,mixed> $stueck
     */
    public static function anbieterinDarfBearbeiten(array $stueck, int $anbieterinId): bool
    {
        return (int) $stueck['anbieterin_id'] === $anbieterinId
            && in_array($stueck['status'], [self::ENTWURF, self::EINGEGANGEN], true)
            && $stueck['eingeloest_am'] === null;
    }

    public function nachrichtSetzen(int $id, string $text): void
    {
        $text = trim(str_replace("\r\n", "\n", $text));
        if (mb_strlen($text) > 5000) {
            throw new AutomatFehler('Die Nachricht darf höchstens 5000 Zeichen lang sein.');
        }
        $this->db->ausfuehren('UPDATE automat_stuecke SET nachricht_text = ? WHERE id = ?', [$text, $id]);
    }

    public function audioSetzen(int $id, ?string $datei, ?string $typ): void
    {
        $this->db->ausfuehren(
            'UPDATE automat_stuecke SET audio_datei = ?, audio_typ = ? WHERE id = ?',
            [$datei, $typ, $id]
        );
    }

    /**
     * Statuswechsel aus dem Adminbereich.
     *
     * In den Automaten darf nur, was eine geprueft volljaehrige Anbieterin
     * hat und einen Inhalt traegt. Sonst laege dort ein Stueck, dessen
     * QR-Code ins Leere fuehrt.
     */
    public function statusSetzen(int $id, string $status): void
    {
        $stueck = $this->finden($id) ?? throw new AutomatFehler('Stück nicht gefunden.');
        if (!array_key_exists($status, self::STATUS)) {
            throw new AutomatFehler('Unbekannter Status.');
        }

        if (in_array($status, [self::IM_AUTOMAT, self::VERKAUFT], true)) {
            if ($stueck['alter_status'] !== Anbieterinnen::ALTER_GEPRUEFT) {
                throw new AutomatFehler('Die Volljährigkeit der Anbieterin ist noch nicht als geprüft markiert.');
            }
            if (!self::hatInhalt($stueck)) {
                throw new AutomatFehler('Das Stück braucht zuerst eine Textnachricht oder eine Audiodatei.');
            }
        }

        $jetzt = Zeit::jetzt();
        $this->db->ausfuehren(
            'UPDATE automat_stuecke SET status = ?,
             im_automat_am = CASE WHEN ? = ? AND im_automat_am IS NULL THEN ? ELSE im_automat_am END,
             verkauft_am = CASE WHEN ? = ? AND verkauft_am IS NULL THEN ? ELSE verkauft_am END
             WHERE id = ?',
            [$status, $status, self::IM_AUTOMAT, $jetzt, $status, self::VERKAUFT, $jetzt, $id]
        );
    }

    /** Neuer Code, etwa wenn ein Etikett verloren ging. Nur solange nicht eingeloest. */
    public function codeErneuern(int $id): void
    {
        $stueck = $this->finden($id) ?? throw new AutomatFehler('Stück nicht gefunden.');
        if ($stueck['eingeloest_am'] !== null) {
            throw new AutomatFehler('Der Code wurde bereits eingelöst und lässt sich nicht mehr ersetzen.');
        }
        $this->db->ausfuehren('UPDATE automat_stuecke SET code = ? WHERE id = ?', [$this->eindeutigerCode(), $id]);
    }

    /** @param array<string,mixed> $stueck */
    public static function hatInhalt(array $stueck): bool
    {
        return trim((string) ($stueck['nachricht_text'] ?? '')) !== ''
            || !empty($stueck['audio_datei'])
            || (int) ($stueck['medien_anzahl'] ?? 0) > 0;
    }

    /**
     * Ob ein Kaeufer die Nachricht einloesen darf.
     *
     * @param array<string,mixed> $stueck
     */
    public static function einloesbar(array $stueck): bool
    {
        return in_array($stueck['status'], [self::IM_AUTOMAT, self::VERKAUFT], true)
            && $stueck['alter_status'] === Anbieterinnen::ALTER_GEPRUEFT
            && self::hatInhalt($stueck);
    }

    /**
     * Loest den Code fuer ein Kaeuferkonto ein. Der UPDATE mit Bedingung ist
     * die eigentliche Sperre: Zwei gleichzeitige Klicks koennen nicht beide
     * gewinnen.
     */
    public function einloesen(int $id, int $kaeuferId): bool
    {
        $jetzt = Zeit::jetzt();

        $geaendert = $this->db->ausfuehren(
            'UPDATE automat_stuecke SET eingeloest_am = ?, kaeufer_id = ?, status = ?,
             verkauft_am = CASE WHEN verkauft_am IS NULL THEN ? ELSE verkauft_am END
             WHERE id = ? AND eingeloest_am IS NULL AND status IN (?, ?)',
            [$jetzt, $kaeuferId, self::VERKAUFT, $jetzt, $id, self::IM_AUTOMAT, self::VERKAUFT]
        )->rowCount();

        if ($geaendert !== 1) {
            return false;
        }
        $this->artikelVerkauft($id);
        $this->protokollieren($id, 'eingeloest');

        return true;
    }

    /** @param array<string,mixed> $stueck */
    public static function gehoert(array $stueck, ?int $kaeuferId): bool
    {
        return $kaeuferId !== null && $stueck['eingeloest_am'] !== null && (int) ($stueck['kaeufer_id'] ?? 0) === $kaeuferId;
    }

    // --- Artikel aus dem Shop im Automaten -----------------------------------

    /**
     * Die Anbieterin meldet einen ihrer Artikel fuer einen Automaten an. Es
     * entsteht ein Stueck mit eigenem QR-Code; der Artikel bleibt, wie er ist.
     * Der Automat steht damit fest: Dessen Mitarbeiter nehmen das Stueck an.
     *
     * @param array<string,mixed> $artikel
     */
    public function ausArtikel(array $artikel, int $standortId): int
    {
        if ($this->db->wert('SELECT COUNT(*) FROM automat_standorte WHERE id = ? AND aktiv = 1', [$standortId]) == 0) {
            throw new AutomatFehler('Bitte einen Automaten auswählen.');
        }
        if ((string) $artikel['status'] === Shop::VERKAUFT) {
            throw new AutomatFehler('Verkaufte Artikel gehen nicht mehr in den Automaten.');
        }
        if ($this->zuArtikel((int) $artikel['id']) !== null) {
            throw new AutomatFehler('Dieser Artikel ist schon für den Automaten angemeldet.');
        }

        return $this->db->einfuegen('automat_stuecke', [
            'anbieterin_id' => (int) $artikel['anbieterin_id'],
            'artikel_id' => (int) $artikel['id'],
            'standort_id' => $standortId,
            'artikelnummer' => $this->naechsteArtikelnummer(),
            'preis_cent' => (int) $artikel['preis_cent'],
            'code' => $this->eindeutigerCode(),
            'nachricht_text' => '',
            'notiz_intern' => '',
            'status' => self::ENTWURF,
            'ist_test' => (int) ($artikel['ist_test'] ?? 0),
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** Das laufende Stueck zu einem Artikel. Archivierte zaehlen nicht. @return array<string,mixed>|null */
    public function zuArtikel(int $artikelId): ?array
    {
        return $this->zuArtikeln([$artikelId])[$artikelId] ?? null;
    }

    /**
     * @param list<int> $artikelIds
     * @return array<int,array<string,mixed>> Artikel-ID => Stueck
     */
    public function zuArtikeln(array $artikelIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $artikelIds))));
        if ($ids === []) {
            return [];
        }
        $zeilen = $this->db->alle(
            'SELECT s.id, s.artikel_id, s.artikelnummer, s.status, s.code, s.standort_id, s.nachricht_text, s.audio_datei, o.name AS standort_name,
             (SELECT COUNT(*) FROM automat_medien m WHERE m.stueck_id = s.id) AS medien_anzahl
             FROM automat_stuecke s LEFT JOIN automat_standorte o ON o.id = s.standort_id
             WHERE s.status <> ? AND s.artikel_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY s.id ASC',
            array_merge([self::ARCHIVIERT], $ids)
        );
        $aus = [];
        foreach ($zeilen as $z) {
            $aus[(int) $z['artikel_id']] = $z;
        }

        return $aus;
    }

    /** Solange das Stueck noch bei der Anbieterin liegt, kann sie es zurueckziehen. */
    public function zurueckziehen(int $id, int $anbieterinId): void
    {
        $geaendert = $this->db->ausfuehren(
            'UPDATE automat_stuecke SET status = ? WHERE id = ? AND anbieterin_id = ? AND status = ? AND artikel_id IS NOT NULL',
            [self::ARCHIVIERT, $id, $anbieterinId, self::ENTWURF]
        )->rowCount();
        if ($geaendert !== 1) {
            throw new AutomatFehler('Das Stück ist schon bei uns angekommen und lässt sich nicht mehr zurückziehen.');
        }
        $this->protokollieren($id, 'zurueckgezogen');
    }

    /** Der Admin hat das Stueck in der Hand und scannt es gegen. */
    public function eingangBestaetigen(int $id): void
    {
        $geaendert = $this->db->ausfuehren(
            'UPDATE automat_stuecke SET status = ?, eingegangen_am = ? WHERE id = ? AND status = ?',
            [self::EINGEGANGEN, Zeit::jetzt(), $id, self::ENTWURF]
        )->rowCount();
        if ($geaendert !== 1) {
            throw new AutomatFehler('Der Eingang lässt sich nur für angemeldete Stücke bestätigen.');
        }
        $this->protokollieren($id, 'eingegangen');
    }

    /** Legt das Stueck in einen Automaten. Es gelten die Regeln von statusSetzen(). */
    public function einlegen(int $id, int $standortId): void
    {
        if ($this->db->wert('SELECT COUNT(*) FROM automat_standorte WHERE id = ?', [$standortId]) == 0) {
            throw new AutomatFehler('Unbekannter Automat.');
        }
        $stueck = $this->finden($id) ?? throw new AutomatFehler('Stück nicht gefunden.');
        if (!in_array($stueck['status'], [self::ENTWURF, self::EINGEGANGEN, self::IM_AUTOMAT], true)) {
            throw new AutomatFehler('Dieses Stück ist verkauft oder archiviert.');
        }
        $this->db->transaktion(function () use ($id, $standortId): void {
            $this->db->ausfuehren('UPDATE automat_stuecke SET standort_id = ? WHERE id = ?', [$standortId, $id]);
            $this->statusSetzen($id, self::IM_AUTOMAT);
        });
        $this->protokollieren($id, 'eingelegt');
    }

    /**
     * Der erste Scan eines Stuecks aus dem Automaten heisst: Es wurde gekauft.
     * Auch hier entscheidet der UPDATE mit Bedingung, wer der Erste war.
     */
    public function alsVerkauftMerken(int $id): bool
    {
        $jetzt = Zeit::jetzt();
        $geaendert = $this->db->ausfuehren(
            'UPDATE automat_stuecke SET status = ?, verkauft_am = CASE WHEN verkauft_am IS NULL THEN ? ELSE verkauft_am END WHERE id = ? AND status = ?',
            [self::VERKAUFT, $jetzt, $id, self::IM_AUTOMAT]
        )->rowCount();
        if ($geaendert !== 1) {
            return false;
        }
        $this->artikelVerkauft($id);
        $this->protokollieren($id, 'verkauft');

        return true;
    }

    private function artikelVerkauft(int $stueckId): void
    {
        $this->db->ausfuehren(
            'UPDATE automat_artikel SET status = ?, geaendert_am = ? WHERE id = (SELECT artikel_id FROM automat_stuecke WHERE id = ?)',
            [Shop::VERKAUFT, Zeit::jetzt(), $stueckId]
        );
    }

    public function protokollieren(int $stueckId, string $art): void
    {
        $this->db->einfuegen('automat_ereignisse', [
            'stueck_id' => $stueckId,
            'art' => $art,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function ereignisse(int $stueckId): array
    {
        return $this->db->alle(
            'SELECT art, angelegt_am FROM automat_ereignisse WHERE stueck_id = ? ORDER BY id DESC LIMIT 100',
            [$stueckId]
        );
    }

    /** Weitere Stuecke derselben Anbieterin, die gerade im Automaten liegen. */
    public function weitereImAutomaten(int $anbieterinId, int $ausserStueck, bool $mitTest): int
    {
        return (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_stuecke WHERE anbieterin_id = ? AND id <> ? AND status = ?'
            . ($mitTest ? '' : ' AND ist_test = 0'),
            [$anbieterinId, $ausserStueck, self::IM_AUTOMAT]
        );
    }

    /** Wie viele Stuecke gerade im Automaten liegen. Fuer die Startseite. */
    public function imAutomaten(bool $mitTest): int
    {
        return (int) $this->db->wert(
            'SELECT COUNT(*) FROM automat_stuecke WHERE status = ?' . ($mitTest ? '' : ' AND ist_test = 0'),
            [self::IM_AUTOMAT]
        );
    }

    /** @return array<string,int> */
    public function zahlen(): array
    {
        $zahlen = array_fill_keys(array_keys(self::STATUS), 0);
        foreach ($this->db->alle('SELECT status, COUNT(*) AS n FROM automat_stuecke GROUP BY status') as $z) {
            $zahlen[(string) $z['status']] = (int) $z['n'];
        }
        $zahlen['eingeloest'] = (int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE eingeloest_am IS NOT NULL');

        return $zahlen;
    }

    /**
     * @param array<string,mixed> $daten
     * @param array<string,mixed>|null $bisher
     * @return array<string,mixed>
     */
    private function pruefen(array $daten, ?array $bisher = null): array
    {
        $anbieterinId = (int) ($daten['anbieterin_id'] ?? 0);
        if ($this->db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE id = ?', [$anbieterinId]) == 0) {
            throw new AutomatFehler('Bitte eine Anbieterin auswählen.');
        }

        $standortId = (int) ($daten['standort_id'] ?? 0);
        if ($standortId > 0 && $this->db->wert('SELECT COUNT(*) FROM automat_standorte WHERE id = ?', [$standortId]) == 0) {
            throw new AutomatFehler('Unbekannter Standort.');
        }

        $artikelnummer = strtoupper(trim((string) ($daten['artikelnummer'] ?? '')));
        if ($artikelnummer === '') {
            $artikelnummer = $bisher['artikelnummer'] ?? $this->naechsteArtikelnummer();
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9\-]{0,29}$/', $artikelnummer)) {
            throw new AutomatFehler('Artikelnummer: nur Buchstaben, Ziffern und Bindestrich, höchstens 30 Zeichen.');
        }
        $doppelt = $this->db->wert(
            'SELECT COUNT(*) FROM automat_stuecke WHERE artikelnummer = ? AND id <> ?',
            [$artikelnummer, (int) ($bisher['id'] ?? 0)]
        );
        if ((int) $doppelt > 0) {
            throw new AutomatFehler('Diese Artikelnummer ist bereits vergeben.');
        }

        $preis = $daten['preis_cent'] ?? null;
        if (!is_int($preis) || $preis < 0) {
            throw new AutomatFehler('Bitte einen gültigen Preis angeben.');
        }

        $text = trim(str_replace("\r\n", "\n", (string) ($daten['nachricht_text'] ?? '')));
        if (mb_strlen($text) > 5000) {
            throw new AutomatFehler('Die Nachricht darf höchstens 5000 Zeichen lang sein.');
        }

        return [
            'anbieterin_id' => $anbieterinId,
            'standort_id' => $standortId > 0 ? $standortId : null,
            'artikelnummer' => $artikelnummer,
            'preis_cent' => $preis,
            'nachricht_text' => $text,
            'fach' => mb_substr(trim((string) ($daten['fach'] ?? '')), 0, 20) ?: null,
            'notiz_intern' => mb_substr(trim((string) ($daten['notiz_intern'] ?? '')), 0, 2000),
        ];
    }

    private function eindeutigerCode(): string
    {
        do {
            $code = self::neuerCode();
        } while ((int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE code = ?', [$code]) > 0);

        return $code;
    }
}
