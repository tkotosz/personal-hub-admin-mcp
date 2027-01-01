<?php

declare(strict_types=1);

namespace App\Application\ChangeLap\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Lakes\LakeInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The lap, and what changes: a field left out stays, a text given as null is taken away. */
final readonly class CheckChanges
{
    public function __invoke(Input $input): Input|Problem
    {
        $text = InventoryInput::text(InventoryInput::MAX_TEXT);
        $given = InventoryInput::given($input->data, [
            'lakeId' => PlanInput::id(),
            'lapId' => PlanInput::id(),
            'isLap' => BillInput::flag(...),
            'title' => $text,
            'notFastestBecause' => $text,
        ], ['lakeId', 'lapId']);
        if ($given instanceof Problem) {
            return $given;
        }
        $given = LakeInput::withTextsTakenAway($given, $input->data, ['title', 'notFastestBecause']);

        return array_keys($given) === ['lakeId', 'lapId']
            ? new Problem('invalid_input', 'Give at least one field to change.')
            : new Input(['input' => $given]);
    }
}
