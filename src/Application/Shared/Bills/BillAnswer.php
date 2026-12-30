<?php

declare(strict_types=1);

namespace App\Application\Shared\Bills;

use App\Domain\Problem;
use App\Domain\Reply;

/**
 * What the bills service answers, checked: the record asked for, or the problem to give. A refusal
 * keeps the service's own message (written to be read) and says what to do next. A change that
 * cannot be confirmed is `uncertain`, never tried again.
 */
final readonly class BillAnswer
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
            $record === null => new Problem('not_found', "No such $field. " . self::nextStep('NOT_FOUND')),
            is_array($record) => $record,
            default => self::unavailable(),
        };
    }

    /**
     * A page of a list.
     *
     * @return array{nodes: list<array<mixed>>, totalCount: int, more: bool, nextCursor: string|null}|Problem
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
        $more = ($info['hasNextPage'] ?? null) === true;
        $cursor = $info['endCursor'] ?? null;

        return [
            'nodes' => $nodes,
            'totalCount' => $page['totalCount'],
            'more' => $more,
            'nextCursor' => $more && is_string($cursor) ? $cursor : null,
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
            'The change may already be saved. Read the bill or the statement again (get_bill, get_statement) before '
                . 'retrying.',
        );
    }

    public static function unavailable(): Problem
    {
        return new Problem('unavailable', 'The bills service gave no usable answer. Try again shortly.');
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
            'NOT_DRAFT', 'NOT_SENT', 'VOID', 'MONTH_TAKEN', 'BILL_IN_STATEMENT', 'BILL_IN_SENT_STATEMENT',
            'TOTAL_CHANGED', 'DOCUMENT_TAKEN', 'NOTHING_TO_SHARE' => 'conflict',
            default => 'invalid_input',
        };

        return new Problem($kind, "Nothing was changed ($code): $message. " . self::nextStep($code));
    }

    private static function nextStep(string $code): string
    {
        return match ($code) {
            'NOT_FOUND' => 'Find its current ID with get_billing_month, list_bills or list_statements.',
            'TOTAL_CHANGED' => 'Read it with get_statement and show the owner the new total before trying again.',
            'MONTH_TAKEN' => 'Read that statement with get_statement: a draft can be revised.',
            'NOT_DRAFT', 'NOT_SENT', 'VOID' => 'Read it with get_statement and tell the owner its status.',
            'BILL_IN_STATEMENT', 'BILL_IN_SENT_STATEMENT' => 'Read the bill with get_bill to see its statement.',
            'BILL_NOT_PARSED', 'NO_AMOUNT' => 'Fill in the bill with correct_bill first.',
            'DOCUMENT_IN_IMPORT' => 'Move it to bills/photos/ with move_file first.',
            'NOTHING_TO_SHARE' => 'There is no document to send, so no link is needed.',
            default => 'Correct the request and try again.',
        };
    }
}
