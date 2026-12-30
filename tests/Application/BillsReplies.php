<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Reply;

/** What the bills service answers in the scenarios: made-up bills and statements, and its changes. */
final class BillsReplies
{
    /** What a scenario calls a change: the operation, the field it answers in and the record it gives. */
    public const array CHANGES = [
        'add the bill' => ['AddBill', 'addManualBill', 'bill'],
        'assign the bill' => ['AssignBill', 'assignBill', 'bill'],
        'correct the bill' => ['CorrectBill', 'correctBill', 'bill'],
        'save the draft' => ['DraftStatement', 'createStatement', 'statement'],
        'change the draft' => ['ReviseStatement', 'updateStatement', 'statement'],
        'remove the draft' => ['DiscardDraftStatement', 'deleteStatement', 'statement'],
        'mark the statement sent' => ['MarkStatementSent', 'markStatementSent', 'statement'],
        'make the link' => ['ShareStatement', 'shareStatement', 'statement'],
        'mark the statement paid' => ['MarkStatementPaid', 'markStatementPaid', 'statement'],
        'void the statement' => ['VoidStatement', 'voidStatement', 'statement'],
        'change the amount' => ['ChangeRecurringAmount', 'changeRecurringAmount', 'recurringBill'],
    ];

    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $more
     * @return array<string, mixed> a bill as the service gives it
     */
    public static function bill(string $id, array $more = []): array
    {
        return $more + [
            'id' => $id, 'provider' => 'Sample Water', 'type' => 'WATER', 'kind' => 'REGULAR', 'label' => null,
            'periodFrom' => '2026-10-01', 'periodTo' => '2026-10-31', 'issuedOn' => '2026-11-05',
            'dueOn' => '2026-11-20', 'total' => 3175, 'amountToPay' => 3000, 'balance' => -175, 'currency' => 'HUF',
            'document' => ['fileId' => "file $id"], 'state' => 'PARSED', 'propertyId' => 'flat-a',
            'propertyName' => 'Flat A', 'personal' => false, 'statement' => null, 'reason' => null,
            'placeAddress' => '6720 Sampletown, Example utca 12. 2/5',
            'numbers' => [['kind' => 'PLACE_OF_USE', 'value' => '100200']], 'number' => 'W-1', 'origin' => 'IMPORTED',
            'parser' => 'sample-water@1', 'corrected' => [], 'recurringBillId' => null, 'recurringMonth' => null,
            'handledOutside' => null,
        ];
    }

    /** @return array<string, mixed> the same bill as every tool gives it */
    public static function billRow(string $id): array
    {
        return [
            'id' => $id, 'provider' => 'Sample Water', 'type' => 'WATER', 'kind' => 'REGULAR', 'label' => null,
            'periodFrom' => '2026-10-01', 'periodTo' => '2026-10-31', 'issuedOn' => '2026-11-05',
            'dueOn' => '2026-11-20', 'total' => 3175, 'amountToPay' => 3000, 'balance' => -175, 'currency' => 'HUF',
            'documentPath' => "/ids/file%20$id", 'adminPath' => "/bills?tab=bills&bill=$id",
        ];
    }

    /**
     * @param array<string, mixed> $more
     * @return array<string, mixed> a statement as the service gives it
     */
    public static function statement(string $id, string $status, array $more = []): array
    {
        return $more + [
            'id' => $id, 'propertyId' => 'flat-a', 'propertyName' => 'Flat A', 'month' => '2026-12',
            'status' => $status, 'total' => 104175, 'currency' => 'HUF', 'sentAt' => null, 'paidAt' => null,
            'share' => null,
            'bills' => [
                ['charge' => 'TOTAL', 'amount' => 3175, 'bill' => self::bill('water-oct')],
            ],
            'lines' => [['label' => 'Tap repair', 'amount' => 11000]],
            'subtotals' => [['type' => 'WATER', 'amount' => 3175]],
            'message' => 'Hello', 'createdAt' => '2026-12-10T08:00:00.000Z', 'voidedAt' => null,
        ];
    }

    /**
     * @param array<string, mixed> $more
     * @return array<string, mixed> the same statement as the tools give it, without its contents
     */
    public static function statementRow(string $id, string $status, array $more = []): array
    {
        return [
            ...[
                'id' => $id, 'propertyId' => 'flat-a', 'propertyName' => 'Flat A', 'month' => '2026-12',
                'status' => $status, 'total' => 104175, 'currency' => 'HUF', 'sentAt' => null, 'paidAt' => null,
                'share' => null, 'adminPath' => "/bills?statement=$id",
            ],
            ...$more,
        ];
    }

    /** @return array<string, mixed> the same statement with its contents */
    public static function wholeStatementRow(string $id, string $status): array
    {
        return self::statementRow($id, $status) + [
            'bills' => [self::billRow('water-oct') + ['charge' => 'TOTAL', 'amount' => 3175]],
            'lines' => [['label' => 'Tap repair', 'amount' => 11000]],
            'subtotals' => [['type' => 'WATER', 'amount' => 3175]],
            'message' => 'Hello', 'createdAt' => '2026-12-10T08:00:00.000Z', 'voidedAt' => null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @return array<string, mixed> a page of a list
     */
    public static function page(array $nodes, bool $more = false): array
    {
        return [
            'nodes' => $nodes,
            'pageInfo' => ['hasNextPage' => $more, 'endCursor' => 'next-page'],
            'totalCount' => 30,
        ];
    }

    /** @param array<string, mixed> $record */
    public static function done(string $change, array $record): Reply
    {
        [, $field, $name] = self::CHANGES[$change];

        return new Reply([$field => [$name => $record, 'userErrors' => []]]);
    }

    public static function refused(string $change, string $code): Reply
    {
        [, $field, $name] = self::CHANGES[$change];

        return new Reply([$field => [
            $name => null,
            'userErrors' => [['path' => null, 'code' => $code, 'message' => 'The service said why.']],
        ]]);
    }
}
