<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class BrainMemoryId
{
    public const string OWNER_PATTERN =
        '^owner/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

    private function __construct(private string $id)
    {
    }

    public static function from(mixed $id): self|Problem
    {
        // A failed match and an invalid value both give a refusal.
        // @phpstan-ignore theCodingMachineSafe.function
        if (!is_string($id) || preg_match('~' . self::OWNER_PATTERN . '~D', $id) !== 1) {
            return new Problem('invalid_input', 'Use the exact owner/<uuid> memory ID.');
        }

        return new self(strtolower($id));
    }

    public function asString(): string
    {
        return $this->id;
    }
}
