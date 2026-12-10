<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Was ein Schluessel tun darf: Artikel des eigenen Shops lesen, anlegen und
 * aendern, Beitraege schreiben. REST und MCP rufen beide hier an, damit es
 * nur eine Stelle gibt, die prueft, wem ein Artikel gehoert. Die Regeln fuer
 * Titel, Preis und Co. bleiben die aus dem Formular (Shop::pruefen).
 */
final class Schnittstelle
{
    public const FELDER = ['titel', 'beschreibung', 'preis', 'versand', 'status', 'kategorie', 'plz', 'land', 'ort', 'uebergabe'];
    public const MAX_FOTO_BYTES = 8 * 1024 * 1024;

    /** @param array<string,mixed> $shop */
    public function __construct(private readonly Database $db, private readonly array $shop, private readonly string $basisUrl = '')
    {
    }

    /** @return array<string,mixed> */
    public function ich(): array
    {
        $slug = (new Shop($this->db))->slugFuer($this->id());

        return [
            'id' => $this->id(),
            'name' => (string) $this->shop['pseudonym'],
            'shop_url' => $this->basisUrl . '/shop/' . $slug,
            'kategorien' => Shop::KATEGORIEN,
            'status' => Shop::STATUS,
        ];
    }

    /** @return list<array<string,mixed>> */
    public function artikelListe(): array
    {
        return array_map(fn (array $r): array => $this->ausgabe($r), (new Shop($this->db))->artikelVon($this->id()));
    }

    /** @return array<string,mixed> */
    public function artikel(int $id): array
    {
        return $this->ausgabe($this->eigener($id));
    }

    /** @param array<string,mixed> $daten @return array<string,mixed> */
    public function artikelAnlegen(array $daten): array
    {
        $shop = new Shop($this->db);
        $id = $this->db->transaktion(function () use ($shop, $daten): int {
            $id = $shop->anlegen($this->id(), self::nurFelder($daten));
            $this->fotos($shop, $id, $daten);

            return $id;
        });

        return $this->artikel($id);
    }

    /**
     * Aendert nur, was mitkommt. Alles andere bleibt, wie es ist.
     *
     * @param array<string,mixed> $daten @return array<string,mixed>
     */
    public function artikelAendern(int $id, array $daten): array
    {
        $alt = $this->eigener($id);
        $shop = new Shop($this->db);
        $this->db->transaktion(function () use ($shop, $id, $alt, $daten): void {
            $shop->aendern($id, self::nurFelder($daten) + [
                'titel' => (string) $alt['titel'],
                'beschreibung' => (string) $alt['beschreibung'],
                'preis' => number_format((int) $alt['preis_cent'] / 100, 2, ',', ''),
                'versand' => (string) $alt['versand'],
                'status' => (string) $alt['status'],
                'kategorie' => (string) ($alt['kategorie'] ?? ''),
                'plz' => (string) ($alt['plz'] ?? ''),
                'land' => (string) ($alt['land'] ?? 'DE'),
                'ort' => (string) ($alt['ort'] ?? ''),
                'uebergabe' => (int) ($alt['uebergabe'] ?? 0) === 1,
            ]);
            $this->fotos($shop, $id, $daten);
        });

        return $this->artikel($id);
    }

    /** @param array<string,mixed> $daten @return array<string,mixed> */
    public function beitragAnlegen(array $daten): array
    {
        $text = $daten['text'] ?? '';
        if (!is_string($text)) {
            throw new AutomatFehler('Der Text muss eine Zeichenkette sein.');
        }
        $foto = $daten['foto'] ?? null;
        $temp = is_string($foto) && $foto !== '' ? self::fotoAblegen($foto) : null;
        try {
            $datei = $temp === null ? null : ['name' => 'foto', 'type' => '', 'tmp_name' => $temp, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($temp)];
            $profil = new Profil($this->db, static fn (string $pfad): bool => $pfad === $temp);
            $id = $profil->beitragAnlegen($this->id(), $text, $datei, null, !empty($daten['nur_follower']));
        } finally {
            if ($temp !== null && is_file($temp)) {
                @unlink($temp);
            }
        }

        return ['id' => $id, 'text' => mb_substr(trim($text), 0, Profil::MAX_BEITRAG), 'nur_follower' => !empty($daten['nur_follower']), 'mit_foto' => $temp !== null];
    }

    private function id(): int
    {
        return (int) $this->shop['id'];
    }

    /** @return array<string,mixed> */
    private function eigener(int $id): array
    {
        $r = (new Shop($this->db))->finden($id);
        if ($r === null || (int) $r['anbieterin_id'] !== $this->id()) {
            throw new NichtGefunden('Diesen Artikel gibt es in deinem Shop nicht.');
        }

        return $r;
    }

    /** @param array<string,mixed> $daten @return array<string,mixed> */
    private static function nurFelder(array $daten): array
    {
        $aus = [];
        foreach (self::FELDER as $feld) {
            if (!array_key_exists($feld, $daten) || $daten[$feld] === null) {
                continue;
            }
            $wert = $daten[$feld];
            if ($feld === 'uebergabe') {
                $aus[$feld] = $wert === true || $wert === 1 || $wert === '1' || $wert === 'true';
            } elseif (is_int($wert) || is_float($wert)) {
                // 20 oder 34.9 als Zahl: Das Formular kennt nur "34,90".
                $aus[$feld] = $feld === 'preis' ? number_format((float) $wert, 2, ',', '') : (string) $wert;
            } elseif (is_string($wert)) {
                $aus[$feld] = $wert;
            } else {
                throw new AutomatFehler('Das Feld ' . $feld . ' hat ein unpassendes Format.');
            }
        }

        return $aus;
    }

    /** @param array<string,mixed> $daten */
    private function fotos(Shop $shop, int $artikelId, array $daten): void
    {
        $fotos = $daten['fotos'] ?? [];
        if (!is_array($fotos)) {
            throw new AutomatFehler('fotos muss eine Liste sein.');
        }
        foreach ($fotos as $foto) {
            if (!is_string($foto) || $foto === '') {
                throw new AutomatFehler('Jedes Foto muss als Base64-Text kommen.');
            }
            $temp = self::fotoAblegen($foto);
            try {
                $shop->bildHinzufuegen(
                    $artikelId,
                    ['name' => 'foto', 'type' => '', 'tmp_name' => $temp, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($temp)],
                    static fn (string $pfad): bool => $pfad === $temp
                );
            } finally {
                if (is_file($temp)) {
                    @unlink($temp);
                }
            }
        }
    }

    /** Base64 (auch als data:-URL) in eine Temp-Datei. Ob es ein Bild ist, prueft danach die Bildannahme. */
    private static function fotoAblegen(string $base64): string
    {
        if (str_starts_with($base64, 'data:')) {
            $base64 = (string) substr($base64, (int) strpos($base64, ',') + 1);
        }
        $bytes = base64_decode(preg_replace('/\s+/', '', $base64) ?? '', true);
        if ($bytes === false || $bytes === '') {
            throw new AutomatFehler('Das Foto ist kein gültiges Base64.');
        }
        if (strlen($bytes) > self::MAX_FOTO_BYTES) {
            throw new AutomatFehler('Ein Foto darf höchstens 8 MB groß sein.');
        }
        $temp = tempnam(sys_get_temp_dir(), 'msapi');
        if ($temp === false || file_put_contents($temp, $bytes) === false) {
            throw new AutomatFehler('Das Foto ließ sich nicht zwischenspeichern.');
        }

        return $temp;
    }

    /** @param array<string,mixed> $r @return array<string,mixed> */
    private function ausgabe(array $r): array
    {
        $shop = new Shop($this->db);

        return [
            'id' => (int) $r['id'],
            'titel' => (string) $r['titel'],
            'beschreibung' => (string) $r['beschreibung'],
            'preis' => number_format((int) $r['preis_cent'] / 100, 2, ',', ''),
            'preis_cent' => (int) $r['preis_cent'],
            'versand' => (string) $r['versand'],
            'status' => (string) $r['status'],
            'kategorie' => $r['kategorie'] ?? null,
            'plz' => $r['plz'] ?? null,
            'land' => $r['land'] ?? null,
            'ort' => $r['ort'] ?? null,
            'uebergabe' => (int) ($r['uebergabe'] ?? 0) === 1,
            'fotos' => count($shop->bilder((int) $r['id'])),
            'url' => $this->basisUrl . '/shop/' . $shop->slugFuer($this->id()) . '/' . (int) $r['id'],
            'angelegt_am' => (string) $r['angelegt_am'],
        ];
    }
}
