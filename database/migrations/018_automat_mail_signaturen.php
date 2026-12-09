<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/** Signaturen fuer E-Mails aus dem Adminbereich. Eine davon ist Standard. */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Mail-Signaturen';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        $db->ddl($d->tabelle('automat_mail_signaturen', [
            $d->id(),
            $d->text('name', 80),
            $d->langtext('text'),
            $d->jaNein('ist_standard', false),
            $d->angelegtAm(),
        ]));

        $db->einfuegen('automat_mail_signaturen', [
            'name' => 'MeinSlip',
            'text' => "Viele Grüße\nDein MeinSlip-Team\n\nhello@meinslip.de · meinslip.de\nChic & Chill GmbH · Leipziger Straße 90 · 04552 Borna\nAmtsgericht Leipzig HRB 45544 · Geschäftsführer: Robby Klier, Linda Enzmann",
            'ist_standard' => 1,
            'angelegt_am' => gmdate('Y-m-d H:i:s'),
        ]);
    }
};
