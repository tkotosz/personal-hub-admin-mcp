<?php

declare(strict_types=1);

namespace App\Application\FindFoods\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The foods found, and all the usual meals. */
final readonly class ReadFoods
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $table = FoodAnswer::ofFoods()->one($this->gateway->execute('FindFoods', $input->data), 'foodTable');
        if ($table instanceof Problem) {
            return $table;
        }
        $foods = InventoryAnswer::rows($table['foods'] ?? null);
        $usualMeals = InventoryAnswer::rows($table['usualMeals'] ?? null);

        return $foods === null || $usualMeals === null
            ? FoodAnswer::ofFoods()->unavailable()
            : new Reply([
                'foods' => array_map(FoodRows::food(...), $foods),
                'usualMeals' => array_map(FoodRows::usualMeal(...), $usualMeals),
            ]);
    }
}
