<?php

declare(strict_types=1);

namespace App\Application\Shared\Bills;

/**
 * Bills, statements and recurring bills as the tools give them: the fields a tool names, amounts as
 * the service computed them, and where the owner sees each in the admin app.
 */
final readonly class BillRows
{
    /**
     * What identifies a bill and what it costs.
     *
     * @param array<mixed> $bill
     * @return array<string, mixed>
     */
    public static function bill(array $bill): array
    {
        $document = is_array($bill['document'] ?? null) ? $bill['document'] : [];

        return [
            ...self::fields($bill, [
                'id', 'provider', 'type', 'kind', 'label', 'periodFrom', 'periodTo', 'issuedOn', 'dueOn', 'total',
                'amountToPay', 'balance', 'currency',
            ]),
            'documentPath' => self::path('/ids/', $document['fileId'] ?? null),
            'adminPath' => self::path('/bills?tab=bills&bill=', $bill['id'] ?? null),
        ];
    }

    /**
     * A bill in a list of its own: with its state, its place and the statement it is in.
     *
     * @param array<mixed> $bill
     * @return array<string, mixed>
     */
    public static function listed(array $bill): array
    {
        return [
            ...self::bill($bill),
            ...self::fields($bill, ['state', 'propertyId', 'propertyName', 'personal']),
            'statement' => is_array($bill['statement'] ?? null)
                ? self::fields($bill['statement'], ['id', 'month', 'status'])
                : null,
        ];
    }

    /**
     * A bill waiting for its place or its fields: with why, and what was found on it.
     *
     * @param array<mixed> $bill
     * @return array<string, mixed>
     */
    public static function problem(array $bill): array
    {
        return [
            ...self::listed($bill),
            ...self::fields($bill, ['reason', 'placeAddress']),
            'numbers' => array_map(
                static fn(array $number): array => self::fields($number, ['kind', 'value']),
                BillAnswer::rows($bill['numbers'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * Everything about one bill.
     *
     * @param array<mixed> $bill
     * @return array<string, mixed>
     */
    public static function whole(array $bill): array
    {
        return [
            ...self::problem($bill),
            ...self::fields($bill, ['number', 'origin', 'parser', 'recurringBillId', 'recurringMonth']),
            'corrected' => is_array($bill['corrected'] ?? null) ? array_values($bill['corrected']) : [],
            'handledOutside' => is_array($bill['handledOutside'] ?? null)
                ? self::fields($bill['handledOutside'], ['note', 'at'])
                : null,
        ];
    }

    /**
     * @param array<mixed> $statement
     * @return array<string, mixed>
     */
    public static function statement(array $statement): array
    {
        return [
            ...self::fields($statement, [
                'id', 'propertyId', 'propertyName', 'month', 'status', 'total', 'currency', 'sentAt', 'paidAt',
            ]),
            'share' => is_array($statement['share'] ?? null)
                ? self::fields($statement['share'], ['url', 'expiresAt'])
                : null,
            'adminPath' => self::path('/bills?statement=', $statement['id'] ?? null),
        ];
    }

    /**
     * A statement with everything the message to the tenant is written from.
     *
     * @param array<mixed> $statement
     * @return array<string, mixed>
     */
    public static function wholeStatement(array $statement): array
    {
        return [
            ...self::statement($statement),
            'bills' => array_map(
                static fn(array $line): array => [
                    ...self::bill(is_array($line['bill'] ?? null) ? $line['bill'] : []),
                    ...self::fields($line, ['charge', 'amount']),
                ],
                BillAnswer::rows($statement['bills'] ?? null) ?? [],
            ),
            'lines' => array_map(
                static fn(array $line): array => self::fields($line, ['label', 'amount']),
                BillAnswer::rows($statement['lines'] ?? null) ?? [],
            ),
            'subtotals' => array_map(
                static fn(array $subtotal): array => self::fields($subtotal, ['type', 'amount']),
                BillAnswer::rows($statement['subtotals'] ?? null) ?? [],
            ),
            ...self::fields($statement, ['message', 'createdAt', 'voidedAt']),
        ];
    }

    /**
     * A recurring bill with its amounts over time.
     *
     * @param array<mixed> $recurring
     * @return array<string, mixed>
     */
    public static function recurring(array $recurring): array
    {
        return [
            ...self::fields($recurring, [
                'id', 'propertyId', 'personal', 'label', 'type', 'frequency', 'currency', 'firstMonth', 'lastMonth',
            ]),
            'amounts' => array_map(
                static fn(array $amount): array => self::fields($amount, ['fromMonth', 'amount']),
                BillAnswer::rows($recurring['amounts'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * The named fields of a record, null where it has none.
     *
     * @param array<mixed> $record
     * @param list<string> $names
     * @return array<string, bool|float|int|string|null>
     */
    public static function fields(array $record, array $names): array
    {
        $fields = [];
        foreach ($names as $name) {
            $value = $record[$name] ?? null;
            $fields[$name] = is_scalar($value) ? $value : null;
        }

        return $fields;
    }

    private static function path(string $start, mixed $id): ?string
    {
        return is_string($id) ? $start . rawurlencode($id) : null;
    }
}
