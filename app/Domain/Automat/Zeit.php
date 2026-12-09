<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

/** Gespeichert wird UTC, angezeigt deutsche Ortszeit. */
final class Zeit
{
    public static function jetzt(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function anzeigen(?string $utc): string
    {
        if ($utc === null || $utc === '') {
            return '–';
        }

        $zeit = new \DateTimeImmutable($utc, new \DateTimeZone('UTC'));

        return $zeit->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('d.m.Y, H:i');
    }
}
