<?php

declare(strict_types=1);

namespace App\Application\Remember\Data;

use App\Application\Shared\MemoryFields;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;

final readonly class AuthoredNote
{
    public const int MAX_TEXT_LENGTH = MemoryFields::MAX_NOTE;

    private function __construct(public BrainMemoryId $memoryId, public string $text)
    {
    }

    public static function from(BrainMemoryId $memoryId, mixed $text): self|Problem
    {
        // A failed UTF-8 match and a note without content both give a refusal.
        if (
            // @phpstan-ignore theCodingMachineSafe.function
            !is_string($text) || preg_match('/\S/u', $text) !== 1
            || mb_strlen($text, 'UTF-8') > self::MAX_TEXT_LENGTH
        ) {
            return new Problem(
                'invalid_input',
                'Note text must contain between 1 and 4000 characters including non-space text.',
            );
        }

        return new self($memoryId, $text);
    }
}
