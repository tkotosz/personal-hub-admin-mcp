<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Food\FoodInput;

/** The schemas the food tools share. */
final class FoodSchema
{
    /** @return array<string, mixed> what a food or a meal holds; grams that are not known are left out */
    public static function valuesGiven(): array
    {
        $number = ['type' => 'number', 'minimum' => 0, 'maximum' => FoodInput::MAX_AMOUNT];

        return [
            'type' => 'object',
            'properties' => array_fill_keys(FoodInput::VALUES, $number),
            'required' => ['kcal'],
            'additionalProperties' => false,
            'description' => 'Calories, and grams of protein, carbohydrate and fat when they are known.',
        ];
    }

    /** @return array<string, mixed> */
    public static function amount(string $description): array
    {
        return [
            'type' => 'number',
            'exclusiveMinimum' => 0,
            'maximum' => FoodInput::MAX_AMOUNT,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> one thing eaten */
    public static function lineGiven(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'foodId' => InventorySchema::text('A food, from find_foods.'),
                'usualMealId' => InventorySchema::text('A usual meal, from find_foods.'),
                'dishCode' => InventorySchema::text('A dish ordered from Teletál, from get_food_days.'),
                'dishDay' => InventorySchema::day('The day that dish came for, when it is not this one.'),
                'name' => InventorySchema::text('Something eaten once, with its values.'),
                'values' => FoodSchema::valuesGiven(),
                'amount' => self::amount(
                    'Of a food grams, pieces or portions, as its unit says; of a usual meal and a dish portions '
                        . '(0.5 is half). One when left out, but a food in grams needs it.',
                ),
            ],
            'additionalProperties' => false,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $more
     * @return array<string, mixed> a day with its meals
     */
    public static function day(array $more = []): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'day' => $text,
            'eaten' => self::values(),
            'complete' => [
                'type' => ['boolean', 'null'],
                'description' => 'Whether the calories of all of it are known.',
            ],
            'missingMeals' => ['type' => ['array', 'null'], 'items' => ['type' => 'string']],
            'meals' => InventorySchema::listOf(InventorySchema::record([
                'meal' => $text,
                'kcal' => self::number(),
                'lines' => InventorySchema::listOf(InventorySchema::record([
                    'name' => $text,
                    'amount' => self::number(),
                    'unit' => $text,
                    'foodId' => $text,
                    'usualMealId' => $text,
                    'dishCode' => $text,
                    'dishDay' => $text,
                    'values' => self::values(),
                ])),
            ])),
            'waitingDishes' => InventorySchema::listOf(InventorySchema::record([
                'code' => $text,
                'day' => $text + ['description' => 'The day it came for.'],
                'name' => $text,
                'portions' => self::number() + ['description' => 'What is left of it.'],
                'kcal' => self::number() + ['description' => 'Of one portion.'],
            ])),
            ...$more,
        ]);
    }

    /** @return array<string, array<string, mixed>> the calories burned on a day, and how many there were to eat */
    public static function energy(): array
    {
        return array_fill_keys(['burned', 'usuallyBurned', 'goal', 'target'], InventorySchema::numberOrNull());
    }

    /** @return array<string, mixed> what was ordered from Teletál for a day */
    public static function ordered(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'price' => InventorySchema::numberOrNull() + ['description' => 'Forints.'],
            'kcal' => self::number() + ['description' => 'Of all the portions.'],
            'dishes' => InventorySchema::listOf(InventorySchema::record([
                'code' => $text,
                'name' => $text,
                'quantity' => InventorySchema::numberOrNull(),
                'price' => InventorySchema::numberOrNull(),
                'kcal' => self::number() + ['description' => 'Of one portion.'],
                'detailsKnown' => ['type' => 'boolean'],
                'courses' => InventorySchema::listOf(InventorySchema::record([
                    'name' => $text,
                    'kcal' => self::number(),
                    'allergens' => ['type' => ['array', 'null'], 'items' => ['type' => 'string']],
                ])),
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    public static function food(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'id' => $text,
            'name' => $text,
            'otherNames' => ['type' => ['array', 'null'], 'items' => ['type' => 'string']],
            'unit' => $text,
            'values' => self::values(),
            'source' => $text,
        ]);
    }

    /** @return array<string, mixed> */
    public static function usualMeal(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'id' => $text,
            'name' => $text,
            'kcal' => self::number(),
            'foods' => InventorySchema::listOf(InventorySchema::record([
                'foodId' => $text,
                'name' => $text,
                'amount' => self::number(),
                'unit' => $text,
            ])),
        ]);
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    public static function orNull(array $schema): array
    {
        return ['anyOf' => [$schema, ['type' => 'null']]];
    }

    /** @return array<string, mixed> */
    private static function number(): array
    {
        return ['type' => ['number', 'null']];
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        return self::orNull(InventorySchema::record(array_fill_keys(FoodInput::VALUES, self::number())));
    }
}
