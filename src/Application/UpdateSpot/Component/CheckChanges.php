<?php

declare(strict_types=1);

namespace App\Application\UpdateSpot\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The spot, and what changes: a field left out stays, a note given as null is taken away. */
final readonly class CheckChanges
{
    public function __invoke(Input $input): Input|Problem
    {
        $id = InventoryInput::text(InventoryInput::MAX_TEXT);
        $given = InventoryInput::given($input->data, [
            'id' => $id,
            'name' => InventoryInput::text(SpotInput::MAX_NAME),
            'kind' => InventoryInput::oneOf(SpotInput::KINDS),
            'latitude' => SpotInput::degrees(SpotInput::MAX_LATITUDE),
            'longitude' => SpotInput::degrees(SpotInput::MAX_LONGITUDE),
            'note' => InventoryInput::text(SpotInput::MAX_NOTE),
            'been' => BillInput::flag(...),
            'isStarred' => BillInput::flag(...),
            'removeReferences' => FoodInput::listOf($id, 1, SpotInput::MAX_REFERENCES),
        ], ['id']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (isset($given['latitude']) !== isset($given['longitude'])) {
            return new Problem('invalid_input', 'Give latitude and longitude together.');
        }
        // the service takes a note away when it is given an empty one
        if (array_key_exists('note', $input->data) && $input->data['note'] === null) {
            $given['note'] = '';
        }

        return array_keys($given) === ['id']
            ? new Problem('invalid_input', 'Give at least one field to change.')
            : new Input(['input' => $given]);
    }
}
