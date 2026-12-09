<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Push;

final class PushTest extends Testfall
{
    /** Das Geraet entschluesselt nach RFC 8291, so wie es ein Browser tut. */
    private static function entschluesseln(string $koerper, string $geraetPem, string $geraetPunkt, string $geheimnis): string
    {
        $salz = substr($koerper, 0, 16);
        $punkt = substr($koerper, 21, 65);
        $rest = substr($koerper, 86);
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $punkt), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $gemeinsam = openssl_pkey_derive($pem, $geraetPem, 32);
        $ikm = hash_hkdf('sha256', $gemeinsam, 32, "WebPush: info\0" . $geraetPunkt . $punkt, $geheimnis);
        $schluessel = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salz);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salz);

        return (string) openssl_decrypt(substr($rest, 0, -16), 'aes-128-gcm', $schluessel, OPENSSL_RAW_DATA, $nonce, substr($rest, -16));
    }

    public function testNutzlastKommtBeimGeraetLesbarAn(): void
    {
        [$geraetPem, $geraetPunkt] = Push::neuesPaar();
        $geheimnis = random_bytes(16);

        $koerper = Push::verschluesseln('{"titel":"Hallo"}', $geraetPunkt, $geheimnis);

        self::assertSame(4096, unpack('N', substr($koerper, 16, 4))[1]);
        self::assertSame(65, ord($koerper[20]));
        self::assertSame('{"titel":"Hallo"}' . "\x02", self::entschluesseln($koerper, $geraetPem, $geraetPunkt, $geheimnis));
    }

    public function testTokenIstGueltigSigniert(): void
    {
        [$pem, $punkt] = Push::neuesPaar();
        $token = Push::jwt($pem, 'https://fcm.googleapis.com', 'https://meinslip.de', 1000);
        [$kopf, $inhalt, $signatur] = explode('.', $token);

        self::assertSame(['aud' => 'https://fcm.googleapis.com', 'exp' => 44200, 'sub' => 'https://meinslip.de'], json_decode(Push::roh($inhalt), true));
        $roh = Push::roh($signatur);
        self::assertSame(64, strlen($roh));
        $zahl = static fn (string $z): string => "\x02" . chr(strlen($z = (ord(ltrim($z, "\0")[0] ?? "\0") > 0x7f ? "\0" : '') . ltrim($z, "\0"))) . $z;
        $der = $zahl(substr($roh, 0, 32)) . $zahl(substr($roh, 32));
        $der = "\x30" . chr(strlen($der)) . $der;
        $oeffentlich = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $punkt), 64, "\n") . "-----END PUBLIC KEY-----\n";
        self::assertSame(1, openssl_verify($kopf . '.' . $inhalt, $der, $oeffentlich, OPENSSL_ALGO_SHA256));
    }

    public function testSendenAnFollowerUndAufraeumenToterGeraete(): void
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);
        $konten = new Kaeuferkonten($this->db);
        $k1 = $konten->registrieren('a@example.invalid', 'geheim-12345', true, 'anna');
        $k2 = $konten->registrieren('b@example.invalid', 'geheim-12345', true, 'bert');
        (new Profil($this->db))->folgen($k1, $a);
        (new Profil($this->db))->folgen($k2, $a);
        $gesendet = [];
        $push = new Push($this->db, 'https://meinslip.de', function (string $url, array $kopf, string $koerper) use (&$gesendet): int {
            $gesendet[] = [$url, $kopf];

            return str_contains($url, 'tot') ? 410 : 201;
        });
        $punkt = Push::b64(Push::neuesPaar()[1]);
        $auth = Push::b64(random_bytes(16));
        $push->abonnieren($k1, null, 'https://fcm.googleapis.com/fcm/send/lebt', $punkt, $auth);
        $push->abonnieren($k2, null, 'https://web.push.apple.com/tot', $punkt, $auth);

        self::assertSame(1, $push->anFollower($a, 'Mila', 'Neuer Beitrag', '/beitrag/1'));
        self::assertCount(2, $gesendet);
        self::assertTrue(str_starts_with($gesendet[0][1][4], 'Authorization: vapid t='));
        self::assertSame(0, $push->alleVon($k2, null));
        self::assertSame(1, $push->alleVon($k1, null));
        self::assertSame($push->schluessel()['oeffentlich'], $push->schluessel()['oeffentlich']);
        self::assertSame(0, $push->anAnbieterin($a, 'x', 'y', '/'));
    }

    public function testFremdeAdressenWerdenNichtAngenommen(): void
    {
        $push = new Push($this->db, 'https://meinslip.de', static fn (): int => 201);
        $punkt = Push::b64(Push::neuesPaar()[1]);
        $auth = Push::b64(random_bytes(16));
        foreach ([['https://boese.example/x', $punkt, $auth], ['http://fcm.googleapis.com/x', $punkt, $auth], ['https://fcm.googleapis.com/x', 'kurz', $auth]] as [$e, $p, $s]) {
            try {
                $push->abonnieren(1, null, $e, $p, $s);
                self::fail('Haette abgelehnt werden muessen: ' . $e);
            } catch (AutomatFehler) {
                self::assertTrue(true);
            }
        }
    }
}
