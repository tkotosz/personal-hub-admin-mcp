<?php

declare(strict_types=1);

namespace App\Application\GetRule\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The rule to read. */
final readonly class CheckRuleId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given(
            $input->data,
            ['ruleId' => InventoryInput::text(InventoryInput::MAX_TEXT)],
            ['ruleId'],
        );

        return $given instanceof Problem ? $given : new Input(['id' => $given['ruleId']]);
    }
}
