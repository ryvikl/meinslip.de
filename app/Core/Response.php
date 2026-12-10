<?php

declare(strict_types=1);

namespace MeinSlip\Core;

final class Response
{
    /** @param array<string,string> $kopfzeilen */
    private function __construct(
        public readonly int $status,
        public readonly string $inhalt,
        public readonly array $kopfzeilen = [],
        /**
         * Ist $inhalt ein Dateipfad statt des Rumpfes?
         *
         * Nur datei() setzt das. Der Merker ist noetig, weil senden() sonst
         * den Pfad als Text ausgeben wuerde — und das waere ein Abfluss des
         * Serverdateisystems im Rumpf einer 200er-Antwort.
         */
        public readonly bool $istDatei = false,
        /** Nur fuer Teilauslieferung (HTTP 206): Startbyte und Laenge. */
        public readonly int $dateiStart = 0,
        public readonly ?int $dateiLaenge = null,
    ) {
    }

    /**
     * Daten aus dem Speicher als Download. Immer octet-stream plus
     * attachment und nosniff: Ein HTML- oder SVG-Anhang darf nie im
     * Kontext der Anwendung laufen.
     */
    public static function download(string $daten, string $dateiname): self
    {
        $name = str_replace(['"', "\r", "\n", '\\', '/'], '', $dateiname);
        $ascii = preg_replace('/[^A-Za-z0-9._ -]/u', '_', $name) ?: 'download';

        return new self(200, $daten, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) strlen($daten),
            'Content-Disposition' => 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @param array<string,string> $kopfzeilen */
    public static function html(string $inhalt, int $status = 200, array $kopfzeilen = []): self
    {
        return new self($status, $inhalt, ['Content-Type' => 'text/html; charset=utf-8'] + $kopfzeilen);
    }

    /** @param mixed $daten */
    public static function json(mixed $daten, int $status = 200): self
    {
        return new self(
            $status,
            json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function weiterleitung(string $ziel, int $status = 302): self
    {
        return new self($status, '', ['Location' => $ziel]);
    }

    /** Liefert eine erzeugte Datei zum Herunterladen aus, etwa einen CSV-Export. */
    public static function herunterladen(string $inhalt, string $typ, string $dateiname): self
    {
        return new self(200, $inhalt, [
            'Content-Type' => $typ,
            'Content-Disposition' => 'attachment; filename="' . preg_replace('~[^A-Za-z0-9._-]~', '', $dateiname) . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function text(string $inhalt, int $status = 200): self
    {
        return new self($status, $inhalt, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /**
     * Liefert eine Datei aus, die NICHT im oeffentlichen Verzeichnis liegt.
     *
     * Der Inhaltstyp wird uebergeben und nie aus dem Dateinamen geraten: Ein
     * geratener Typ ist die halbe Miete jeder Dateiablage-Luecke. Zusammen mit
     * dem X-Content-Type-Options: nosniff aus senden() entscheidet damit
     * ausschliesslich der Aufrufer, als was der Browser die Bytes behandelt.
     *
     * Content-Length steht hier und nicht in senden(), weil nur hier bekannt
     * ist, dass es ueberhaupt eine Datei gibt. Fehlt die Groesse — die Datei
     * verschwindet zwischen Pruefung und Auslieferung —, wird die Kopfzeile
     * weggelassen statt eine falsche Zahl zu senden.
     *
     * Aufrufer muessen den Pfad VORHER gegen ihr eigenes Verzeichnis
     * abgesichert haben. Diese Methode prueft ihn nicht; sie kann es auch
     * nicht, weil sie kein zulaessiges Verzeichnis kennt.
     *
     * $kopfzeilen ist optional und traegt genau einen Fall: die
     * Zwischenspeicherregel. Sie kann nicht hier entschieden werden — ob eine
     * Datei oeffentlich zwischengespeichert werden darf, weiss allein der
     * Aufrufer, der die Berechtigung geprueft hat. Und sie kann auch nicht
     * nachtraeglich gesetzt werden, weil eine Antwort unveraenderlich ist.
     *
     * @param array<string,string> $kopfzeilen
     */
    public static function datei(string $pfad, string $typ, array $kopfzeilen = []): self
    {
        $groesse = @filesize($pfad);
        $eigene = ['Content-Type' => $typ];

        if ($groesse !== false) {
            $eigene['Content-Length'] = (string) $groesse;
        }

        // Union statt array_merge: Content-Type und Content-Length gewinnen,
        // damit ein Aufrufer den Typ nicht versehentlich ueberschreibt.
        return new self(200, $pfad, $eigene + $kopfzeilen, true);
    }

    /**
     * Antwort auf eine Nachfrage mit If-None-Match: Der Browser hat die Datei
     * schon und darf seine Kopie weiter zeigen. Ohne Rumpf.
     *
     * @param array<string,string> $kopfzeilen
     */
    public static function unveraendert(array $kopfzeilen = []): self
    {
        return new self(304, '', $kopfzeilen);
    }

    /**
     * Wie datei(), aber mit Unterstuetzung fuer einen einzelnen Range-Bereich.
     *
     * Safari auf dem iPhone spielt Audio nur ab, wenn der Server Teilbereiche
     * liefern kann. Ohne 206 bleibt der Player stumm.
     *
     * @param array<string,string> $kopfzeilen
     */
    public static function dateiBereich(string $pfad, string $typ, ?string $range, array $kopfzeilen = []): self
    {
        $groesse = (int) @filesize($pfad);
        $basis = ['Content-Type' => $typ, 'Accept-Ranges' => 'bytes'] + $kopfzeilen;

        if ($range === null || !preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $t) || ($t[1] === '' && $t[2] === '')) {
            return new self(200, $pfad, ['Content-Length' => (string) $groesse] + $basis, true);
        }

        if ($t[1] === '') {
            $start = max(0, $groesse - (int) $t[2]);
            $ende = $groesse - 1;
        } else {
            $start = (int) $t[1];
            $ende = $t[2] === '' ? $groesse - 1 : min((int) $t[2], $groesse - 1);
        }

        if ($start > $ende || $start >= $groesse) {
            return new self(416, '', ['Content-Range' => 'bytes */' . $groesse] + $basis);
        }

        $laenge = $ende - $start + 1;

        return new self(206, $pfad, [
            'Content-Length' => (string) $laenge,
            'Content-Range' => "bytes {$start}-{$ende}/{$groesse}",
        ] + $basis, true, $start, $laenge);
    }

    public function senden(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);

            foreach ($this->kopfzeilen as $name => $wert) {
                header($name . ': ' . $wert, true);
            }

            // Sicherheitskopfzeilen fuer jede Antwort.
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: no-referrer');
            header('X-Frame-Options: DENY');
            // Diskretion: Die Seite soll nicht in fremden Vorschauen auftauchen.
            header('Permissions-Policy: geolocation=(self), camera=(self), microphone=()');
        }

        // Eine Datei wird gestreamt statt in den Arbeitsspeicher gelesen: Ein
        // Bild von mehreren Megabyte ueber file_get_contents zu echoen kostet
        // dieselben Megabyte im memory_limit, und zwar zusaetzlich zu allem,
        // was die Anfrage sonst schon belegt.
        if ($this->istDatei && $this->dateiLaenge !== null) {
            $datei = @fopen($this->inhalt, 'rb');
            if ($datei === false) {
                return;
            }
            fseek($datei, $this->dateiStart);
            $rest = $this->dateiLaenge;
            while ($rest > 0 && !feof($datei)) {
                $stueck = fread($datei, min(65536, $rest));
                if ($stueck === false) {
                    break;
                }
                echo $stueck;
                $rest -= strlen($stueck);
            }
            fclose($datei);

            return;
        }

        if ($this->istDatei) {
            @readfile($this->inhalt);

            return;
        }

        echo $this->inhalt;
    }
}
