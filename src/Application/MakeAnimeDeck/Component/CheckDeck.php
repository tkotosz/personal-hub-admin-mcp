<?php

declare(strict_types=1);

namespace App\Application\MakeAnimeDeck\Component;

use App\Application\Shared\Anime\AnimeInput;
use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What the deck is called, what it is from, and its anime. */
final readonly class CheckDeck
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'name' => InventoryInput::text(AnimeInput::MAX_NAME),
            'source' => InventoryInput::webAddress(...),
            'malIds' => FoodInput::listOf(AnimeInput::malId(...), 1, AnimeInput::MAX_ANIME),
        ], ['name', 'malIds']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
