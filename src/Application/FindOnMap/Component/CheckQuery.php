<?php

declare(strict_types=1);

namespace App\Application\FindOnMap\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What to look for, and in which country when that is known. */
final readonly class CheckQuery
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'query' => InventoryInput::text(SpotInput::MAX_QUERY),
            'countryCode' => SpotInput::countryCode(...),
        ], ['query']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
