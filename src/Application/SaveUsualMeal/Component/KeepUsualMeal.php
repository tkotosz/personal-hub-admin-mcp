<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The usual meal as it is now. */
final readonly class KeepUsualMeal
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $usualMeal = FoodAnswer::ofFoods()->changed(
            $this->gateway->execute('SaveUsualMeal', $input->data),
            'saveFoodUsualMeal',
            'usualMeal',
        );

        return $usualMeal instanceof Problem ? $usualMeal : new Reply(['usualMeal' => FoodRows::usualMeal($usualMeal)]);
    }
}
