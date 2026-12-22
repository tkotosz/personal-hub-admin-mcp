<?php

declare(strict_types=1);

namespace App\Application\Shared;

final readonly class Fields
{
    /**
     * @param array<mixed> $row
     * @param list<string> $names
     * @return array<string, mixed> these fields, null for one that is not there
     */
    public static function only(array $row, array $names): array
    {
        $fields = [];
        foreach ($names as $name) {
            $fields[$name] = $row[$name] ?? null;
        }

        return $fields;
    }
}
