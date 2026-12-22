<?php

declare(strict_types=1);

namespace App\Application\GetRuleRun\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The run to read. */
final readonly class CheckRunId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given(
            $input->data,
            ['runId' => InventoryInput::text(InventoryInput::MAX_TEXT)],
            ['runId'],
        );

        return $given instanceof Problem ? $given : new Input(['id' => $given['runId']]);
    }
}
