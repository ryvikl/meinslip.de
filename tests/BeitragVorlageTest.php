<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

final class BeitragVorlageTest extends Testfall
{
    /**
     * Der Baustein wird in einer Schleife eingebunden und teilt sich die
     * Variablen mit der Seite. Ueberschreibt er $shop, bricht die Shop-Seite
     * beim zweiten Beitrag.
     */
    public function testBausteinUeberschreibtKeineVariablenDerSeite(): void
    {
        $quelle = (string) file_get_contents(dirname(__DIR__) . '/resources/views/automat/_beitrag.php');

        self::assertSame(0, preg_match('/\$(shop|konto|slug|artikel|beitraege)\s*=[^=>]/', $quelle));
    }
}
