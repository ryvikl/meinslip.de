<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

use MeinSlip\Core\Env;

/**
 * Zugangsdaten fuer das Postfach aus der .env. Das Passwort steht nur dort,
 * nie in der Datenbank und nie im Repository.
 */
final class MailKonfig
{
    public function __construct(
        public readonly string $host,
        public readonly string $benutzer,
        public readonly string $passwort,
        public readonly string $absender,
        public readonly string $absenderName,
        public readonly int $imapPort = 993,
        public readonly int $smtpPort = 465,
        public readonly bool $zertifikatPruefen = true,
    ) {
    }

    public static function ausEnv(): ?self
    {
        $host = trim((string) Env::get('MAIL_HOST', ''));
        $benutzer = trim((string) Env::get('MAIL_BENUTZER', ''));
        $passwort = (string) Env::get('MAIL_PASSWORT', '');
        $absender = trim((string) Env::get('MAIL_ABSENDER', ''));
        if ($host === '' || $benutzer === '' || $passwort === '' || !filter_var($absender, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return new self(
            $host,
            $benutzer,
            $passwort,
            $absender,
            trim((string) Env::get('MAIL_ABSENDER_NAME', 'MeinSlip')) ?: 'MeinSlip',
            (int) (Env::get('MAIL_IMAP_PORT', '993') ?: 993),
            (int) (Env::get('MAIL_PORT', '465') ?: 465),
            Env::bool('MAIL_ZERTIFIKAT_PRUEFEN', true),
        );
    }

    /** @return resource */
    public function verbinden(int $port, bool $direktTls)
    {
        $kontext = stream_context_create(['ssl' => [
            'verify_peer' => $this->zertifikatPruefen,
            'verify_peer_name' => $this->zertifikatPruefen,
            'allow_self_signed' => !$this->zertifikatPruefen,
            'SNI_enabled' => true,
            'peer_name' => $this->host,
        ]]);
        $ziel = ($direktTls ? 'ssl://' : 'tcp://') . $this->host . ':' . $port;
        $fehlerNr = 0;
        $fehlerText = '';
        $strom = @stream_socket_client($ziel, $fehlerNr, $fehlerText, 15, STREAM_CLIENT_CONNECT, $kontext);
        if ($strom === false) {
            throw new MailFehler('Keine Verbindung zum Mailserver ' . $this->host . ':' . $port . ' (' . trim($fehlerText) . ').');
        }
        stream_set_timeout($strom, 30);

        return $strom;
    }
}
