<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

use RuntimeException;

/** Verbindungs- oder Protokollfehler beim Mailserver. Die Meldung ist fuer Menschen gedacht. */
final class MailFehler extends RuntimeException
{
}
