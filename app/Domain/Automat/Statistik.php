<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Eigene Besucherstatistik: erfassen und auswerten.
 *
 * Gespeichert werden zufaellige Kennungen aus dem Browser, Pfade ohne
 * Abfrageteil, die Herkunft als reiner Hostname und die Geraeteklasse aus der
 * Fensterbreite. Keine IP-Adresse, keine Browserkennung, keine Eingaben aus
 * Formularen. Der Code eines Stuecks wird aus dem Pfad entfernt (/s/*), damit
 * in der Statistik nichts steht, womit sich eine Nachricht oeffnen liesse.
 */
final class Statistik
{
    public const AUFBEWAHRUNG_TAGE = 400;
    public const EINWILLIGUNG_COOKIE = 'ms_einwilligung';
    public const EINWILLIGUNG_WERT = 'statistik-1';

    private const ARTEN = ['seite', 'aktiv', 'scroll', 'klick', 'wut'];
    private const MAX_EREIGNISSE = 40;
    private const ZONE = 'Europe/Berlin';

    public function __construct(private readonly Database $db)
    {
    }

    // --- Erfassen ---------------------------------------------------------

    /** Pfad ohne Abfrageteil, gekuerzt, Codes entfernt. */
    public static function pfad(string $roh): string
    {
        $pfad = (string) parse_url($roh, PHP_URL_PATH);
        $pfad = '/' . trim(preg_replace('~[^A-Za-z0-9/_.\-]~', '', $pfad) ?? '', '/');
        $pfad = preg_replace('~^/s/[^/]+~', '/s/*', $pfad) ?? $pfad;
        $pfad = preg_replace('~^/vorschau/[^/]+~', '/vorschau/*', $pfad) ?? $pfad;
        $pfad = preg_replace('~/\d+(?=/|$)~', '/*', $pfad) ?? $pfad;

        return mb_substr($pfad, 0, 200);
    }

    public static function istBot(string $kennung): bool
    {
        return $kennung === '' || preg_match('~bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless|lighthouse|facebookexternalhit|whatsapp|telegram~i', $kennung) === 1;
    }

    /** Zaehlt einen Seitenaufruf ohne jede Kennung. */
    public function reichweite(string $pfad, ?string $tag = null): void
    {
        $tag ??= (new \DateTimeImmutable('now', new \DateTimeZone(self::ZONE)))->format('Y-m-d');
        $pfad = self::pfad($pfad);
        $geaendert = $this->db->ausfuehren('UPDATE web_reichweite SET aufrufe = aufrufe + 1 WHERE tag = ? AND pfad = ?', [$tag, $pfad])->rowCount();
        if ($geaendert === 0) {
            try {
                $this->db->einfuegen('web_reichweite', ['tag' => $tag, 'pfad' => $pfad, 'aufrufe' => 1]);
            } catch (\Throwable) {
                $this->db->ausfuehren('UPDATE web_reichweite SET aufrufe = aufrufe + 1 WHERE tag = ? AND pfad = ?', [$tag, $pfad]);
            }
        }
    }

    /**
     * Nimmt einen Stapel Ereignisse aus dem Browser an.
     *
     * @param array<string,mixed> $stapel {vid, sid, meta:{herkunft, abfrage, breite, sprache}, ereignisse:[{id, art, pfad, ...}]}
     * @param array{art:string,id:int}|null $konto angemeldetes Konto, falls vorhanden
     * @return int Zahl der neu gespeicherten Ereignisse
     */
    public function erfassen(array $stapel, string $eigenerHost = '', ?array $konto = null, ?string $jetzt = null): int
    {
        $vid = (string) ($stapel['vid'] ?? '');
        $sid = (string) ($stapel['sid'] ?? '');
        $ereignisse = $stapel['ereignisse'] ?? null;
        if (!self::kennungGueltig($vid) || !self::kennungGueltig($sid) || !is_array($ereignisse) || $ereignisse === []) {
            return 0;
        }
        $jetzt ??= Zeit::jetzt();
        $meta = is_array($stapel['meta'] ?? null) ? $stapel['meta'] : [];

        $sauber = [];
        foreach (array_slice($ereignisse, 0, self::MAX_EREIGNISSE) as $e) {
            $e = is_array($e) ? self::ereignis($e) : null;
            if ($e !== null) {
                $sauber[] = $e;
            }
        }
        if ($sauber === []) {
            return 0;
        }

        return (int) $this->db->transaktion(function () use ($vid, $sid, $meta, $sauber, $eigenerHost, $konto, $jetzt): int {
            $neu = ['seite' => 0, 'klick' => 0, 'aktiv' => 0];
            $gespeichert = 0;
            $ersterPfad = null;
            $letzterPfad = null;
            foreach ($sauber as $e) {
                $da = $this->db->wert('SELECT id FROM web_ereignisse WHERE sitzung = ? AND client_id = ?', [$sid, $e['id']]);
                if ($da !== null && $da !== false) {
                    continue;
                }
                $this->db->einfuegen('web_ereignisse', [
                    'sitzung' => $sid, 'besucher' => $vid, 'zeit' => $jetzt, 'art' => $e['art'],
                    'pfad' => $e['pfad'], 'daten' => json_encode($e['daten'], JSON_UNESCAPED_UNICODE), 'client_id' => $e['id'],
                ]);
                $gespeichert++;
                if ($e['art'] === 'seite') {
                    $neu['seite']++;
                    $ersterPfad ??= $e['pfad'];
                    $letzterPfad = $e['pfad'];
                } elseif ($e['art'] === 'klick') {
                    $neu['klick']++;
                } elseif ($e['art'] === 'aktiv') {
                    $neu['aktiv'] += (int) ($e['daten']['ms'] ?? 0);
                }
            }
            if ($gespeichert === 0) {
                return 0;
            }

            $sitzung = $this->db->eine('SELECT id FROM web_sitzungen WHERE kennung = ?', [$sid]);
            if ($sitzung === null) {
                parse_str(ltrim(mb_substr((string) ($meta['abfrage'] ?? ''), 0, 500), '?'), $abfrage);
                $kurz = static fn (mixed $w): ?string => is_string($w) && trim($w) !== '' ? mb_substr(preg_replace('~[^\pL\pN _.\-]~u', '', $w) ?? '', 0, 80) : null;
                $breite = (int) ($meta['breite'] ?? 0);
                $this->db->einfuegen('web_sitzungen', [
                    'kennung' => $sid, 'besucher' => $vid, 'begonnen_am' => $jetzt, 'zuletzt_am' => $jetzt,
                    'einstieg' => $ersterPfad, 'ausstieg' => $letzterPfad,
                    'herkunft' => self::herkunft((string) ($meta['herkunft'] ?? ''), $eigenerHost),
                    'utm_quelle' => $kurz($abfrage['utm_source'] ?? null),
                    'utm_medium' => $kurz($abfrage['utm_medium'] ?? null),
                    'utm_kampagne' => $kurz($abfrage['utm_campaign'] ?? null),
                    'geraet' => $breite <= 0 ? 'unbekannt' : ($breite < 768 ? 'handy' : ($breite < 1024 ? 'tablet' : 'desktop')),
                    'sprache' => $kurz($meta['sprache'] ?? null) === null ? null : mb_substr((string) $kurz($meta['sprache']), 0, 12),
                    'seitenaufrufe' => $neu['seite'], 'klicks' => $neu['klick'], 'aktiv_ms' => $neu['aktiv'],
                ]);
            } else {
                $this->db->ausfuehren(
                    'UPDATE web_sitzungen SET zuletzt_am = ?, seitenaufrufe = seitenaufrufe + ?, klicks = klicks + ?, aktiv_ms = aktiv_ms + ?,'
                    . ' einstieg = COALESCE(einstieg, ?), ausstieg = COALESCE(?, ausstieg) WHERE id = ?',
                    [$jetzt, $neu['seite'], $neu['klick'], $neu['aktiv'], $ersterPfad, $letzterPfad, (int) $sitzung['id']]
                );
            }

            if ($konto !== null && in_array($konto['art'], ['kaeufer', 'anbieterin'], true)) {
                $da = $this->db->wert('SELECT id FROM web_besucher_konto WHERE besucher = ? AND art = ? AND konto_id = ?', [$vid, $konto['art'], $konto['id']]);
                if ($da === null || $da === false) {
                    $this->db->einfuegen('web_besucher_konto', ['besucher' => $vid, 'art' => $konto['art'], 'konto_id' => $konto['id'], 'angelegt_am' => $jetzt]);
                }
            }

            return $gespeichert;
        });
    }

    /** Loescht alles, was aelter ist als die Aufbewahrungsfrist. */
    public function aufraeumen(?string $jetzt = null): void
    {
        $grenze = gmdate('Y-m-d H:i:s', strtotime(($jetzt ?? Zeit::jetzt()) . ' UTC') - self::AUFBEWAHRUNG_TAGE * 86400);
        $this->db->ausfuehren('DELETE FROM web_ereignisse WHERE zeit < ?', [$grenze]);
        $this->db->ausfuehren('DELETE FROM web_sitzungen WHERE zuletzt_am < ?', [$grenze]);
        $this->db->ausfuehren('DELETE FROM web_reichweite WHERE tag < ?', [substr($grenze, 0, 10)]);
    }

    /** Widerruf: entfernt alles zu einer Browserkennung. */
    public function vergessen(string $vid): void
    {
        if (!self::kennungGueltig($vid)) {
            return;
        }
        foreach (['web_ereignisse', 'web_sitzungen', 'web_besucher_konto'] as $tabelle) {
            $this->db->ausfuehren("DELETE FROM {$tabelle} WHERE besucher = ?", [$vid]);
        }
    }

    public static function kennungGueltig(string $k): bool
    {
        return preg_match('~^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$~', $k) === 1;
    }

    /** @param array<string,mixed> $e @return array{id:string,art:string,pfad:string,daten:array<string,mixed>}|null */
    private static function ereignis(array $e): ?array
    {
        $art = (string) ($e['art'] ?? '');
        $id = (string) ($e['id'] ?? '');
        if (!in_array($art, self::ARTEN, true) || !self::kennungGueltig($id)) {
            return null;
        }
        $text = static fn (mixed $w, int $n): string => is_string($w) ? mb_substr(trim(preg_replace('~\s+~u', ' ', $w) ?? ''), 0, $n) : '';
        $daten = match ($art) {
            'aktiv' => ['ms' => max(0, min(30 * 60000, (int) ($e['ms'] ?? 0)))],
            'scroll' => ['pct' => max(0, min(100, (int) ($e['pct'] ?? 0)))],
            'klick', 'wut' => array_filter([
                'text' => $text($e['text'] ?? '', 80),
                'ziel' => ($e['ziel'] ?? '') === '' ? '' : self::zielPfad((string) $e['ziel']),
                'tag' => $text($e['tag'] ?? '', 12),
            ], static fn (string $w): bool => $w !== ''),
            default => [],
        };

        return ['id' => $id, 'art' => $art, 'pfad' => self::pfad((string) ($e['pfad'] ?? '/')), 'daten' => $daten];
    }

    private static function zielPfad(string $ziel): string
    {
        $host = (string) parse_url($ziel, PHP_URL_HOST);
        $schema = (string) parse_url($ziel, PHP_URL_SCHEME);
        if ($schema === 'mailto' || $schema === 'tel') {
            return $schema . ':';
        }

        return $host !== '' && !str_starts_with($ziel, '/') ? mb_substr($host, 0, 120) : self::pfad($ziel);
    }

    private static function herkunft(string $verweis, string $eigenerHost): ?string
    {
        $host = strtolower((string) parse_url($verweis, PHP_URL_HOST));
        $host = preg_replace('~^www\.~', '', $host) ?? '';
        $eigen = preg_replace('~^www\.~', '', strtolower(preg_replace('~:\d+$~', '', $eigenerHost) ?? '')) ?? '';

        return $host === '' || $host === $eigen || preg_match('~^[a-z0-9.\-]+$~', $host) !== 1 ? null : mb_substr($host, 0, 120);
    }

    // --- Auswerten --------------------------------------------------------

    /** @return array{0:string,1:string,2:string} UTC-Grenzen: Beginn, Ende, Beginn des Zeitraums davor */
    public static function zeitraum(int $tage, ?\DateTimeImmutable $jetzt = null): array
    {
        $zone = new \DateTimeZone(self::ZONE);
        $heute = ($jetzt ?? new \DateTimeImmutable('now'))->setTimezone($zone)->setTime(0, 0);
        $n = max(1, $tage);
        $start = $heute->modify('-' . ($n - 1) . ' days');
        $utc = static fn (\DateTimeImmutable $z): string => $z->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return [$utc($start), $utc($heute->modify('+1 day')), $utc($start->modify("-{$n} days"))];
    }

    /** @return array<string,mixed> */
    public function uebersicht(int $tage, ?\DateTimeImmutable $jetzt = null): array
    {
        [$von, $bis, $davor] = self::zeitraum($tage, $jetzt);
        $kern = fn (string $a, string $b): array => $this->db->eine(
            'SELECT COUNT(*) AS sitzungen, COUNT(DISTINCT besucher) AS besucher, COALESCE(SUM(seitenaufrufe), 0) AS aufrufe,'
            . ' COALESCE(SUM(klicks), 0) AS klicks, COALESCE(SUM(aktiv_ms), 0) AS aktiv_ms,'
            . ' SUM(CASE WHEN seitenaufrufe <= 1 THEN 1 ELSE 0 END) AS absprung'
            . ' FROM web_sitzungen WHERE begonnen_am >= ? AND begonnen_am < ?',
            [$a, $b]
        ) ?? [];
        $gruppe = fn (string $spalte, int $grenze = 8): array => $this->db->alle(
            "SELECT {$spalte} AS name, COUNT(*) AS n FROM web_sitzungen WHERE begonnen_am >= ? AND begonnen_am < ? GROUP BY {$spalte} ORDER BY n DESC LIMIT {$grenze}",
            [$von, $bis]
        );

        $zone = new \DateTimeZone(self::ZONE);
        $n = max(1, $tage);
        $ersterTag = (new \DateTimeImmutable($von, new \DateTimeZone('UTC')))->setTimezone($zone);
        $reihe = [];
        for ($i = 0; $i < $n; $i++) {
            $reihe[$ersterTag->modify("+{$i} days")->format('Y-m-d')] = ['sitzungen' => 0, 'besucher' => [], 'aufrufe' => 0];
        }
        $stunden = array_fill(0, 24, 0);
        foreach ($this->db->alle('SELECT begonnen_am, besucher, seitenaufrufe FROM web_sitzungen WHERE begonnen_am >= ? AND begonnen_am < ?', [$von, $bis]) as $s) {
            $ort = (new \DateTimeImmutable((string) $s['begonnen_am'], new \DateTimeZone('UTC')))->setTimezone($zone);
            $tag = $ort->format('Y-m-d');
            if (isset($reihe[$tag])) {
                $reihe[$tag]['sitzungen']++;
                $reihe[$tag]['besucher'][(string) $s['besucher']] = true;
                $reihe[$tag]['aufrufe'] += (int) $s['seitenaufrufe'];
            }
            $stunden[(int) $ort->format('G')]++;
        }
        $verlauf = [];
        foreach ($reihe as $tag => $w) {
            $verlauf[] = ['tag' => $tag, 'sitzungen' => $w['sitzungen'], 'besucher' => count($w['besucher']), 'aufrufe' => $w['aufrufe']];
        }

        $seiten = fn (string $art): array => $this->db->alle(
            'SELECT pfad AS name, COUNT(*) AS n, COUNT(DISTINCT besucher) AS besucher FROM web_ereignisse WHERE art = ? AND zeit >= ? AND zeit < ? GROUP BY pfad ORDER BY n DESC LIMIT 12',
            [$art, $von, $bis]
        );
        $klicks = [];
        foreach ($this->db->alle("SELECT pfad, daten FROM web_ereignisse WHERE art = 'klick' AND zeit >= ? AND zeit < ?", [$von, $bis]) as $k) {
            $d = json_decode((string) $k['daten'], true) ?: [];
            $name = trim((string) ($d['text'] ?? '')) !== '' ? (string) $d['text'] : (string) ($d['ziel'] ?? ($d['tag'] ?? '?'));
            $schluessel = $k['pfad'] . "\n" . $name;
            $klicks[$schluessel] = ($klicks[$schluessel] ?? 0) + 1;
        }
        arsort($klicks);
        $klickListe = [];
        foreach (array_slice($klicks, 0, 15, true) as $schluessel => $zahl) {
            [$pfad, $name] = explode("\n", (string) $schluessel, 2);
            $klickListe[] = ['pfad' => $pfad, 'name' => $name, 'n' => $zahl];
        }
        $scroll = [25 => 0, 50 => 0, 75 => 0, 90 => 0];
        foreach ($this->db->alle("SELECT sitzung, pfad, daten FROM web_ereignisse WHERE art = 'scroll' AND zeit >= ? AND zeit < ?", [$von, $bis]) as $z) {
            $pct = (int) ((json_decode((string) $z['daten'], true) ?: [])['pct'] ?? 0);
            foreach (array_keys($scroll) as $stufe) {
                if ($pct >= $stufe) {
                    $scroll[$stufe]++;
                }
            }
        }

        // Trichter: wie viele Besucher welche Station erreichen. Erst der Marktplatz
        // (stöbern, Shop ansehen, registrieren), der Automat steht daneben.
        $station = fn (string $bedingung, array $werte = []): int => (int) $this->db->wert(
            "SELECT COUNT(DISTINCT besucher) FROM web_ereignisse WHERE art = 'seite' AND zeit >= ? AND zeit < ? AND {$bedingung}",
            array_merge([$von, $bis], $werte)
        );

        return [
            'jetzt' => $kern($von, $bis),
            'davor' => $kern($davor, $von),
            'verlauf' => $verlauf,
            'stunden' => $stunden,
            'quellen' => $this->db->alle(
                "SELECT COALESCE(utm_quelle, herkunft, 'direkt') AS name, COUNT(*) AS n FROM web_sitzungen WHERE begonnen_am >= ? AND begonnen_am < ? GROUP BY COALESCE(utm_quelle, herkunft, 'direkt') ORDER BY n DESC LIMIT 10",
                [$von, $bis]
            ),
            'geraete' => $gruppe('geraet'),
            'kampagnen' => array_values(array_filter($gruppe('utm_kampagne'), static fn (array $z): bool => $z['name'] !== null)),
            'seiten' => $seiten('seite'),
            'einstiege' => array_values(array_filter($gruppe('einstieg', 10), static fn (array $z): bool => $z['name'] !== null)),
            'ausstiege' => array_values(array_filter($gruppe('ausstieg', 10), static fn (array $z): bool => $z['name'] !== null)),
            'klicks' => $klickListe,
            'wut' => $seiten('wut'),
            'scroll' => $scroll,
            'trichter' => [
                'start' => $station("pfad = '/'"),
                'stoebern' => $station("pfad IN ('/shops', '/entdecken', '/timeline', '/suche')"),
                'shop' => $station("pfad LIKE '/shop/%'"),
                'kaufen' => $station("pfad IN ('/kaufen', '/automat')"),
                'code' => $station("pfad = '/s/*'"),
                'registrieren' => $station("pfad = '/konto/registrieren'"),
                'konto' => $station("pfad = '/konto'"),
                'anbieterin' => $station("pfad = '/anbieterin-werden'"),
            ],
            'reichweite' => (int) $this->db->wert('SELECT COALESCE(SUM(aufrufe), 0) FROM web_reichweite WHERE tag >= ?', [array_key_first($reihe)]),
            'reichweite_seiten' => $this->db->alle('SELECT pfad AS name, SUM(aufrufe) AS n FROM web_reichweite WHERE tag >= ? GROUP BY pfad ORDER BY n DESC LIMIT 12', [array_key_first($reihe)]),
        ];
    }

    /** Wer gerade da ist: Sitzungen mit Aktivitaet in den letzten Minuten. @return list<array<string,mixed>> */
    public function live(int $minuten = 3, ?string $jetzt = null): array
    {
        $grenze = gmdate('Y-m-d H:i:s', strtotime(($jetzt ?? Zeit::jetzt()) . ' UTC') - $minuten * 60);

        return $this->db->alle('SELECT kennung, ausstieg, geraet, zuletzt_am FROM web_sitzungen WHERE zuletzt_am >= ? ORDER BY zuletzt_am DESC LIMIT 30', [$grenze]);
    }

    /** Protokoll: Sitzungen, neueste zuerst, mit verknuepftem Konto. @return list<array<string,mixed>> */
    public function sitzungen(int $tage, int $grenze = 200, ?string $besucher = null): array
    {
        [$von, $bis] = self::zeitraum($tage);
        $sql = 'SELECT s.*,'
            . " (SELECT k.email FROM web_besucher_konto v JOIN automat_kaeufer k ON k.id = v.konto_id WHERE v.besucher = s.besucher AND v.art = 'kaeufer' ORDER BY v.id DESC LIMIT 1) AS kaeufer,"
            . " (SELECT a.pseudonym FROM web_besucher_konto v JOIN automat_anbieterinnen a ON a.id = v.konto_id WHERE v.besucher = s.besucher AND v.art = 'anbieterin' ORDER BY v.id DESC LIMIT 1) AS anbieterin,"
            . ' (SELECT COUNT(*) FROM web_sitzungen x WHERE x.besucher = s.besucher) AS besuche'
            . ' FROM web_sitzungen s WHERE ';
        if ($besucher !== null) {
            return $this->db->alle($sql . 's.besucher = ? ORDER BY s.begonnen_am DESC LIMIT ' . $grenze, [$besucher]);
        }

        return $this->db->alle($sql . 's.begonnen_am >= ? AND s.begonnen_am < ? ORDER BY s.begonnen_am DESC LIMIT ' . $grenze, [$von, $bis]);
    }

    /** @return array{sitzung:array<string,mixed>,ereignisse:list<array<string,mixed>>}|null */
    public function sitzung(string $kennung): ?array
    {
        if (!self::kennungGueltig($kennung)) {
            return null;
        }
        $liste = $this->sitzungenNachKennung($kennung);
        if ($liste === null) {
            return null;
        }
        $ereignisse = $this->db->alle('SELECT zeit, art, pfad, daten FROM web_ereignisse WHERE sitzung = ? ORDER BY id', [$kennung]);
        foreach ($ereignisse as &$e) {
            $e['daten'] = json_decode((string) $e['daten'], true) ?: [];
        }

        return ['sitzung' => $liste, 'ereignisse' => $ereignisse];
    }

    /** @return array<string,mixed>|null */
    private function sitzungenNachKennung(string $kennung): ?array
    {
        $besucher = $this->db->wert('SELECT besucher FROM web_sitzungen WHERE kennung = ?', [$kennung]);
        if (!is_string($besucher)) {
            return null;
        }
        foreach ($this->sitzungen(0, 500, $besucher) as $s) {
            if ($s['kennung'] === $kennung) {
                return $s;
            }
        }

        return null;
    }
}
