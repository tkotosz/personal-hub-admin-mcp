<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** Replies kept to a size: texts cut, lists cut, only the fields a tool names. */
final readonly class Bounded
{
    private const int TEXT = 300;
    private const int LIST = 10;

    /**
     * The named fields of a row, each cut to size (a nested row's, too).
     *
     * @param array<mixed> $row
     * @param list<string> $fields
     * @return array<string, mixed>
     */
    public static function row(array $row, array $fields): array
    {
        $kept = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $row)) {
                $kept[$field] = self::value($row[$field]);
            }
        }

        return $kept;
    }

    public static function value(mixed $value): mixed
    {
        if (is_string($value)) {
            return mb_substr($value, 0, self::TEXT, 'UTF-8');
        }
        if (!is_array($value)) {
            return is_scalar($value) ? $value : null;
        }

        return array_map(self::value(...), array_slice($value, 0, self::LIST, true));
    }
}
