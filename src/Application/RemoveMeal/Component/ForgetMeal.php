<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The day as it is without what was told. */
final readonly class ForgetMeal
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $day = FoodAnswer::ofMeals()->changed(
            $this->gateway->execute('RemoveMeal', $input->data),
            'removeFoodMeal',
            'day',
        );

        return $day instanceof Problem ? $day : new Reply(['day' => FoodRows::day($day)]);
    }
}
