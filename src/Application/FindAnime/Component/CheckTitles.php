<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Component;

use App\Application\Shared\Anime\AnimeInput;
use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckTitles
{
    public function __invoke(Input $input): Input|Problem
    {
        $title = InventoryInput::text(InventoryInput::MAX_TEXT);
        $given = InventoryInput::given(
            $input->data,
            ['titles' => FoodInput::listOf($title, 1, AnimeInput::MAX_TITLES)],
            ['titles'],
        );

        return $given instanceof Problem ? $given : new Input($given);
    }
}
