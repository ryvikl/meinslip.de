<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\ApiSchluessel;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\NichtGefunden;
use MeinSlip\Domain\Automat\Schnittstelle;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;

/**
 * Die Schnittstelle nach aussen: eine kleine REST-API unter /api/v1 und ein
 * MCP-Zugang unter /mcp fuer KI-Assistenten. Beide melden sich mit einem
 * Schluessel an, den die Anbieterin unter "Verbindungen" anlegt — nie mit
 * Cookies. Deshalb gibt es hier auch keinen Formularschutz: Ohne Cookie
 * kann eine fremde Seite nichts im Namen von jemandem ausloesen.
 *
 * MCP laeuft als "Streamable HTTP" ohne Sitzung: jede Anfrage ist ein
 * JSON-RPC-Aufruf, jede Antwort schlichtes JSON.
 */
final class ApiRouten
{
    private const W = AnbieterinRouten::WURZEL;
    private const SEITE = self::W . '/verbindungen';
    private const MCP_VERSIONEN = ['2025-06-18', '2025-03-26', '2024-11-05'];
    private const MAX_ANFRAGE_BYTES = 80 * 1024 * 1024;

    /** @var (callable():string)|null */
    private $rumpf;

    /** @param (callable():string)|null $rumpf nur fuer Tests */
    public function __construct(private readonly Kontext $k, ?callable $rumpf = null)
    {
        $this->rumpf = $rumpf;
    }

    public function registrieren(Router $router): void
    {
        $router->get('/api/v1/ich', $this->api(fn (Schnittstelle $s): array => $s->ich()));
        $router->get('/api/v1/artikel', $this->api(fn (Schnittstelle $s): array => ['artikel' => $s->artikelListe()]));
        $router->post('/api/v1/artikel', $this->api(fn (Schnittstelle $s, array $d): array => $s->artikelAnlegen($d), 201));
        $router->get('/api/v1/artikel/{id}', $this->api(fn (Schnittstelle $s, array $d, array $p): array => $s->artikel((int) $p['id'])));
        $router->post('/api/v1/artikel/{id}', $this->api(fn (Schnittstelle $s, array $d, array $p): array => $s->artikelAendern((int) $p['id'], $d)));
        $router->post('/api/v1/beitraege', $this->api(fn (Schnittstelle $s, array $d): array => $s->beitragAnlegen($d), 201));

        $router->post('/mcp', fn (Request $a): Response => $this->mcp($this->schluesselAusKopf($a)));
        $router->post('/mcp/{schluessel}', fn (Request $a, array $p): Response => $this->mcp((string) $p['schluessel']));

        $router->get(self::SEITE, fn (Request $a): Response => $this->seite());
        $router->post(self::SEITE, fn (Request $a): Response => $this->anlegen($a));
        $router->post(self::SEITE . '/{id}/loeschen', fn (Request $a, array $p): Response => $this->loeschen($a, (int) $p['id']));
    }

    // --- REST ---------------------------------------------------------

    private function api(callable $ziel, int $erfolg = 200): callable
    {
        return function (Request $a, array $p = []) use ($ziel, $erfolg): Response {
            $s = $this->schnittstelle($this->schluesselAusKopf($a));
            if ($s === null) {
                return self::fehler(401, 'Der Schlüssel fehlt oder gilt nicht mehr. Erwartet wird die Kopfzeile "Authorization: Bearer msk_…".');
            }
            $daten = [];
            if ($a->methode === 'POST') {
                $daten = $this->json();
                if ($daten === null) {
                    return self::fehler(400, 'Der Rumpf muss ein JSON-Objekt sein.');
                }
            }
            try {
                return Response::json($ziel($s, $daten, $p), $erfolg);
            } catch (NichtGefunden $f) {
                return self::fehler(404, $f->getMessage());
            } catch (AutomatFehler $f) {
                return self::fehler(422, $f->getMessage());
            }
        };
    }

    private static function fehler(int $status, string $text): Response
    {
        return Response::json(['fehler' => $text], $status);
    }

    // --- MCP ----------------------------------------------------------

    private function mcp(?string $schluessel): Response
    {
        $s = $this->schnittstelle($schluessel);
        if ($s === null) {
            return self::fehler(401, 'Der Schlüssel fehlt oder gilt nicht mehr.');
        }
        $anfrage = json_decode($this->rumpf(), true);
        if (!is_array($anfrage)) {
            return Response::json(self::rpcFehler(null, -32700, 'Kein gültiges JSON.'), 400);
        }
        if (array_is_list($anfrage)) {
            $antworten = array_values(array_filter(array_map(fn ($x): ?array => is_array($x) ? $this->rpc($s, $x) : self::rpcFehler(null, -32600, 'Ungültige Anfrage.'), $anfrage)));

            return $antworten === [] ? Response::text('', 202) : Response::json($antworten);
        }
        $antwort = $this->rpc($s, $anfrage);

        // Benachrichtigungen haben keine id und bekommen keine Antwort.
        return $antwort === null ? Response::text('', 202) : Response::json($antwort);
    }

    /** @param array<string,mixed> $x @return array<string,mixed>|null */
    private function rpc(Schnittstelle $s, array $x): ?array
    {
        $methode = $x['method'] ?? null;
        if (!is_string($methode)) {
            return self::rpcFehler($x['id'] ?? null, -32600, 'Ungültige Anfrage.');
        }
        if (!array_key_exists('id', $x)) {
            return null;
        }
        $id = $x['id'];
        $p = is_array($x['params'] ?? null) ? $x['params'] : [];

        return match ($methode) {
            'initialize' => self::rpcOk($id, [
                'protocolVersion' => in_array($p['protocolVersion'] ?? null, self::MCP_VERSIONEN, true) ? $p['protocolVersion'] : self::MCP_VERSIONEN[0],
                'capabilities' => ['tools' => new \stdClass()],
                'serverInfo' => ['name' => 'MeinSlip', 'version' => '1.0.0'],
                'instructions' => 'Verwaltet den eigenen Shop auf MeinSlip: Artikel auflisten, anlegen und ändern, Beiträge schreiben. Neue Artikel im Zweifel als Entwurf anlegen und vor dem Veröffentlichen nachfragen.',
            ]),
            'ping' => self::rpcOk($id, new \stdClass()),
            'tools/list' => self::rpcOk($id, ['tools' => self::werkzeuge()]),
            'tools/call' => self::rpcOk($id, $this->werkzeugRufen($s, (string) ($p['name'] ?? ''), is_array($p['arguments'] ?? null) ? $p['arguments'] : [])),
            default => self::rpcFehler($id, -32601, 'Diese Methode gibt es hier nicht.'),
        };
    }

    /** @param array<string,mixed> $arg @return array<string,mixed> */
    private function werkzeugRufen(Schnittstelle $s, string $name, array $arg): array
    {
        try {
            $ergebnis = match ($name) {
                'shop_anzeigen' => $s->ich(),
                'artikel_auflisten' => ['artikel' => $s->artikelListe()],
                'artikel_anlegen' => $s->artikelAnlegen($arg),
                'artikel_aendern' => $s->artikelAendern((int) ($arg['id'] ?? 0), $arg),
                'beitrag_anlegen' => $s->beitragAnlegen($arg),
                default => throw new AutomatFehler('Dieses Werkzeug gibt es nicht.'),
            };
        } catch (AutomatFehler|NichtGefunden $f) {
            return ['content' => [['type' => 'text', 'text' => $f->getMessage()]], 'isError' => true];
        }

        return ['content' => [['type' => 'text', 'text' => (string) json_encode($ergebnis, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]]];
    }

    /** @return list<array<string,mixed>> */
    private static function werkzeuge(): array
    {
        $felder = [
            'titel' => ['type' => 'string', 'description' => '3 bis 120 Zeichen'],
            'beschreibung' => ['type' => 'string', 'description' => 'Höchstens 3000 Zeichen'],
            'preis' => ['type' => 'string', 'description' => 'Euro zwischen 1 und 1000, zum Beispiel "35" oder "34,90"'],
            'versand' => ['type' => 'string', 'description' => 'Hinweis zum Versand, höchstens 200 Zeichen'],
            'status' => ['type' => 'string', 'enum' => Shop::STATUS, 'description' => 'entwurf ist nur für die Anbieterin sichtbar, online steht im Shop'],
            'kategorie' => ['type' => 'string', 'enum' => Shop::KATEGORIEN],
            'plz' => ['type' => 'string', 'description' => 'Postleitzahl des Standorts, freiwillig'],
            'land' => ['type' => 'string', 'description' => 'Ländercode zur Postleitzahl, Standard DE'],
            'uebergabe' => ['type' => 'boolean', 'description' => 'Persönliche Übergabe möglich. Braucht eine Postleitzahl.'],
            'fotos' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Fotos als Base64 (JPEG, PNG oder WebP, je höchstens 8 MB). Werden angehängt.'],
        ];
        $leer = ['type' => 'object', 'properties' => new \stdClass()];

        return [
            ['name' => 'shop_anzeigen', 'description' => 'Zeigt, zu welchem Shop dieser Zugang gehört, samt erlaubten Kategorien und Status.', 'inputSchema' => $leer, 'annotations' => ['readOnlyHint' => true]],
            ['name' => 'artikel_auflisten', 'description' => 'Listet alle Artikel des eigenen Shops, auch Entwürfe.', 'inputSchema' => $leer, 'annotations' => ['readOnlyHint' => true]],
            ['name' => 'artikel_anlegen', 'description' => 'Legt einen neuen Artikel im eigenen Shop an. Ohne Status wird es ein Entwurf.', 'inputSchema' => ['type' => 'object', 'properties' => $felder, 'required' => ['titel', 'preis']]],
            ['name' => 'artikel_aendern', 'description' => 'Ändert einen Artikel des eigenen Shops. Nur die mitgegebenen Felder ändern sich.', 'inputSchema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer', 'description' => 'Nummer des Artikels']] + $felder, 'required' => ['id']]],
            ['name' => 'beitrag_anlegen', 'description' => 'Schreibt einen Beitrag auf das eigene Profil. Er erscheint sofort in der Timeline.', 'inputSchema' => ['type' => 'object', 'properties' => [
                'text' => ['type' => 'string', 'description' => 'Höchstens 1000 Zeichen'],
                'foto' => ['type' => 'string', 'description' => 'Ein Foto als Base64, freiwillig'],
                'nur_follower' => ['type' => 'boolean', 'description' => 'Nur für Follower sichtbar'],
            ]]],
        ];
    }

    /** @return array<string,mixed> */
    private static function rpcOk(mixed $id, mixed $ergebnis): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $ergebnis];
    }

    /** @return array<string,mixed> */
    private static function rpcFehler(mixed $id, int $code, string $text): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $text]];
    }

    // --- Anmeldung und Rumpf ------------------------------------------

    private function schnittstelle(?string $schluessel): ?Schnittstelle
    {
        $shop = (new ApiSchluessel($this->k->db()))->shopZu($schluessel);

        return $shop === null ? null : new Schnittstelle($this->k->db(), $shop, $this->k->basisUrl());
    }

    private function schluesselAusKopf(Request $a): ?string
    {
        // Manche Hoster reichen "Authorization" nur ueber die Umleitung durch.
        $kopf = $a->kopfzeile('authorization') ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);

        return is_string($kopf) && preg_match('/^Bearer\s+(\S+)$/i', trim($kopf), $t) ? $t[1] : null;
    }

    private function rumpf(): string
    {
        if ($this->rumpf !== null) {
            return ($this->rumpf)();
        }
        $roh = file_get_contents('php://input', false, null, 0, self::MAX_ANFRAGE_BYTES);

        return $roh === false ? '' : $roh;
    }

    /** @return array<string,mixed>|null */
    private function json(): ?array
    {
        $roh = $this->rumpf();
        if (trim($roh) === '') {
            return [];
        }
        $daten = json_decode($roh, true);

        return is_array($daten) && ($daten === [] || !array_is_list($daten)) ? $daten : null;
    }

    // --- Einstellungen: Verbindungen ----------------------------------

    /** @param array{art:string,text:string}|null $meldung */
    private function seite(?string $neu = null, ?array $meldung = null): Response
    {
        $ich = $this->k->anbieterin();
        if ($ich === null && $this->k->kaeufer() === null) {
            return Response::weiterleitung('/konto/anmelden');
        }

        // Ohne Shop gibt es nichts zu verbinden. Die Seite erklaert dann nur.
        return $this->k->seite('automat.bereich-verbindungen', [
            'titel' => t('automatapi.titel') . ' · MeinSlip',
            'meldung' => $meldung ?? Kontext::meldungHolen(self::W),
            'mitShop' => $ich !== null,
            'schluessel' => $ich === null ? [] : (new ApiSchluessel($this->k->db()))->von((int) $ich['id']),
            'neu' => $neu,
            'basis' => $this->k->basisUrl(),
        ]);
    }

    private function anlegen(Request $a): Response
    {
        $ich = $this->k->anbieterin();
        if ($ich === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->zurueck(t('automatshop.formular_abgelaufen'), 'fehler');
        }
        try {
            $neu = (new ApiSchluessel($this->k->db()))->anlegen((int) $ich['id'], (string) $a->eingabe('name', ''));
        } catch (AutomatFehler $f) {
            return $this->zurueck($f->getMessage(), 'fehler');
        }

        // Der Schluessel steht nur in dieser einen Antwort. Deshalb keine
        // Weiterleitung: Er soll weder in ein Cookie noch in eine Adresse.
        return $this->seite($neu['token'], ['art' => 'ok', 'text' => t('automatapi.angelegt')]);
    }

    private function loeschen(Request $a, int $id): Response
    {
        $ich = $this->k->anbieterin();
        if ($ich === null) {
            return Response::weiterleitung('/konto/anmelden');
        }
        if (!Formularschutz::gueltig($a)) {
            return $this->zurueck(t('automatshop.formular_abgelaufen'), 'fehler');
        }
        (new ApiSchluessel($this->k->db()))->loeschen((int) $ich['id'], $id);

        return $this->zurueck(t('automatapi.geloescht'));
    }

    private function zurueck(string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art, self::W);

        return Response::weiterleitung(self::SEITE, 303);
    }
}
