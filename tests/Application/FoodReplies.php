<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Reply;

/** What the food service answers in the tests, and how the tools give it. All of it is made up. */
final class FoodReplies
{
    /** The change in words, as its operation, its field and the record it answers with. */
    public const array CHANGES = [
        'save the food' => ['SaveFood', 'saveFood', 'food'],
        'save the usual meal' => ['SaveUsualMeal', 'saveFoodUsualMeal', 'usualMeal'],
        'save the meal' => ['SaveMeal', 'saveFoodMeal', 'day'],
        'remove the meal' => ['RemoveMeal', 'removeFoodMeal', 'day'],
    ];

    public const array VALUES = ['kcal' => 370.0, 'protein' => 13.0, 'carbohydrate' => 60.0, 'fat' => null];
    public const array FOOD = [
        'id' => 'food-1', 'name' => 'Oats', 'otherNames' => ['zabpehely'], 'unit' => 'GRAM', 'source' => 'the label',
        'values' => self::VALUES,
    ];
    public const array USUAL_MEAL = [
        'id' => 'usual-1', 'name' => 'Usual breakfast', 'kcal' => 222.0,
        'foods' => [['amount' => 60.0, 'food' => ['id' => 'food-1', 'name' => 'Oats', 'unit' => 'GRAM']]],
    ];
    public const array GIVEN_USUAL_MEAL = [
        'id' => 'usual-1', 'name' => 'Usual breakfast', 'kcal' => 222.0,
        'foods' => [['foodId' => 'food-1', 'name' => 'Oats', 'amount' => 60.0, 'unit' => 'GRAM']],
    ];
    public const array LINE = [
        'name' => 'Bean soup', 'amount' => 1.0, 'unit' => 'PORTION', 'foodId' => null, 'usualMealId' => null,
        'dishCode' => 'F1', 'dishDay' => '2027-01-04', 'values' => self::VALUES,
    ];
    public const array WAITING = [
        'code' => 'F2', 'day' => '2027-01-03', 'name' => 'Lentil stew', 'portions' => 1.0, 'kcal' => 540.0,
    ];

    public static function done(string $change, mixed $record): Reply
    {
        [, $field, $name] = self::CHANGES[$change];

        return new Reply([$field => [$name => $record, 'userErrors' => []]]);
    }

    /** @return array<string, mixed> */
    public static function day(string $day): array
    {
        return [
            'day' => $day, 'missing' => ['BREAKFAST', 'DINNER'], 'complete' => true, 'goal' => -200,
            'values' => self::VALUES,
            'meals' => [['kind' => 'LUNCH', 'kcal' => 370.0, 'lines' => [self::LINE]]],
            'waiting' => [[...self::WAITING, 'photo' => null]],
        ];
    }

    /** @return array<string, mixed> */
    public static function givenDay(string $day): array
    {
        return [
            'day' => $day, 'eaten' => self::VALUES, 'complete' => true, 'missingMeals' => ['BREAKFAST', 'DINNER'],
            'meals' => [['meal' => 'LUNCH', 'kcal' => 370.0, 'lines' => [self::LINE]]],
            'waitingDishes' => [self::WAITING],
        ];
    }
}
