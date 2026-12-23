<?php

declare(strict_types=1);

namespace App\Application\Shared\Food;

use App\Application\Shared\ServiceAnswer;

/** How the food service's answers are read: a refusal says what to do next. */
final readonly class FoodAnswer
{
    public static function ofFoods(): ServiceAnswer
    {
        return self::reading('Look with find_foods before trying again.');
    }

    public static function ofMeals(): ServiceAnswer
    {
        return self::reading('Look at the day with get_food_days before trying again.');
    }

    private static function reading(string $check): ServiceAnswer
    {
        return new ServiceAnswer('food', $check, [
            'NOT_FOUND' => ['not_found', 'Find its current ID with find_foods.'],
            'TAKEN' => ['conflict', 'Take the one that is there, or correct it by its ID.'],
            'NOT_ORDERED' => [
                'not_found',
                'get_food_days has the dishes ordered for each day; one of another day needs its dishDay.',
            ],
        ]);
    }
}
