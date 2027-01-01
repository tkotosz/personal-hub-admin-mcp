<?php

declare(strict_types=1);

namespace App\Application\SaveSpot\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What the place is, where it is and what showed it. */
final readonly class CheckSpot
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'name' => InventoryInput::text(SpotInput::MAX_NAME),
            'kind' => InventoryInput::oneOf(SpotInput::KINDS),
            'latitude' => SpotInput::degrees(SpotInput::MAX_LATITUDE),
            'longitude' => SpotInput::degrees(SpotInput::MAX_LONGITUDE),
            'mapId' => SpotInput::mapId(...),
            'countryCode' => SpotInput::countryCode(...),
            'note' => InventoryInput::text(SpotInput::MAX_NOTE),
            'isStarred' => BillInput::flag(...),
            'references' => FoodInput::listOf(SpotInput::reference(...), 0, SpotInput::MAX_REFERENCES),
            'addTo' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'isAnother' => BillInput::flag(...),
        ], ['name', 'kind', 'latitude', 'longitude']);
        if ($given instanceof Problem) {
            return $given;
        }

        return isset($given['addTo']) && ($given['isAnother'] ?? false) === true
            ? new Problem('invalid_input', 'Give addTo or isAnother, not both.')
            : new Input(['input' => $given]);
    }
}
