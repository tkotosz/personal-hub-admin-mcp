<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class BrainMemoryId
{
    public const string OWNER_PATTERN =
        '^owner/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

    /** A memory of either mind: the owner's or Claude's own. */
    public const string ANY_PATTERN =
        '^(owner|claude)/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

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

    /** An owner or Claude memory ID, as the brain writes it: `owner/<uuid>` or `claude/<uuid>`. */
    public static function fromAnyMind(mixed $id): self|Problem
    {
        // A failed match and an invalid value both give a refusal.
        // @phpstan-ignore theCodingMachineSafe.function
        if (!is_string($id) || preg_match('~' . self::ANY_PATTERN . '~D', $id) !== 1) {
            return new Problem('invalid_input', 'Use the exact owner/<uuid> or claude/<uuid> memory ID.');
        }

        return new self(strtolower($id));
    }
}
