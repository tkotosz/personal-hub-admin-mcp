<?php

declare(strict_types=1);

namespace App\Application\SaveLake\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Lakes\LakeInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What a new lake is, or what changes of one: a field left out stays, a text given as null is taken away. */
final readonly class CheckFields
{
    public function __invoke(Input $input): Input|Problem
    {
        $isNew = ($input->data['lakeId'] ?? null) === null;
        $given = InventoryInput::given($input->data, [
            'lakeId' => PlanInput::id(),
            'name' => InventoryInput::text(PlanInput::MAX_NAME),
            'loopMeters' => FoodInput::number(PlanInput::MAX_NUMBER, orNone: false),
            'timeZone' => PlanInput::id(),
            'text' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'fileId' => PlanInput::id(),
            'spotId' => PlanInput::id(),
            'hasPage' => BillInput::flag(...),
        ], $isNew ? ['name', 'loopMeters', 'timeZone', 'fileId'] : []);
        if ($given instanceof Problem) {
            return $given;
        }
        $lake = LakeInput::withTextsTakenAway(array_diff_key($given, ['lakeId' => true]), $input->data, ['text']);
        if ($lake === []) {
            return new Problem('invalid_input', 'Give at least one field to change.');
        }

        return new Input(['input' => ($isNew ? [] : ['id' => $given['lakeId']]) + $lake]);
    }
}
