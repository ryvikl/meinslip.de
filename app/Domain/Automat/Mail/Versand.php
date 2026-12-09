<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

/**
 * Baut eine Nachricht und schickt sie per SMTP (Port 465 mit TLS von Anfang
 * an, 587 mit STARTTLS). Nur Text, UTF-8, quoted-printable. Kein HTML: Das
 * kommt bei jedem Programm gleich an und landet seltener im Spam.
 */
final class Versand
{
    public const MAX_ANHANG_BYTES = 15 * 1024 * 1024;

    public function __construct(private readonly MailKonfig $konfig)
    {
    }

    /**
     * @param list<string> $an
     * @param list<string> $cc
     * @param list<string> $bcc
     * @param list<array{name:string,typ:string,daten:string}> $anhaenge
     * @param array{in_reply_to?:string,references?:string} $bezug
     * @return string Die gesendete Rohnachricht, zum Ablegen unter "Gesendet".
     */
    public function senden(array $an, array $cc, array $bcc, string $betreff, string $text, array $anhaenge = [], array $bezug = []): string
    {
        $alle = array_values(array_unique(array_merge($an, $cc, $bcc)));
        if ($an === []) {
            throw new MailFehler('Bitte mindestens einen Empfänger angeben.');
        }
        foreach ($alle as $adresse) {
            if (!filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
                throw new MailFehler('Ungültige Adresse: ' . $adresse);
            }
        }
        $groesse = array_sum(array_map(static fn (array $a): int => strlen($a['daten']), $anhaenge));
        if ($groesse > self::MAX_ANHANG_BYTES) {
            throw new MailFehler('Die Anhänge sind zusammen größer als 15 MB.');
        }

        $nachricht = $this->bauen($an, $cc, $betreff, $text, $anhaenge, $bezug);
        $this->uebertragen($alle, $nachricht);

        return $nachricht;
    }

    /**
     * @param list<string> $an
     * @param list<string> $cc
     * @param list<array{name:string,typ:string,daten:string}> $anhaenge
     * @param array{in_reply_to?:string,references?:string} $bezug
     */
    public function bauen(array $an, array $cc, string $betreff, string $text, array $anhaenge = [], array $bezug = []): string
    {
        $domain = substr((string) strrchr($this->konfig->absender, '@'), 1) ?: 'localhost';
        $kopf = [
            'Date: ' . date('r'),
            'From: ' . self::adresse($this->konfig->absenderName, $this->konfig->absender),
            'To: ' . implode(', ', $an),
        ];
        if ($cc !== []) {
            $kopf[] = 'Cc: ' . implode(', ', $cc);
        }
        $kopf[] = 'Subject: ' . self::kodieren(self::einzeilig($betreff));
        $kopf[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
        foreach (['in_reply_to' => 'In-Reply-To', 'references' => 'References'] as $schluessel => $name) {
            $wert = self::einzeilig($bezug[$schluessel] ?? '');
            if ($wert !== '' && preg_match('/^(<[^<>\s]+>\s*)+$/', $wert)) {
                $kopf[] = $name . ': ' . $wert;
            }
        }
        $kopf[] = 'MIME-Version: 1.0';

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $textTeil = "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
            . quoted_printable_encode(str_replace("\n", "\r\n", $text));

        if ($anhaenge === []) {
            return implode("\r\n", $kopf) . "\r\n" . $textTeil . "\r\n";
        }

        $grenze = '=_' . bin2hex(random_bytes(12));
        $kopf[] = 'Content-Type: multipart/mixed; boundary="' . $grenze . '"';
        $rumpf = "--{$grenze}\r\n{$textTeil}\r\n";
        foreach ($anhaenge as $a) {
            $name = self::einzeilig(str_replace('"', '', $a['name']));
            $typ = preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', $a['typ']) ? $a['typ'] : 'application/octet-stream';
            $rumpf .= "--{$grenze}\r\nContent-Type: {$typ}; name=\"" . self::kodieren($name) . "\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name) . "\r\n\r\n"
                . chunk_split(base64_encode($a['daten']), 76, "\r\n");
        }
        $rumpf .= "--{$grenze}--\r\n";

        return implode("\r\n", $kopf) . "\r\n\r\n" . $rumpf;
    }

    /** @param list<string> $empfaenger */
    private function uebertragen(array $empfaenger, string $nachricht): void
    {
        $direkt = !in_array($this->konfig->smtpPort, [25, 587], true);
        $s = $this->konfig->verbinden($this->konfig->smtpPort, $direkt);
        try {
            $this->erwarten($s, [220]);
            $ich = 'meinslip.de';
            $this->sag($s, 'EHLO ' . $ich, [250]);
            if (!$direkt) {
                $this->sag($s, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new MailFehler('Verschlüsselung zum Mailserver fehlgeschlagen.');
                }
                $this->sag($s, 'EHLO ' . $ich, [250]);
            }
            $this->sag($s, 'AUTH LOGIN', [334]);
            $this->sag($s, base64_encode($this->konfig->benutzer), [334]);
            try {
                $this->sag($s, base64_encode($this->konfig->passwort), [235]);
            } catch (MailFehler) {
                throw new MailFehler('Anmeldung beim Versand fehlgeschlagen. Stimmen MAIL_BENUTZER und MAIL_PASSWORT?');
            }
            $this->sag($s, 'MAIL FROM:<' . $this->konfig->absender . '>', [250]);
            foreach ($empfaenger as $adresse) {
                $this->sag($s, 'RCPT TO:<' . $adresse . '>', [250, 251]);
            }
            $this->sag($s, 'DATA', [354]);
            $daten = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $nachricht)) ?? '';
            $daten = str_replace("\n", "\r\n", rtrim($daten, "\n"));
            fwrite($s, $daten . "\r\n.\r\n");
            $this->erwarten($s, [250]);
            fwrite($s, "QUIT\r\n");
        } finally {
            @fclose($s);
        }
    }

    /** @param resource $s @param list<int> $codes */
    private function sag($s, string $befehl, array $codes): string
    {
        fwrite($s, $befehl . "\r\n");

        return $this->erwarten($s, $codes);
    }

    /** @param resource $s @param list<int> $codes */
    private function erwarten($s, array $codes): string
    {
        $antwort = '';
        while (($zeile = fgets($s)) !== false) {
            $antwort .= $zeile;
            if (strlen($zeile) < 4 || $zeile[3] !== '-') {
                break;
            }
        }
        $code = (int) substr($antwort, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new MailFehler('Der Mailserver hat den Versand abgelehnt: ' . mb_substr(trim($antwort), 0, 200));
        }

        return $antwort;
    }

    private static function adresse(string $name, string $email): string
    {
        $name = self::einzeilig($name);

        if ($name === '') {
            return $email;
        }
        $name = preg_match('/^[\x20-\x7e]*$/', $name) ? '"' . addcslashes($name, '"\\') . '"' : self::kodieren($name);

        return $name . ' <' . $email . '>';
    }

    private static function einzeilig(string $wert): string
    {
        return trim(preg_replace('/[\r\n\t]+/', ' ', $wert) ?? '');
    }

    private static function kodieren(string $wert): string
    {
        return preg_match('/^[\x20-\x7e]*$/', $wert) ? $wert : mb_encode_mimeheader($wert, 'UTF-8', 'B', "\r\n");
    }

    /**
     * "a@b.de, Name <c@d.de>" zu einer Liste reiner Adressen.
     *
     * @return list<string>
     */
    public static function adressliste(string $eingabe): array
    {
        $liste = [];
        foreach (Mime::adressenZerlegen(str_replace(';', ',', $eingabe)) as $a) {
            $email = strtolower(trim($a['email']));
            if ($email !== '') {
                $liste[] = $email;
            }
        }

        return array_values(array_unique($liste));
    }
}
