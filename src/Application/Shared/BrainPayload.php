<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Problem;
use App\Domain\Reply;

/**
 * What a brain operation answers, checked: the payload of its field with no `userErrors`, or the
 * problem to give. A user error is the brain's refusal: its code and message (written to be read)
 * come back as the tool's problem. A write that cannot be confirmed is `uncertain`, never retried.
 */
final readonly class BrainPayload
{
    private const int MESSAGE_LENGTH = 300;

    /** @return array<string, mixed>|Problem */
    public static function read(Reply|Problem $result, string $field, bool $write): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $payload = $result->data[$field] ?? null;
        if (!is_array($payload) || !is_array($payload['userErrors'] ?? null)) {
            return self::unconfirmed($write);
        }
        if ($payload['userErrors'] === []) {
            /** @var array<string, mixed> $payload */
            return $payload;
        }
        // an error next to an action recorded contradicts itself: do not guess
        return ($payload['actionId'] ?? null) === null
            ? self::refusal($payload['userErrors'][0])
            : self::unconfirmed(true);
    }

    /**
     * The answer of a read that has no `userErrors`: the object of its field.
     *
     * @return array<string, mixed>|Problem
     */
    public static function query(Reply|Problem $result, string $field): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $payload = $result->data[$field] ?? null;
        if (!is_array($payload)) {
            return self::unconfirmed(false);
        }
        /** @var array<string, mixed> $payload */
        return $payload;
    }

    public static function unconfirmed(bool $write): Problem
    {
        return $write
            ? new Problem('uncertain', 'The change may already be saved. Check the target in Brain before retrying.')
            : new Problem('unavailable', 'Brain did not give a usable answer. Try again shortly.');
    }

    public static function refusal(mixed $error): Problem
    {
        if (!is_array($error) || !is_string($error['code'] ?? null)) {
            return self::unconfirmed(true);
        }
        $code = $error['code'];
        $message = is_string($error['message'] ?? null)
            ? mb_substr($error['message'], 0, self::MESSAGE_LENGTH, 'UTF-8')
            : 'No reason given.';
        $kind = match ($code) {
            'NOT_FOUND', 'MEMORY_DELETED', 'ALREADY_DELETED' => 'not_found',
            'CHANGED_MEANWHILE', 'UNDO_BLOCKED', 'ALREADY_UNDONE', 'ALREADY_LINKED', 'ALIAS_TAKEN',
            'REFERENCE_TAKEN', 'ALREADY_TAKEN_BACK', 'SKILL_NAME_TAKEN', 'HAS_ANOTHER_ROLE',
            'SEVERAL_NOTES' => 'conflict',
            default => 'invalid_input',
        };

        return new Problem($kind, "Brain refused it ($code): $message");
    }
}
