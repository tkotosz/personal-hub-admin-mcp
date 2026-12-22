<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** The brain's rows as the tools give them: an ID says what it is of. */
final readonly class MemoryRows
{
    /**
     * A memory named by another row, with what else was asked for of it.
     *
     * @param array<mixed> $row
     * @return array<string, mixed>
     */
    public static function memory(array $row): array
    {
        $named = ['memoryId' => $row['id'] ?? null];
        foreach (['kind', 'title', 'happenedFrom', 'happenedTo', 'deleted'] as $field) {
            if (array_key_exists($field, $row)) {
                $named[$field] = $row[$field];
            }
        }

        return $named;
    }

    /**
     * @param callable(array<mixed>): array<string, mixed> $shape
     * @return list<array<string, mixed>>
     */
    public static function each(mixed $rows, callable $shape): array
    {
        $shaped = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row)) {
                $shaped[] = $shape($row);
            }
        }

        return $shaped;
    }

    /** An object with nothing in it stays an object: an empty array would be written as a list. */
    public static function object(mixed $value): mixed
    {
        return is_array($value) && $value !== [] ? $value : (object)[];
    }

    /**
     * A page of rows, or null when the answer is not one.
     *
     * @param array<string, mixed> $page
     * @param callable(array<mixed>): array<string, mixed> $shape
     * @return array<string, mixed>|null
     */
    public static function page(array $page, string $name, callable $shape): ?array
    {
        $info = $page['pageInfo'] ?? null;
        if (!is_array($page['nodes'] ?? null) || !is_array($info) || !is_int($page['totalCount'] ?? null)) {
            return null;
        }

        return [
            $name => self::each($page['nodes'], $shape),
            'pageInfo' => [
                'hasNextPage' => ($info['hasNextPage'] ?? null) === true,
                'endCursor' => $info['endCursor'] ?? null,
            ],
            'totalCount' => $page['totalCount'],
        ];
    }
}
