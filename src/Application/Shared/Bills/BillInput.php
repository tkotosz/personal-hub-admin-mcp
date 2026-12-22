<?php

declare(strict_types=1);

namespace App\Application\Shared\Bills;

use App\Application\Shared\LocalDate;
use App\Domain\Problem;

use function Safe\preg_match;

/** What the bills tools are given, checked before anything is sent to the bills service. */
final readonly class BillInput
{
    public const array TYPES = [
        'ELECTRICITY', 'GAS', 'WATER', 'HEATING', 'COMMON_COST', 'RENT', 'MORTGAGE', 'PHONE', 'INTERNET',
        'INSURANCE', 'SUBSCRIPTION', 'OTHER',
    ];
    public const array KINDS = ['REGULAR', 'PARTIAL', 'SETTLEMENT'];
    public const array STATES = ['UNASSIGNED', 'UNREADABLE', 'PARSED'];
    public const array STATUSES = ['DRAFT', 'SENT', 'PAID', 'VOID'];
    public const array CHARGES = ['AMOUNT_TO_PAY', 'TOTAL'];
    public const array GROUPINGS = ['MONTH', 'TYPE', 'PROPERTY', 'PROVIDER'];

    public const string MONTH_PATTERN = '^[0-9]{4}-(0[1-9]|1[0-2])$';
    public const string CURRENCY_PATTERN = '^[A-Z]{3}$';

    /** The largest whole number the hub's API carries. */
    public const int MAX_AMOUNT = 2_147_483_647;
    public const int MAX_TEXT = 200;
    public const int MAX_MESSAGE = 5000;
    public const int MAX_ITEMS = 100;
    public const int MAX_PAGE = 50;

    /**
     * The fields given (null counts as left out), each through its check: the first one that is not
     * valid, or a required one left out, is the problem.
     *
     * @param array<string, mixed> $data
     * @param array<string, callable(mixed, string): mixed> $checks by field: the value to send, or a Problem
     * @param list<string> $required
     * @return array<string, mixed>|Problem
     */
    public static function given(array $data, array $checks, array $required = []): array|Problem
    {
        $given = [];
        foreach ($checks as $name => $check) {
            $value = $data[$name] ?? null;
            if ($value === null) {
                if (in_array($name, $required, true)) {
                    return new Problem('invalid_input', "$name is required.");
                }
                continue;
            }
            $checked = $check($value, $name);
            if ($checked instanceof Problem) {
                return $checked;
            }
            $given[$name] = $checked;
        }

        return $given;
    }

    /** An ID, a provider, a number, a label: 1 to 200 characters. */
    public static function text(mixed $value, string $name): string|Problem
    {
        return is_string($value) && trim($value) !== '' && mb_strlen($value, 'UTF-8') <= self::MAX_TEXT
            ? $value
            : new Problem('invalid_input', "$name must be 1 to " . self::MAX_TEXT . ' characters, not only spaces.');
    }

    public static function day(mixed $value, string $name): string|Problem
    {
        return LocalDate::valid($value)
            ? $value
            : new Problem('invalid_input', "$name must be a valid day, YYYY-MM-DD.");
    }

    public static function month(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::MONTH_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a valid month, YYYY-MM.");
    }

    /** An amount in whole units of its currency; below zero for a credit. */
    public static function amount(mixed $value, string $name): int|Problem
    {
        return is_int($value) && abs($value) <= self::MAX_AMOUNT
            ? $value
            : new Problem('invalid_input', "$name must be a whole number, in whole units of the currency.");
    }

    public static function currency(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::CURRENCY_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a currency code, such as HUF.");
    }

    public static function flag(mixed $value, string $name): bool|Problem
    {
        return is_bool($value) ? $value : new Problem('invalid_input', "$name must be true or false.");
    }

    public static function type(mixed $value, string $name): string|Problem
    {
        return self::oneOf($value, $name, self::TYPES);
    }

    public static function kind(mixed $value, string $name): string|Problem
    {
        return self::oneOf($value, $name, self::KINDS);
    }

    public static function state(mixed $value, string $name): string|Problem
    {
        return self::oneOf($value, $name, self::STATES);
    }

    public static function status(mixed $value, string $name): string|Problem
    {
        return self::oneOf($value, $name, self::STATUSES);
    }

    public static function grouping(mixed $value, string $name): string|Problem
    {
        return self::oneOf($value, $name, self::GROUPINGS);
    }

    public static function pageSize(mixed $value, string $name): int|Problem
    {
        return is_int($value) && $value >= 1 && $value <= self::MAX_PAGE
            ? $value
            : new Problem('invalid_input', "$name must be between 1 and " . self::MAX_PAGE . '.');
    }

    /** The message to a tenant; an empty one is allowed (it removes a draft's). */
    public static function message(mixed $value, string $name): string|Problem
    {
        return is_string($value) && mb_strlen($value, 'UTF-8') <= self::MAX_MESSAGE
            ? $value
            : new Problem('invalid_input', "$name must be a text of at most " . self::MAX_MESSAGE . ' characters.');
    }

    /**
     * The bills of a statement, each with what it charges.
     *
     * @return list<array{billId: string, charge: string}>|Problem
     */
    public static function statementBills(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of 1 to " . self::MAX_ITEMS . ' bills.');
        }
        $bills = [];
        foreach ($value as $bill) {
            $bill = is_array($bill) ? $bill : [];
            $id = self::text($bill['billId'] ?? null, "The billId of each of $name");
            $charge = self::oneOf($bill['charge'] ?? 'AMOUNT_TO_PAY', "The charge of each of $name", self::CHARGES);
            if ($id instanceof Problem) {
                return $id;
            }
            if ($charge instanceof Problem) {
                return $charge;
            }
            $bills[] = ['billId' => $id, 'charge' => $charge];
        }

        return $bills;
    }

    /**
     * The one-off lines of a statement; an empty list is allowed (it removes a draft's).
     *
     * @return list<array{label: string, amount: int}>|Problem
     */
    public static function lines(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of at most " . self::MAX_ITEMS . ' lines.');
        }
        $lines = [];
        foreach ($value as $line) {
            $line = is_array($line) ? $line : [];
            $label = self::text($line['label'] ?? null, "The label of each of $name");
            $amount = self::amount($line['amount'] ?? null, "The amount of each of $name");
            if ($label instanceof Problem) {
                return $label;
            }
            if ($amount instanceof Problem) {
                return $amount;
            }
            $lines[] = ['label' => $label, 'amount' => $amount];
        }

        return $lines;
    }

    /** @param list<string> $allowed */
    private static function oneOf(mixed $value, string $name, array $allowed): string|Problem
    {
        return is_string($value) && in_array($value, $allowed, true)
            ? $value
            : new Problem('invalid_input', "$name must be one of " . implode(', ', $allowed) . '.');
    }
}
