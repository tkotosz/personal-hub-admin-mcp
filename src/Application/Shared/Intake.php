<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** The intake's records as the tools give them: the fields a tool names, sized. */
final readonly class Intake
{
    /**
     * @param array<mixed> $proposal
     * @return array<string, mixed>
     */
    public static function proposal(array $proposal): array
    {
        return Bounded::row($proposal, [
            'proposalId', 'service', 'recordId', 'change', 'kind', 'title', 'sender', 'status', 'outcome',
            'reasons', 'memoryId', 'choices', 'arrivedAt', 'decidedAt', 'error',
        ]);
    }

    /**
     * @param array<mixed> $rule
     * @return array<string, mixed>
     */
    public static function rule(array $rule): array
    {
        return Bounded::row($rule, ['id', 'service', 'kind', 'sender', 'subject', 'keep', 'reason', 'madeBy',
            'madeAt']);
    }

    /** @return array<string, mixed>|null a rule or a proposal of an answer, null when it has none */
    public static function optional(mixed $record, bool $proposal): ?array
    {
        if (!is_array($record)) {
            return null;
        }

        return $proposal ? self::proposal($record) : self::rule($record);
    }
}
