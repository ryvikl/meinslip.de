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

    /** Jugendschutzprogramme lesen age.xml und age-de.xml aus dem Stammverzeichnis: ganze Seite ab 18. */
    public function testJugendschutzLabelStuftDieSeiteAb18Ein(): void
    {
        foreach (['age.xml' => true, 'age-de.xml' => false] as $datei => $mitLand) {
            $xml = simplexml_load_file(dirname(__DIR__) . '/public/' . $datei);
            $this->assertTrue($xml !== false, $datei . ' ist kein gültiges XML');
            $this->assertSame('age-declaration', $xml->getName());
            $this->assertSame('18', (string) $xml->{'ageblock-labeltype'}->{'default-age'});
            $this->assertSame('true', (string) $xml->{'ageblock-labeltype'}->xmlfile);
            $marke = $xml->{'ageblock-labeltype-definition'}->{'labeltype-xmlfile'}->label;
            $this->assertSame('*.meinslip.de/*', (string) $marke->scope);
            $this->assertSame('18', (string) $marke->age);
            // Die Länderfassung hat denselben Aufbau, nur ohne den Länderblock.
            $this->assertSame($mitLand, isset($xml->{'ageblock-country'}));
        }
    }

    public function testFremdeZieleFuehrenZurStartseite(): void
    {
        foreach (['', 'shops', 'https://example.com/', '//example.com', '/\\example.com', "/a\nb", '/a b', '/' . str_repeat('a', 400)] as $ziel) {
            $this->assertSame('/', Kontext::eigenerPfad($ziel));
        }
    }
}
