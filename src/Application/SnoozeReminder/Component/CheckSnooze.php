<?php

declare(strict_types=1);

namespace App\Application\SnoozeReminder\Component;

use App\Application\Shared\LocalDate;
use App\Application\Shared\ReminderChange;
use App\Domain\Input;
use App\Domain\Problem;
use Safe\DateTimeImmutable;

use function Safe\preg_match;

final class CheckSnooze
{
    private const string INSTANT = '/^\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):[0-5]\d'
        . '(?::[0-5]\d(?:\.\d+)?)?(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))$/D';

    public function __invoke(Input $input): ReminderChange|Problem
    {
        $until = $input->data['until'] ?? null;
        if (!is_string($until) || preg_match(self::INSTANT, $until) !== 1 || !LocalDate::valid(substr($until, 0, 10))) {
            return new Problem('invalid_input', 'until must be an ISO 8601 date-time with Z or an explicit offset.');
        }
        return ReminderChange::occurrence($input->data, new DateTimeImmutable($until)->format(DATE_ATOM));
    }
}
