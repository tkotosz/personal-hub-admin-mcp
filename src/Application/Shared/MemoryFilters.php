<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Problem;

/** What narrows a list of memories, checked: only what is given is passed on. */
final readonly class MemoryFilters
{
    /** The kinds a memory can have; a coupon is made by its own tool, and found like any other. */
    public const array KINDS = [...MemoryFields::KINDS_TO_MAKE, 'COUPON'];

    public const int MAX_FIRST = 50;
    public const int MAX_CURSOR = 500;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|Problem
     */
    public static function kindAndTime(array $data): array|Problem
    {
        $filters = [];
        if (isset($data['kind'])) {
            if (!in_array($data['kind'], self::KINDS, true)) {
                return new Problem('invalid_input', 'kind must be one of ' . implode(', ', self::KINDS) . '.');
            }
            $filters['kind'] = $data['kind'];
        }
        foreach (['happenedFrom', 'happenedTo'] as $name) {
            if (isset($data[$name])) {
                $moment = MemoryFields::moment($data[$name], $name);
                if ($moment instanceof Problem) {
                    return $moment;
                }
                $filters[$name] = $moment;
            }
        }

        return $filters;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|Problem
     */
    public static function page(array $data): array|Problem
    {
        $first = $data['first'] ?? 20;
        if (!is_int($first) || $first < 1 || $first > self::MAX_FIRST) {
            return new Problem('invalid_input', 'first must be between 1 and ' . self::MAX_FIRST . '.');
        }
        if (!isset($data['after'])) {
            return ['first' => $first];
        }
        $after = MemoryFields::text($data['after'], 'after', self::MAX_CURSOR);

        return $after instanceof Problem ? $after : ['first' => $first, 'after' => $after];
    }
}
