<?php

declare(strict_types=1);

namespace App\Application\Shared\Food;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;

/** The food service's records as the tools give them. */
final readonly class FoodRows
{
    /**
     * @param array<mixed> $day
     * @return array<string, mixed> a day with its meals and what they add up to
     */
    public static function day(array $day): array
    {
        return [
            'day' => $day['day'] ?? null,
            'eaten' => self::values($day['values'] ?? null),
            'complete' => $day['complete'] ?? null,
            'missingMeals' => $day['missing'] ?? null,
            'meals' => array_map(self::meal(...), InventoryAnswer::rows($day['meals'] ?? null) ?? []),
            'waitingDishes' => array_map(
                static fn(array $dish): array => Fields::only($dish, ['code', 'day', 'name', 'portions', 'kcal']),
                InventoryAnswer::rows($day['waiting'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * @param array<mixed> $day
     * @param array<mixed> $burned the health service's of the same day; empty when it has none
     * @return array<string, mixed> the calories burned on a day, and how many there were to eat
     */
    public static function energy(array $day, array $burned): array
    {
        $usual = $burned['usual'] ?? null;
        $goal = $day['goal'] ?? null;

        return [
            'burned' => $burned['total'] ?? null,
            'usuallyBurned' => $usual,
            'goal' => $goal,
            'target' => is_int($usual) && is_int($goal) ? $usual + $goal : null,
        ];
    }

    /**
     * @param array<mixed> $day
     * @return array<string, mixed> what was ordered from Teletál for a day
     */
    public static function ordered(array $day): array
    {
        return [
            'price' => $day['price'] ?? null,
            'kcal' => $day['kcal'] ?? null,
            'dishes' => array_map(
                static fn(array $dish): array => [
                    ...Fields::only($dish, ['code', 'name', 'quantity', 'price', 'kcal']),
                    'detailsKnown' => ($dish['details'] ?? null) === 'KNOWN',
                    'courses' => array_map(
                        static fn(array $course): array => Fields::only($course, ['name', 'kcal', 'allergens']),
                        InventoryAnswer::rows($dish['courses'] ?? null) ?? [],
                    ),
                ],
                InventoryAnswer::rows($day['dishes'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * @param array<mixed> $food
     * @return array<string, mixed>
     */
    public static function food(array $food): array
    {
        return [
            ...Fields::only($food, ['id', 'name', 'otherNames', 'unit']),
            'values' => self::values($food['values'] ?? null),
            'source' => $food['source'] ?? null,
        ];
    }

    /**
     * @param array<mixed> $meal
     * @return array<string, mixed>
     */
    public static function usualMeal(array $meal): array
    {
        return [
            ...Fields::only($meal, ['id', 'name', 'kcal']),
            'foods' => array_map(
                static function (array $part): array {
                    $food = is_array($part['food'] ?? null) ? $part['food'] : [];

                    return [
                        'foodId' => $food['id'] ?? null,
                        'name' => $food['name'] ?? null,
                        'amount' => $part['amount'] ?? null,
                        'unit' => $food['unit'] ?? null,
                    ];
                },
                InventoryAnswer::rows($meal['foods'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * @param array<mixed> $meal
     * @return array<string, mixed>
     */
    private static function meal(array $meal): array
    {
        return [
            'meal' => $meal['kind'] ?? null,
            'kcal' => $meal['kcal'] ?? null,
            'lines' => array_map(
                static fn(array $line): array => [
                    ...Fields::only($line, ['name', 'amount', 'unit', 'foodId', 'usualMealId', 'dishCode', 'dishDay']),
                    'values' => self::values($line['values'] ?? null),
                ],
                InventoryAnswer::rows($meal['lines'] ?? null) ?? [],
            ),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function values(mixed $values): ?array
    {
        return is_array($values) ? Fields::only($values, FoodInput::VALUES) : null;
    }
}
