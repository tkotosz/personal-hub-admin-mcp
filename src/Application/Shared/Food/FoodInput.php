<?php

declare(strict_types=1);

namespace App\Application\Shared\Food;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;

/** What the food tools are given, checked before anything is sent to the food service. */
final readonly class FoodInput
{
    public const array MEALS = ['BREAKFAST', 'LUNCH', 'DINNER', 'SNACK'];
    public const array UNITS = ['GRAM', 'PIECE', 'PORTION'];
    /** What the values of a food are, of which only the calories have to be known. */
    public const array VALUES = ['kcal', 'protein', 'carbohydrate', 'fat'];

    public const int MAX_NAME = 200;
    public const int MAX_NAMES = 20;
    public const int MAX_LINES = 50;
    public const int MAX_AMOUNT = 100_000;

    /** @return callable(mixed, string): (float|Problem) */
    public static function number(float $most, bool $orNone = true): callable
    {
        return static fn(mixed $value, string $name): float|Problem =>
            (is_int($value) || is_float($value)) && $value <= $most && ($orNone ? $value >= 0 : $value > 0)
                ? (float) $value
                : new Problem('invalid_input', $orNone
                    ? "$name must be a number from 0 to $most."
                    : "$name must be a number above 0, at most $most.");
    }

    /** @return callable(mixed, string): (string|Problem) */
    public static function name(): callable
    {
        return InventoryInput::text(self::MAX_NAME);
    }

    /** @return array<string, float>|Problem */
    public static function values(mixed $value, string $name): array|Problem
    {
        $number = self::number(self::MAX_AMOUNT);
        $values = InventoryInput::given(
            is_array($value) ? $value : [],
            array_fill_keys(self::VALUES, $number),
            ['kcal'],
        );

        /** @var array<string, float>|Problem $values */
        return $values instanceof Problem ? new Problem($values->kind, "$name: {$values->message}") : $values;
    }

    /** @return list<string>|Problem */
    public static function names(mixed $value, string $name): array|Problem
    {
        $names = self::listOf(self::name(), 0, self::MAX_NAMES)($value, $name);

        /** @var list<string>|Problem $names */
        return $names;
    }

    /**
     * A list whose first entry that is not valid is named by its place.
     *
     * @param callable(mixed, string): mixed $check
     * @return callable(mixed, string): (list<mixed>|Problem)
     */
    public static function listOf(callable $check, int $least, int $most): callable
    {
        return static function (mixed $value, string $name) use ($check, $least, $most): array|Problem {
            if (!is_array($value) || !array_is_list($value) || count($value) < $least || count($value) > $most) {
                return new Problem('invalid_input', "$name must be a list of $least to $most.");
            }
            $checked = [];
            foreach ($value as $index => $entry) {
                $one = $check($entry, "$name " . ($index + 1));
                if ($one instanceof Problem) {
                    return $one;
                }
                $checked[] = $one;
            }

            return $checked;
        };
    }

    /**
     * One thing eaten: a food, a usual meal, a dish that was ordered, or a name with its values.
     *
     * @return array<string, mixed>|Problem
     */
    public static function line(mixed $value, string $name): array|Problem
    {
        $line = InventoryInput::given(is_array($value) ? $value : [], [
            'amount' => self::number(self::MAX_AMOUNT, orNone: false),
            'foodId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'usualMealId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'dishCode' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'dishDay' => InventoryInput::day(...),
            'name' => self::name(),
            'values' => self::values(...),
        ]);
        if ($line instanceof Problem) {
            return new Problem($line->kind, "$name: {$line->message}");
        }
        $is = array_keys(array_intersect_key($line, array_flip(['foodId', 'usualMealId', 'dishCode', 'name'])));
        if (count($is) !== 1) {
            return new Problem(
                'invalid_input',
                "$name must be exactly one of foodId, usualMealId, dishCode, or a name with its values.",
            );
        }

        return ($is === ['name']) === isset($line['values'])
            ? $line
            : new Problem('invalid_input', "$name: values go with a name, and a name needs them.");
    }

    /** @return array<string, mixed>|Problem */
    public static function amountOfFood(mixed $value, string $name): array|Problem
    {
        $amount = InventoryInput::given(is_array($value) ? $value : [], [
            'foodId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'amount' => self::number(self::MAX_AMOUNT, orNone: false),
        ], ['foodId', 'amount']);

        return $amount instanceof Problem ? new Problem($amount->kind, "$name: {$amount->message}") : $amount;
    }
}
