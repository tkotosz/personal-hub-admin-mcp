<?php

declare(strict_types=1);

namespace App\Application\SetSpotRoute\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The spot, and the one source its line comes from. */
final readonly class CheckSource
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'spotId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'gpxUrl' => InventoryInput::webAddress(...),
            'mapIds' => FoodInput::listOf(SpotInput::routeMapId(...), 1, SpotInput::MAX_ROUTE_PARTS),
            'stops' => FoodInput::listOf(SpotInput::point(...), SpotInput::MIN_STOPS, SpotInput::MAX_STOPS),
        ], ['spotId']);
        if ($given instanceof Problem) {
            return $given;
        }
        $source = array_diff_key($given, ['spotId' => true]);

        return count($source) === 1
            ? new Input(['input' => ['id' => $given['spotId']] + $source])
            : new Problem('invalid_input', 'Give exactly one of gpxUrl, mapIds and stops.');
    }
}
