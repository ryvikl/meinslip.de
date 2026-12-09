<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;

/** Fotos und Sprachnachrichten im Chat, Videos in Beitraegen, Beitraege nur fuer Follower. */
final class MedienChatVideoTest extends Testfall
{
    /** @var list<string> */
    private array $weg = [];

    protected function tearDown(): void
    {
        foreach ($this->weg as $pfad) {
            @unlink($pfad);
        }
        parent::tearDown();
    }

    /** @return array{0:int,1:int} */
    private function buehne(): array
    {
        $a = (new Anbieterinnen($this->db))->anlegen(['pseudonym' => 'Mila', 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1], false);

        return [$a, (new Kaeuferkonten($this->db))->registrieren('k@example.invalid', 'geheim-12345', true, 'jonas')];
    }

    /** @return array{tmp_name:string,error:int,name:string,size:int} */
    private function datei(string $inhalt, string $name): array
    {
        $pfad = (string) tempnam(sys_get_temp_dir(), 'ms');
        file_put_contents($pfad, $inhalt);
        $this->weg[] = $pfad;

        return ['tmp_name' => $pfad, 'error' => UPLOAD_ERR_OK, 'name' => $name, 'size' => strlen($inhalt)];
    }

    private function wav(): string
    {
        $daten = str_repeat("\0", 800);

        return 'RIFF' . pack('V', 36 + strlen($daten)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8) . 'data' . pack('V', strlen($daten)) . $daten;
    }

    private function mp4(): string
    {
        return pack('N', 24) . 'ftypmp42' . pack('N', 0) . 'mp42isom' . pack('N', 8) . 'mdat' . str_repeat("\0", 64);
    }

    public function testSprachnachrichtGehtOhneTextUndNurDieBeteiligtenFindenSie(): void
    {
        [$a, $k] = $this->buehne();
        $chat = new Chat($this->db);
        $u = $chat->unterhaltung($k, $a);
        $echt = static fn (string $p): bool => true;

        $anhang = $chat->anhangAnnehmen($this->datei($this->wav(), 'ton.wav'), $echt);
        self::assertSame('audio', $anhang['art']);
        $n = $chat->senden($u, Chat::KAEUFER, '', null, false, $anhang);
        $gefunden = $chat->anhang($u, $n);
        self::assertTrue($gefunden !== null && is_file($gefunden['pfad']));
        $this->weg[] = $gefunden['pfad'];
        self::assertSame('audio/wav', $gefunden['typ']);
        self::assertNull($chat->anhang($u + 1, $n));
        self::assertSame('audio', $chat->nachrichten($u)[0]['datei_art']);
    }

    public function testLeereNachrichtOhneAnhangUndFremdeDateienBleibenDraussen(): void
    {
        [$a, $k] = $this->buehne();
        $chat = new Chat($this->db);
        $u = $chat->unterhaltung($k, $a);
        $echt = static fn (string $p): bool => true;

        foreach ([
            fn () => $chat->senden($u, Chat::KAEUFER, '   '),
            fn () => $chat->anhangAnnehmen($this->datei('<?php echo 1;', 'boese.php'), $echt),
            fn () => $chat->anhangAnnehmen($this->datei($this->wav(), 'ton.wav'), static fn (string $p): bool => false),
        ] as $tun) {
            try {
                $tun();
                self::fail('Haette abgelehnt werden muessen.');
            } catch (AutomatFehler) {
                self::assertTrue(true);
            }
        }
    }

    public function testVideoBeitragUndNurFuerFollower(): void
    {
        [$a, $k] = $this->buehne();
        $profil = new Profil($this->db, static fn (string $p): bool => true);

        $offen = $profil->beitragAnlegen($a, 'Kurzes Video', $this->datei($this->mp4(), 'clip.mp4'));
        $b = $profil->einBeitrag($offen, false, $k);
        self::assertSame('video/mp4', $b['video_typ']);
        self::assertNull($b['bild']);
        $pfad = \MeinSlip\Domain\Automat\Medien::pfad((string) $b['video']);
        self::assertTrue($pfad !== null && is_file($pfad));

        $zu = $profil->beitragAnlegen($a, 'Nur fuer euch', null, null, true);
        self::assertSame(1, (int) $profil->einBeitrag($zu, false, $k)['nur_follower']);
        self::assertSame(0, (int) $profil->einBeitrag($zu, false, $k)['folge']);
        $profil->folgen($k, $a);
        self::assertSame(1, (int) $profil->einBeitrag($zu, false, $k)['folge']);
        self::assertSame(0, (int) $profil->einBeitrag($zu, false, null)['folge']);

        $profil->beitragLoeschen($offen, $a);
        self::assertFalse(is_file((string) $pfad));
    }
}
