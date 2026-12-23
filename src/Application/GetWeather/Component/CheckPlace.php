<?php

declare(strict_types=1);

namespace App\Application\GetWeather\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** Which place, and how many hours ahead. */
final readonly class CheckPlace
{
    public const int LONGEST_NAME = 100;
    public const int MOST_HOURS = 48;
    public const int HOURS = 24;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'place' => InventoryInput::text(self::LONGEST_NAME),
            'hours' => InventoryInput::between(1, self::MOST_HOURS),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['hours' => self::HOURS]);
    }
}
