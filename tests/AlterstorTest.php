<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Http\Automat\Kontext;
use PHPUnit\Framework\TestCase;

/** Nach der Altersfrage geht es zurück auf die eigene Seite, nie woandershin. */
final class AlterstorTest extends TestCase
{
    public function testEigenePfadeBleibenErhalten(): void
    {
        foreach (['/', '/shops', '/shop/lena-noir?zeige=beitraege', '/s/abcdefghjkmnpqrstuvwxy'] as $pfad) {
            $this->assertSame($pfad, Kontext::eigenerPfad($pfad));
        }
    }

    public function testFremdeZieleFuehrenZurStartseite(): void
    {
        foreach (['', 'shops', 'https://example.com/', '//example.com', '/\\example.com', "/a\nb", '/a b', '/' . str_repeat('a', 400)] as $ziel) {
            $this->assertSame('/', Kontext::eigenerPfad($ziel));
        }
    }
}
