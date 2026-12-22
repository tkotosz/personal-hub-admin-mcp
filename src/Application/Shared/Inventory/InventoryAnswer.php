<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

use App\Domain\Problem;
use App\Domain\Reply;

/**
 * What the inventory service answers, checked: the record asked for, or the problem to give. A
 * refusal keeps the service's own message (written to be read) and says what to do next. A change
 * that cannot be confirmed is `uncertain`, never tried again.
 */
final readonly class InventoryAnswer
{
    private const int MESSAGE_LENGTH = 300;

    /**
     * The record a change answers with.
     *
     * @return array<mixed>|Problem
     */
    public static function changed(Reply|Problem $result, string $field, string $record): array|Problem
    {
        if ($result instanceof Problem) {
            return $result->kind === 'uncertain' ? self::uncertain() : $result;
        }
        $payload = $result->data[$field] ?? null;
        if (!is_array($payload) || !is_array($payload['userErrors'] ?? null)) {
            return self::uncertain();
        }
        if ($payload['userErrors'] !== []) {
            return self::refusal($payload['userErrors'][0] ?? null);
        }

        return is_array($payload[$record] ?? null) ? $payload[$record] : self::uncertain();
    }

    /**
     * A note or a link that was added, and the item it is on.
     *
     * @return array{entry: array<mixed>, item: array<mixed>}|Problem
     */
    public static function entry(Reply|Problem $result, string $field): array|Problem
    {
        $entry = self::changed($result, $field, 'entry');
        if ($entry instanceof Problem) {
            return $entry;
        }
        $item = self::changed($result, $field, 'item');

        return $item instanceof Problem ? $item : ['entry' => $entry, 'item' => $item];
    }

    /**
     * One record read by its ID: null is one that does not exist.
     *
     * @return array<mixed>|Problem
     */
    public static function one(Reply|Problem $result, string $field): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        if (!array_key_exists($field, $result->data)) {
            return self::unavailable();
        }
        $record = $result->data[$field];

        return match (true) {
            $record === null => new Problem('not_found', "No such $field. Find its current ID with find_items."),
            is_array($record) => $record,
            default => self::unavailable(),
        };
    }

    /**
     * A list given as a whole.
     *
     * @return list<array<mixed>>|Problem
     */
    public static function listed(Reply|Problem $result, string $field): array|Problem
    {
        return $result instanceof Problem
            ? $result
            : self::rows($result->data[$field] ?? null) ?? self::unavailable();
    }

    /**
     * A page of a list.
     *
     * @return array{nodes: list<array<mixed>>, totalCount: int, nextCursor: string|null}|Problem
     */
    public static function page(Reply|Problem $result, string $field): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $page = $result->data[$field] ?? null;
        $info = is_array($page) ? $page['pageInfo'] ?? null : null;
        if (!is_array($page) || !is_array($info) || !is_int($page['totalCount'] ?? null)) {
            return self::unavailable();
        }
        $nodes = self::rows($page['nodes'] ?? null);
        if ($nodes === null) {
            return self::unavailable();
        }
        $cursor = ($info['hasNextPage'] ?? null) === true ? $info['endCursor'] ?? null : null;

        return [
            'nodes' => $nodes,
            'totalCount' => $page['totalCount'],
            'nextCursor' => is_string($cursor) ? $cursor : null,
        ];
    }

    /** @return list<array<mixed>>|null the records of a list, null when it is not one */
    public static function rows(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }
        $rows = [];
        foreach ($value as $row) {
            if (!is_array($row)) {
                return null;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public static function uncertain(): Problem
    {
        return new Problem(
            'uncertain',
            'The change may already be saved. Look for it with find_items, or read the item with get_item, before '
                . 'trying again.',
        );
    }

    public static function unavailable(): Problem
    {
        return new Problem('unavailable', 'The inventory service gave no usable answer. Try again shortly.');
    }

    private static function refusal(mixed $error): Problem
    {
        if (!is_array($error) || !is_string($error['code'] ?? null)) {
            return self::uncertain();
        }
        $code = $error['code'];
        $message = is_string($error['message'] ?? null)
            ? rtrim(mb_substr($error['message'], 0, self::MESSAGE_LENGTH, 'UTF-8'), '.')
            : 'No reason given';
        $kind = match ($code) {
            'NOT_FOUND' => 'not_found',
            'ALREADY_GONE' => 'conflict',
            default => 'invalid_input',
        };

        return new Problem($kind, "Nothing was changed ($code): $message. " . self::nextStep($code));
    }

    private static function nextStep(string $code): string
    {
        return match ($code) {
            'NOT_FOUND' => 'Find its current ID with find_items or get_item.',
            'ALREADY_GONE' => 'Read it with get_item; the owner can mark it in use again in Admin.',
            default => 'Correct the request and try again.',
        };
    }
}
