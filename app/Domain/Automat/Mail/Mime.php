<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

/**
 * Zerlegt eine Rohnachricht (RFC 5322 / MIME) in das, was das Postfach
 * anzeigt: Kopfdaten, Text, HTML, Anhaenge und Inline-Bilder.
 */
final class Mime
{
    public const MAX_TEILE = 200;

    /** @var array<string,list<string>> */
    public array $kopf = [];
    public string $text = '';
    public string $html = '';
    /** @var list<array{name:string,typ:string,daten:string,cid:?string,inline:bool}> */
    public array $anhaenge = [];
    private int $teile = 0;

    public static function lesen(string $roh): self
    {
        $m = new self();
        [$kopf, $rumpf] = self::trennen($roh);
        $m->kopf = self::kopfZerlegen($kopf);
        $m->teil($m->kopf, $rumpf);
        if ($m->text === '' && $m->html !== '') {
            $m->text = self::htmlZuText($m->html);
        }

        return $m;
    }

    public static function nurKopf(string $roh): self
    {
        $m = new self();
        $m->kopf = self::kopfZerlegen(self::trennen($roh)[0]);

        return $m;
    }

    // --- Kopf ---------------------------------------------------------------------

    public function wert(string $name): string
    {
        return self::dekodieren($this->kopf[strtolower($name)][0] ?? '');
    }

    public function betreff(): string
    {
        return trim(preg_replace('/\s+/', ' ', $this->wert('subject')) ?? '');
    }

    /** @return list<array{name:string,email:string}> */
    public function adressen(string $feld): array
    {
        return self::adressenZerlegen($this->wert($feld));
    }

    public function zeit(): ?int
    {
        $t = strtotime(preg_replace('/\s*\([^)]*\)\s*$/', '', $this->wert('date')) ?? '');

        return $t === false ? null : $t;
    }

    public function hatAnhang(): bool
    {
        return stripos($this->kopf['content-type'][0] ?? '', 'multipart/mixed') !== false;
    }

    // --- Zerlegen --------------------------------------------------------------------

    /** @return array{0:string,1:string} */
    private static function trennen(string $roh): array
    {
        $roh = str_replace("\r\n", "\n", $roh);
        $pos = strpos($roh, "\n\n");
        if ($pos === false) {
            return [$roh, ''];
        }

        return [substr($roh, 0, $pos), substr($roh, $pos + 2)];
    }

    /** @return array<string,list<string>> */
    private static function kopfZerlegen(string $kopf): array
    {
        $kopf = preg_replace("/\n[ \t]+/", ' ', $kopf) ?? $kopf;
        $felder = [];
        foreach (explode("\n", $kopf) as $zeile) {
            $p = strpos($zeile, ':');
            if ($p === false || $p === 0) {
                continue;
            }
            $felder[strtolower(trim(substr($zeile, 0, $p)))][] = trim(substr($zeile, $p + 1));
        }

        return $felder;
    }

    /** @param array<string,list<string>> $kopf */
    private function teil(array $kopf, string $rumpf): void
    {
        if (++$this->teile > self::MAX_TEILE) {
            return;
        }
        [$typ, $param] = self::wertMitParametern($kopf['content-type'][0] ?? 'text/plain');
        $typ = strtolower($typ ?: 'text/plain');
        [$anordnung, $aParam] = self::wertMitParametern($kopf['content-disposition'][0] ?? '');
        $anordnung = strtolower($anordnung);

        if (str_starts_with($typ, 'multipart/') && isset($param['boundary'])) {
            foreach (self::multipartTeilen($rumpf, $param['boundary']) as $stueck) {
                [$k, $r] = self::trennen($stueck);
                $this->teil(self::kopfZerlegen($k), $r);
            }

            return;
        }

        $daten = self::transferDekodieren($rumpf, strtolower(trim($kopf['content-transfer-encoding'][0] ?? '')));
        $name = $aParam['filename'] ?? $param['name'] ?? '';
        $name = self::dekodieren($name);

        if ($typ === 'message/rfc822' && $anordnung !== 'attachment') {
            $innen = self::lesen($daten);
            $this->text .= ($this->text === '' ? '' : "\n\n") . '---------- Weitergeleitete Nachricht ----------' . "\n" . $innen->text;
            $this->anhaenge = array_merge($this->anhaenge, $innen->anhaenge);

            return;
        }

        $istAnhang = $anordnung === 'attachment' || !in_array($typ, ['text/plain', 'text/html'], true);
        if (!$istAnhang) {
            $text = self::zeichensatz($daten, $param['charset'] ?? '');
            if ($typ === 'text/html') {
                if ($this->html === '') {
                    $this->html = $text;
                }
            } elseif ($this->text === '') {
                $this->text = $text;
            }

            return;
        }

        $cid = isset($kopf['content-id'][0]) ? trim($kopf['content-id'][0], " <>") : null;
        $this->anhaenge[] = [
            'name' => self::dateiname($name !== '' ? $name : 'anhang', $typ),
            'typ' => $typ,
            'daten' => $daten,
            'cid' => $cid,
            'inline' => $anordnung === 'inline' || ($cid !== null && $anordnung !== 'attachment'),
        ];
    }

    /** @return list<string> */
    private static function multipartTeilen(string $rumpf, string $grenze): array
    {
        $teile = explode("\n--" . $grenze, "\n" . $rumpf);
        array_shift($teile);
        $ergebnis = [];
        foreach ($teile as $teil) {
            if (str_starts_with($teil, '--')) {
                break;
            }
            $ergebnis[] = (string) preg_replace('/^[ \t]*\n/', '', $teil, 1);
        }

        return $ergebnis;
    }

    /** @return array{0:string,1:array<string,string>} */
    public static function wertMitParametern(string $wert): array
    {
        $teile = self::semikolonTeilen($wert);
        $haupt = trim((string) array_shift($teile));
        $param = [];
        $fortsetzung = [];
        foreach ($teile as $p) {
            $g = strpos($p, '=');
            if ($g === false) {
                continue;
            }
            $schluessel = strtolower(trim(substr($p, 0, $g)));
            $w = trim(substr($p, $g + 1));
            if (strlen($w) >= 2 && $w[0] === '"' && str_ends_with($w, '"')) {
                $w = stripcslashes(substr($w, 1, -1));
            }
            // RFC 2231: name*=utf-8''..., name*0*=...
            if (preg_match('/^([a-z0-9_-]+)\*(\d+)?(\*)?$/', $schluessel, $m)) {
                $fortsetzung[$m[1]][(int) ($m[2] ?? 0)] = [$w, isset($m[3]) || !isset($m[2])];
                continue;
            }
            $param[$schluessel] = $w;
        }
        foreach ($fortsetzung as $schluessel => $stuecke) {
            ksort($stuecke);
            $zeichensatz = 'UTF-8';
            $text = '';
            foreach ($stuecke as $i => [$w, $kodiert]) {
                if ($kodiert && $i === array_key_first($stuecke) && preg_match("/^([^']*)'[^']*'(.*)$/", $w, $m)) {
                    $zeichensatz = $m[1] ?: 'UTF-8';
                    $w = $m[2];
                }
                $text .= $kodiert ? rawurldecode($w) : $w;
            }
            $param[$schluessel] = self::zeichensatz($text, $zeichensatz);
        }

        return [$haupt, $param];
    }

    /** @return list<string> */
    private static function semikolonTeilen(string $wert): array
    {
        $teile = [];
        $aktuell = '';
        $inQuote = false;
        $len = strlen($wert);
        for ($i = 0; $i < $len; $i++) {
            $c = $wert[$i];
            if ($c === '\\' && $inQuote && $i + 1 < $len) {
                $aktuell .= $c . $wert[++$i];
                continue;
            }
            if ($c === '"') {
                $inQuote = !$inQuote;
            }
            if ($c === ';' && !$inQuote) {
                $teile[] = $aktuell;
                $aktuell = '';
                continue;
            }
            $aktuell .= $c;
        }
        $teile[] = $aktuell;

        return $teile;
    }

    private static function transferDekodieren(string $daten, string $art): string
    {
        return match ($art) {
            'base64' => (string) base64_decode(preg_replace('/[^A-Za-z0-9+\/=]/', '', $daten) ?? '', false),
            'quoted-printable' => quoted_printable_decode(str_replace("\n", "\r\n", $daten)),
            default => $daten,
        };
    }

    public static function zeichensatz(string $text, string $zeichensatz): string
    {
        $zeichensatz = strtoupper(trim($zeichensatz, " \"'"));
        if ($zeichensatz === '' || $zeichensatz === 'UTF-8' || $zeichensatz === 'US-ASCII') {
            return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        if (in_array($zeichensatz, ['ISO-8859-1', 'LATIN1'], true)) {
            $zeichensatz = 'Windows-1252';
        }
        $ergebnis = @iconv($zeichensatz, 'UTF-8//IGNORE', $text);
        if ($ergebnis === false) {
            $ergebnis = @mb_convert_encoding($text, 'UTF-8', $zeichensatz);
        }

        return is_string($ergebnis) ? $ergebnis : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    public static function dekodieren(string $wert): string
    {
        if (!str_contains($wert, '=?')) {
            return self::zeichensatz($wert, '');
        }
        // Leerraum zwischen zwei kodierten Woertern faellt laut RFC 2047 weg.
        $wert = preg_replace('/(\?=)\s+(=\?)/', '$1$2', $wert) ?? $wert;
        $ergebnis = preg_replace_callback('/=\?([^?]+)\?([BbQq])\?([^?]*)\?=/', static function (array $m): string {
            $daten = strtoupper($m[2]) === 'B'
                ? (string) base64_decode($m[3])
                : quoted_printable_decode(str_replace('_', ' ', $m[3]));

            return self::zeichensatz($daten, preg_replace('/\*.*$/', '', $m[1]) ?? $m[1]);
        }, $wert);

        return $ergebnis ?? $wert;
    }

    /** @return list<array{name:string,email:string}> */
    public static function adressenZerlegen(string $wert): array
    {
        $liste = [];
        foreach (self::kommaTeilen($wert) as $teil) {
            $teil = trim($teil);
            if ($teil === '') {
                continue;
            }
            if (preg_match('/^(.*)<([^>]+)>\s*$/', $teil, $m)) {
                $liste[] = ['name' => trim(trim($m[1]), '"'), 'email' => trim($m[2])];
            } else {
                $liste[] = ['name' => '', 'email' => $teil];
            }
        }

        return $liste;
    }

    /** @return list<string> */
    private static function kommaTeilen(string $wert): array
    {
        $teile = [];
        $aktuell = '';
        $inQuote = false;
        $inWinkel = false;
        foreach (str_split($wert) as $c) {
            if ($c === '"') {
                $inQuote = !$inQuote;
            } elseif ($c === '<' && !$inQuote) {
                $inWinkel = true;
            } elseif ($c === '>' && !$inQuote) {
                $inWinkel = false;
            }
            if ($c === ',' && !$inQuote && !$inWinkel) {
                $teile[] = $aktuell;
                $aktuell = '';
                continue;
            }
            $aktuell .= $c;
        }
        $teile[] = $aktuell;

        return $teile;
    }

    private static function dateiname(string $name, string $typ): string
    {
        $name = trim(str_replace(['/', '\\', "\0", "\r", "\n", '"'], '_', $name));
        if ($name === '' || $name === 'anhang') {
            $endung = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$typ] ?? 'bin';
            $name = 'anhang.' . $endung;
        }

        return mb_substr($name, 0, 150);
    }

    public static function htmlZuText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)\b.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>#i', "\n", $html) ?? $html;
        $html = preg_replace('#</(p|div|tr|h[1-6]|li|blockquote)>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n[ \t]+/", "\n", $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }
}
