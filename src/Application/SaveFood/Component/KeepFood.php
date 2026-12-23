<?php

declare(strict_types=1);

namespace App\Application\SaveFood\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The food as the table has it now. */
final readonly class KeepFood
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $food = FoodAnswer::ofFoods()->changed(
            $this->gateway->execute('SaveFood', $input->data),
            'saveFood',
            'food',
        );

        return $food instanceof Problem ? $food : new Reply(['food' => FoodRows::food($food)]);
    }
}
