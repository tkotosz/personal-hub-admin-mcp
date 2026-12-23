<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The day as it is with the meal. */
final readonly class KeepMeal
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $day = FoodAnswer::ofMeals()->changed(
            $this->gateway->execute('SaveMeal', $input->data),
            'saveFoodMeal',
            'day',
        );

        return $day instanceof Problem ? $day : new Reply(['day' => FoodRows::day($day)]);
    }
}
