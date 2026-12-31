<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class BrainMemoryId
{
    public const string OWNER_PATTERN =
        '^owner/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

    /** A memory of any mind: the owner's or an agent's own (Agent). Brain answers only for what the caller may read. */
    public const string ANY_PATTERN =
        '^(owner|claude|chatgpt|gemini|muse)/'
        . '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

    /** The plain UUID of a change-log action (actions belong to no mind). */
    public const string ACTION_PATTERN =
        '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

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

    /** A memory ID as the brain writes it: its mind, then its UUID. */
    public static function fromAnyMind(mixed $id): self|Problem
    {
        // A failed match and an invalid value both give a refusal.
        // @phpstan-ignore theCodingMachineSafe.function
        if (!is_string($id) || preg_match('~' . self::ANY_PATTERN . '~D', $id) !== 1) {
            return new Problem('invalid_input', 'Use the exact memory ID, as the tools give it (owner/<uuid>).');
        }

        return new self(strtolower($id));
    }
}
