<?php

declare(strict_types=1);

namespace App\Application\Shared;

use function Safe\preg_match;

final class LocalDate
{
    /** @phpstan-assert-if-true =string $date */
    public static function valid(mixed $date): bool
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1
            && checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
    }
}
