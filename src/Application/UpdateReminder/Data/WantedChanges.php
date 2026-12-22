<?php

declare(strict_types=1);

namespace App\Application\UpdateReminder\Data;

final readonly class WantedChanges
{
    /** @param non-empty-array<string, mixed> $fields the new values; null takes the field off */
    public function __construct(public string $id, public string $occurrence, public array $fields)
    {
    }
}
