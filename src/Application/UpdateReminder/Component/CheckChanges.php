<?php

declare(strict_types=1);

namespace App\Application\UpdateReminder\Component;

use App\Application\Shared\LocalDate;
use App\Application\UpdateReminder\Data\WantedChanges;
use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

/** Which reminder, and what changes: a field left out stays, time and repeat given as null are taken off. */
final readonly class CheckChanges
{
    private const array FIELDS = ['title', 'date', 'time', 'repeat', 'sticky', 'closesItself'];

    public function __invoke(Input $input): WantedChanges|Problem
    {
        $id = self::text($input->data['id'] ?? null);
        $occurrence = self::text($input->data['occurrence'] ?? null);
        if ($id === null || $occurrence === null) {
            return new Problem('invalid_input', 'id and occurrence are required: get_agenda gives both.');
        }
        $fields = array_intersect_key($input->data, array_flip(self::FIELDS));
        if ($fields === []) {
            return new Problem('invalid_input', 'Give at least one field to change.');
        }
        foreach ($fields as $name => $value) {
            $problem = self::problem($name, $value);
            if ($problem !== null) {
                return new Problem('invalid_input', $problem);
            }
        }
        if (is_string($fields['title'] ?? null)) {
            $fields['title'] = trim($fields['title']);
        }

        return new WantedChanges($id, $occurrence, $fields);
    }

    private static function problem(string $name, mixed $value): ?string
    {
        return match ($name) {
            'title' => self::text($value) === null ? 'title can\'t be empty.' : null,
            'date' => LocalDate::valid($value) ? null : 'date must be a day that exists, as YYYY-MM-DD.',
            'time' => $value === null
                || (is_string($value) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $value) === 1)
                    ? null : 'time must use 24-hour HH:MM format, or be null for none.',
            'repeat' => $value === null || self::text($value) !== null
                ? null : 'repeat must be a cron day, month and weekday, or null for no repeat.',
            default => is_bool($value) ? null : "$name must be true or false.",
        };
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
