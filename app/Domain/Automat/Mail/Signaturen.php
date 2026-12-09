<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

use MeinSlip\Core\Database;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Zeit;

final class Signaturen
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function alle(): array
    {
        return $this->db->alle('SELECT * FROM automat_mail_signaturen ORDER BY ist_standard DESC, name ASC');
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_mail_signaturen WHERE id = ?', [$id]);
    }

    /** @return array<string,mixed>|null */
    public function standard(): ?array
    {
        return $this->db->eine('SELECT * FROM automat_mail_signaturen ORDER BY ist_standard DESC, id ASC LIMIT 1');
    }

    public function speichern(?int $id, string $name, string $text, bool $standard): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) {
            throw new AutomatFehler('Bitte einen Namen mit höchstens 80 Zeichen angeben.');
        }
        $text = rtrim(str_replace("\r\n", "\n", $text));
        if (mb_strlen($text) > 2000) {
            throw new AutomatFehler('Die Signatur darf höchstens 2000 Zeichen lang sein.');
        }

        return $this->db->transaktion(function () use ($id, $name, $text, $standard): int {
            if ($standard) {
                $this->db->ausfuehren('UPDATE automat_mail_signaturen SET ist_standard = 0');
            }
            if ($id === null) {
                $id = $this->db->einfuegen('automat_mail_signaturen', [
                    'name' => $name, 'text' => $text, 'ist_standard' => $standard ? 1 : 0, 'angelegt_am' => Zeit::jetzt(),
                ]);
            } else {
                $this->finden($id) ?? throw new AutomatFehler('Signatur nicht gefunden.');
                $this->db->ausfuehren(
                    'UPDATE automat_mail_signaturen SET name = ?, text = ?' . ($standard ? ', ist_standard = 1' : '') . ' WHERE id = ?',
                    [$name, $text, $id]
                );
            }

            return $id;
        });
    }

    public function loeschen(int $id): void
    {
        $this->db->ausfuehren('DELETE FROM automat_mail_signaturen WHERE id = ?', [$id]);
    }

    /** Text + Signatur nach Konvention "-- " + Zitat. */
    public static function zusammensetzen(string $text, ?string $signatur, string $zitat = ''): string
    {
        $text = rtrim(str_replace("\r\n", "\n", $text));
        if ($signatur !== null && trim($signatur) !== '') {
            $text .= "\n\n-- \n" . rtrim($signatur);
        }
        if (trim($zitat) !== '') {
            $text .= "\n\n" . rtrim(str_replace("\r\n", "\n", $zitat));
        }

        return $text . "\n";
    }
}
