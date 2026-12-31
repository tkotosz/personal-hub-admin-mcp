<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

use App\Application\Shared\LocalDate;
use App\Domain\Problem;
use App\Domain\WebPage;

use function Safe\preg_match;

/** What the inventory tools are given, checked before anything is sent to the inventory service. */
final readonly class InventoryInput
{
    public const array ACQUIRED = ['BOUGHT', 'GIFT', 'OTHER'];
    public const array GONE = ['RETURNED', 'SOLD', 'GIVEN_AWAY', 'THROWN_OUT', 'LOST', 'BROKEN'];
    public const array STATUS_FILTERS = ['IN_USE', 'GONE', 'ANY'];
    /** Who says what a thing weighs: the owner's scale, or its maker. */
    public const array WEIGHED = ['SCALE', 'MAKER'];

    /** An amount as the service keeps it: a decimal, never below zero. */
    public const string AMOUNT_PATTERN = '^[0-9]{1,13}([.][0-9]{1,2})?$';
    public const string CURRENCY_PATTERN = '^[A-Z]{3}$';
    /** A day, or only a month or a year. */
    public const string PARTIAL_DATE_PATTERN = '^[0-9]{4}(-(0[1-9]|1[0-2])(-[0-9]{2})?)?$';

    public const int MAX_TEXT = 200;
    public const int MAX_SHORT_TEXT = 100;
    public const int MAX_CATEGORY = 60;
    public const int MAX_WARRANTY_NOTE = 300;
    public const int MAX_LINK_TITLE = 300;
    public const int MAX_ADDRESS = 2000;
    public const int MAX_NOTE = 10_000;
    public const int MAX_ABOUT = 500;
    public const int MAX_GRAMS = 1_000_000;
    public const int MAX_QUANTITY = 100_000;
    public const int MAX_WARRANTY_MONTHS = 1200;
    public const int MAX_ITEMS = 100;
    public const int MAX_PAGE = 50;

    /**
     * The fields given (null counts as left out), each through its check: the first one that is not
     * valid, or a required one left out, is the problem.
     *
     * @param array<mixed> $data
     * @param array<string, callable(mixed, string): mixed> $checks by field: the value to send, or a Problem
     * @param list<string> $required
     * @return array<string, mixed>|Problem
     */
    public static function given(array $data, array $checks, array $required = []): array|Problem
    {
        foreach ($required as $name) {
            if (($data[$name] ?? null) === null) {
                return new Problem('invalid_input', "$name is required.");
            }
        }

        return self::changes(array_filter($data, static fn(mixed $value): bool => $value !== null), $checks);
    }

    /**
     * The fields of a change: one left out is not in it, one given as null stays null (it is cleared).
     *
     * @param array<mixed> $data
     * @param array<string, callable(mixed, string): mixed> $checks by field: the value to send, or a Problem
     * @return array<string, mixed>|Problem
     */
    public static function changes(array $data, array $checks): array|Problem
    {
        $changes = [];
        foreach ($checks as $name => $check) {
            if (!array_key_exists($name, $data)) {
                continue;
            }
            $checked = $data[$name] === null ? null : $check($data[$name], $name);
            if ($checked instanceof Problem) {
                return $checked;
            }
            $changes[$name] = $checked;
        }

        return $changes;
    }

    /** @return array<string, callable(mixed, string): mixed> what an item is described by */
    public static function itemFields(): array
    {
        return [
            'name' => self::text(self::MAX_TEXT),
            'brand' => self::text(self::MAX_SHORT_TEXT),
            'model' => self::text(self::MAX_SHORT_TEXT),
            'details' => self::text(self::MAX_TEXT),
            'serialNumber' => self::text(self::MAX_SHORT_TEXT),
            'quantity' => self::between(1, self::MAX_QUANTITY),
            'category' => self::text(self::MAX_CATEGORY),
            'location' => self::text(self::MAX_SHORT_TEXT),
            'acquired' => self::oneOf(self::ACQUIRED),
            'acquiredOn' => self::partialDate(...),
            'price' => self::money(...),
            'warrantyUntil' => self::day(...),
            'warrantyMonths' => self::between(1, self::MAX_WARRANTY_MONTHS),
            'warrantyNote' => self::text(self::MAX_WARRANTY_NOTE),
            'returnBy' => self::day(...),
            'weight' => self::weight(...),
            'about' => self::text(self::MAX_ABOUT),
        ];
    }

    /** @return array<string, callable(mixed, string): mixed> what an item outside of a new purchase has as well */
    public static function singleItemFields(): array
    {
        return [
            ...self::itemFields(),
            'officialLink' => self::webAddress(...),
            'purchaseId' => self::text(self::MAX_TEXT),
        ];
    }

    /** @return callable(mixed, string): (string|Problem) */
    public static function text(int $longest): callable
    {
        return static fn(mixed $value, string $name): string|Problem =>
            is_string($value) && trim($value) !== '' && mb_strlen($value, 'UTF-8') <= $longest
                ? $value
                : new Problem('invalid_input', "$name must be 1 to $longest characters, not only spaces.");
    }

    /**
     * @param list<string> $allowed
     * @return callable(mixed, string): (string|Problem)
     */
    public static function oneOf(array $allowed): callable
    {
        return static fn(mixed $value, string $name): string|Problem =>
            is_string($value) && in_array($value, $allowed, true)
                ? $value
                : new Problem('invalid_input', "$name must be one of " . implode(', ', $allowed) . '.');
    }

    /** @return callable(mixed, string): (int|Problem) */
    public static function between(int $least, int $most): callable
    {
        return static fn(mixed $value, string $name): int|Problem =>
            is_int($value) && $value >= $least && $value <= $most
                ? $value
                : new Problem('invalid_input', "$name must be a whole number between $least and $most.");
    }

    public static function day(mixed $value, string $name): string|Problem
    {
        return LocalDate::valid($value)
            ? $value
            : new Problem('invalid_input', "$name must be a valid day, YYYY-MM-DD.");
    }

    public static function partialDate(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::PARTIAL_DATE_PATTERN . '~D', $value) === 1
            && (strlen($value) < 10 || LocalDate::valid($value))
            ? $value
            : new Problem('invalid_input', "$name must be a valid YYYY-MM-DD, or only YYYY-MM or YYYY.");
    }

    public static function webAddress(mixed $value, string $name): string|Problem
    {
        return is_string($value) && mb_strlen($value, 'UTF-8') <= self::MAX_ADDRESS && WebPage::at($value) !== null
            ? $value
            : new Problem('invalid_input', "$name must be an http or https address.");
    }

    /**
     * An amount with its currency: without one it is in the owner's.
     *
     * @return array<string, mixed>|Problem
     */
    public static function money(mixed $value, string $name): array|Problem
    {
        $money = is_array($value) ? $value : [];
        $amount = $money['amount'] ?? null;
        if (!is_string($amount) || preg_match('~' . self::AMOUNT_PATTERN . '~D', $amount) !== 1) {
            return new Problem('invalid_input', "$name needs an amount as a decimal text, such as \"24990\" or "
                . '"34.99", not below zero.');
        }
        $currency = $money['currency'] ?? null;
        if ($currency === null) {
            return ['amount' => $amount];
        }

        return is_string($currency) && preg_match('~' . self::CURRENCY_PATTERN . '~D', $currency) === 1
            ? ['amount' => $amount, 'currency' => $currency]
            : new Problem('invalid_input', "The currency of $name must be a code, such as HUF.");
    }

    /** @return array<string, mixed>|Problem what one of it weighs, and who says so */
    public static function weight(mixed $value, string $name): array|Problem
    {
        $weight = self::given(is_array($value) ? $value : [], [
            'grams' => self::between(1, self::MAX_GRAMS),
            'from' => self::oneOf(self::WEIGHED),
        ], ['grams', 'from']);

        return $weight instanceof Problem ? new Problem($weight->kind, "$name: {$weight->message}") : $weight;
    }

    /**
     * The items of a purchase: the first one that is not valid is named by its place.
     *
     * @return list<array<string, mixed>>|Problem
     */
    public static function items(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of 1 to " . self::MAX_ITEMS . ' items.');
        }
        $items = [];
        foreach ($value as $index => $item) {
            $checked = self::given(is_array($item) ? $item : [], self::itemFields(), ['name']);
            if ($checked instanceof Problem) {
                return new Problem($checked->kind, 'Item ' . ($index + 1) . ": {$checked->message}");
            }
            $items[] = $checked;
        }

        return $items;
    }
}
