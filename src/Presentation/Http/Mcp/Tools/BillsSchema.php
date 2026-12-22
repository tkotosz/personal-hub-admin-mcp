<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Bills\BillInput;

/** The schemas the bills tools share. */
final class BillsSchema
{
    /** @return array<string, mixed> an ID, a cursor, a name */
    public static function text(string $description = ''): array
    {
        return self::described(
            ['type' => 'string', 'minLength' => 1, 'maxLength' => BillInput::MAX_TEXT],
            $description,
        );
    }

    /** @return array<string, mixed> */
    public static function month(string $description = ''): array
    {
        return self::described(['type' => 'string', 'pattern' => BillInput::MONTH_PATTERN], $description);
    }

    /** @return array<string, mixed> */
    public static function day(string $description = ''): array
    {
        return self::described(['type' => 'string', 'format' => 'date'], $description);
    }

    /** @return array<string, mixed> an amount in whole units of its currency */
    public static function amount(string $description = ''): array
    {
        return self::described(
            ['type' => 'integer', 'minimum' => -BillInput::MAX_AMOUNT, 'maximum' => BillInput::MAX_AMOUNT],
            $description,
        );
    }

    /**
     * @param list<string> $values
     * @return array<string, mixed>
     */
    public static function oneOf(array $values): array
    {
        return ['type' => 'string', 'enum' => $values];
    }

    /** @return array<string, mixed> the bills a statement passes on */
    public static function statementBills(): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'billId' => self::text(),
                    'charge' => self::oneOf(BillInput::CHARGES) + ['default' => 'AMOUNT_TO_PAY'],
                ],
                'required' => ['billId'],
                'additionalProperties' => false,
            ],
            'minItems' => 1,
            'maxItems' => BillInput::MAX_ITEMS,
        ];
    }

    /** @return array<string, mixed> the one-off lines of a statement */
    public static function lines(): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => ['label' => self::text(), 'amount' => self::amount()],
                'required' => ['label', 'amount'],
                'additionalProperties' => false,
            ],
            'maxItems' => BillInput::MAX_ITEMS,
            'description' => 'One-off lines the owner asks for, such as a shared repair.',
        ];
    }

    /** @return array<string, mixed> a bill as every tool gives it */
    public static function bill(): array
    {
        return self::record(self::billFields());
    }

    /** @return array<string, mixed> a bill with its state, its place and its statement */
    public static function listedBill(): array
    {
        return self::record(self::listedFields());
    }

    /** @return array<string, mixed> a bill that needs its place or its fields */
    public static function problemBill(): array
    {
        return self::record(self::problemFields());
    }

    /** @return array<string, mixed> everything about one bill */
    public static function wholeBill(): array
    {
        $text = ['type' => ['string', 'null']];

        return self::record(self::problemFields() + [
            'number' => $text,
            'origin' => $text,
            'parser' => $text,
            'recurringBillId' => $text,
            'recurringMonth' => $text,
            'corrected' => ['type' => 'array', 'items' => ['type' => 'string']],
            'handledOutside' => self::orNull(self::record(['note' => $text, 'at' => $text])),
        ]);
    }

    /** @return array<string, mixed> a property in the month's run */
    public static function propertyMonth(): array
    {
        $text = ['type' => ['string', 'null']];
        $statement = self::orNull(self::record([
            'id' => $text,
            'month' => $text,
            'status' => $text,
            'total' => ['type' => ['integer', 'null']],
            'currency' => $text,
        ]));

        return self::record([
            'id' => $text,
            'name' => $text,
            'hasTenant' => ['type' => 'boolean'],
            'recurringBills' => ['type' => 'array', 'items' => self::record([
                'id' => $text,
                'label' => $text,
                'type' => $text,
                'frequency' => $text,
                'amount' => ['type' => ['integer', 'null']],
                'currency' => $text,
            ])],
            'waitingBills' => ['type' => 'array', 'items' => self::bill()],
            'statement' => $statement,
            'previousStatement' => $statement,
        ]);
    }

    /** @return array<string, mixed> */
    public static function statement(): array
    {
        return self::record(self::statementFields());
    }

    /** @return array<string, mixed> a statement with its bills, lines, subtotals and message */
    public static function wholeStatement(): array
    {
        $text = ['type' => ['string', 'null']];
        $amount = ['type' => ['integer', 'null']];

        return self::record(self::statementFields() + [
            'bills' => [
                'type' => 'array',
                'items' => self::record(self::billFields() + ['charge' => $text, 'amount' => $amount]),
            ],
            'lines' => ['type' => 'array', 'items' => self::record(['label' => $text, 'amount' => $amount])],
            'subtotals' => ['type' => 'array', 'items' => self::record(['type' => $text, 'amount' => $amount])],
            'message' => $text,
            'createdAt' => $text,
            'voidedAt' => $text,
        ]);
    }

    /** @return array<string, mixed> a recurring bill with its amounts over time */
    public static function recurringBill(): array
    {
        $text = ['type' => ['string', 'null']];

        return self::record([
            'id' => $text,
            'propertyId' => $text,
            'personal' => ['type' => ['boolean', 'null']],
            'label' => $text,
            'type' => $text,
            'frequency' => $text,
            'currency' => $text,
            'firstMonth' => $text,
            'lastMonth' => $text,
            'amounts' => [
                'type' => 'array',
                'items' => self::record(['fromMonth' => $text, 'amount' => ['type' => ['integer', 'null']]]),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public static function currencyTotal(): array
    {
        return self::record([
            'currency' => ['type' => ['string', 'null']],
            'amount' => ['type' => ['integer', 'null']],
        ]);
    }

    /** @return array<string, mixed> */
    public static function costGroup(): array
    {
        return self::record([
            'key' => ['type' => ['string', 'null']],
            'label' => ['type' => ['string', 'null']],
            'totals' => ['type' => 'array', 'items' => self::currencyTotal()],
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private static function billFields(): array
    {
        $text = ['type' => ['string', 'null']];
        $amount = ['type' => ['integer', 'null']];

        return [
            'id' => $text,
            'provider' => $text,
            'type' => $text,
            'kind' => $text,
            'label' => $text,
            'periodFrom' => $text,
            'periodTo' => $text,
            'issuedOn' => $text,
            'dueOn' => $text,
            'total' => $amount,
            'amountToPay' => $amount,
            'balance' => $amount,
            'currency' => $text,
            'documentPath' => $text,
            'adminPath' => $text,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function listedFields(): array
    {
        $text = ['type' => ['string', 'null']];

        return self::billFields() + [
            'state' => $text,
            'propertyId' => $text,
            'propertyName' => $text,
            'personal' => ['type' => ['boolean', 'null']],
            'statement' => self::orNull(self::record(['id' => $text, 'month' => $text, 'status' => $text])),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function problemFields(): array
    {
        $text = ['type' => ['string', 'null']];

        return self::listedFields() + [
            'reason' => $text,
            'placeAddress' => $text,
            'numbers' => ['type' => 'array', 'items' => self::record(['kind' => $text, 'value' => $text])],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function statementFields(): array
    {
        $text = ['type' => ['string', 'null']];

        return [
            'id' => $text,
            'propertyId' => $text,
            'propertyName' => $text,
            'month' => $text,
            'status' => $text,
            'total' => ['type' => ['integer', 'null']],
            'currency' => $text,
            'sentAt' => $text,
            'paidAt' => $text,
            'share' => self::orNull(self::record(['url' => $text, 'expiresAt' => $text])),
            'adminPath' => $text,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, mixed> an object that always has these fields
     */
    private static function record(array $fields): array
    {
        return ['type' => 'object', 'properties' => $fields, 'required' => array_keys($fields)];
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private static function orNull(array $schema): array
    {
        return ['anyOf' => [$schema, ['type' => 'null']]];
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private static function described(array $schema, string $description): array
    {
        return $description === '' ? $schema : $schema + ['description' => $description];
    }
}
