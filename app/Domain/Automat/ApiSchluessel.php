<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Schluessel fuer API und MCP. Jeder gehoert zu genau einem Shop und darf
 * dasselbe wie die Anbieterin in ihrem Bereich: Artikel und Beitraege.
 * In der Datenbank liegt nur der Hash. Wer den Schluessel verliert, legt
 * einen neuen an und loescht den alten.
 */
final class ApiSchluessel
{
    public const VORSATZ = 'msk_';
    public const MAX_JE_SHOP = 5;

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{id:int,token:string} Der Schluessel im Klartext, nur dieses eine Mal. */
    public function anlegen(int $anbieterinId, string $name): array
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 60) {
            throw new AutomatFehler('Gib der Verbindung einen Namen mit höchstens 60 Zeichen.');
        }
        if (count($this->von($anbieterinId)) >= self::MAX_JE_SHOP) {
            throw new AutomatFehler('Mehr als ' . self::MAX_JE_SHOP . ' Verbindungen gehen nicht. Lösch erst eine alte.');
        }
        $token = self::VORSATZ . bin2hex(random_bytes(24));
        $id = $this->db->einfuegen('automat_api_schluessel', [
            'anbieterin_id' => $anbieterinId,
            'name' => $name,
            'token_hash' => hash('sha256', $token),
            'anfang' => substr($token, 0, 10),
            'angelegt_am' => Zeit::jetzt(),
        ]);

        return ['id' => $id, 'token' => $token];
    }

    /** @return list<array<string,mixed>> */
    public function von(int $anbieterinId): array
    {
        return $this->db->alle(
            'SELECT id, name, anfang, zuletzt_benutzt_am, angelegt_am FROM automat_api_schluessel WHERE anbieterin_id = ? ORDER BY id DESC',
            [$anbieterinId]
        );
    }

    public function loeschen(int $anbieterinId, int $id): void
    {
        $this->db->ausfuehren('DELETE FROM automat_api_schluessel WHERE id = ? AND anbieterin_id = ?', [$id, $anbieterinId]);
    }

    /**
     * Der Shop zum Schluessel. Gesperrte Zugaenge kommen auch hier nicht rein.
     *
     * @return array<string,mixed>|null
     */
    public function shopZu(?string $token): ?array
    {
        if ($token === null || !preg_match('/^' . self::VORSATZ . '[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $hash = hash('sha256', $token);
        $shop = $this->db->eine(
            'SELECT a.* FROM automat_api_schluessel s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id
             WHERE s.token_hash = ? AND a.alter_status <> ?',
            [$hash, Anbieterinnen::ALTER_ABGELEHNT]
        );
        if ($shop !== null) {
            $this->db->ausfuehren('UPDATE automat_api_schluessel SET zuletzt_benutzt_am = ? WHERE token_hash = ?', [Zeit::jetzt(), $hash]);
        }

        return $shop;
    }
}
