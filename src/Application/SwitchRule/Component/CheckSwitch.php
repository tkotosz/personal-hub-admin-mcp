<?php

declare(strict_types=1);

namespace App\Application\SwitchRule\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Rules\RuleInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckSwitch
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'ruleId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'on' => RuleInput::yesOrNo(...),
        ], ['ruleId', 'on']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
