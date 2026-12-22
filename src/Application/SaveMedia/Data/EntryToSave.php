<?php

declare(strict_types=1);

namespace App\Application\SaveMedia\Data;

final readonly class EntryToSave
{
    /**
     * @param string|null $id the entry to change; null adds a new one
     * @param array<string, mixed> $fields null in a change clears the field
     */
    public function __construct(public ?string $id, public array $fields)
    {
    }
}
