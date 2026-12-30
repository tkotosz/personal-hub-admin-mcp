<?php

declare(strict_types=1);

namespace App\Application\SetReminder\Component;

use App\Application\Shared\LocalDate;
use App\Application\Shared\ReminderChange;
use App\Domain\Input;
use App\Domain\Problem;
use DateTimeZone;

use function Safe\preg_match;

final readonly class PrepareReminder
{
    public function __construct(private DateTimeZone $zone)
    {
    }

    public function __invoke(Input $input): ReminderChange|Problem
    {
        $args = $input->data;
        $date = $args['date'] ?? null;
        $title = $args['title'] ?? null;
        $key = $args['key'] ?? null;
        if (
            !is_string($title) || trim($title) === '' || !LocalDate::valid($date)
            || !is_string($key) || trim($key) === ''
        ) {
            return new Problem('invalid_input', 'A title, valid date and key are required.');
        }
        if (
            isset($args['time']) && (!is_string($args['time'])
            || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $args['time']) !== 1)
        ) {
            return new Problem('invalid_input', 'time must use 24-hour HH:MM format.');
        }
        if (isset($args['type']) && !in_array($args['type'], ['at', 'event', 'deadline'], true)) {
            return new Problem('invalid_input', 'type must be at, event or deadline.');
        }
        $definition = ['title' => trim($title), 'date' => $date, 'zone' => $this->zone->getName()];
        $options = array_intersect_key(
            $args,
            array_flip(['time', 'type', 'repeat', 'context', 'sticky', 'closesItself']),
        );
        return ReminderChange::create($definition + $options, $key);
    }
}
