<?php

declare(strict_types=1);

namespace App\Application\SaveRule\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Rules\RuleInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckRule
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'ruleId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'name' => InventoryInput::text(RuleInput::MAX_NAME),
            'document' => RuleInput::documentToSave(...),
            'notifyOnFailure' => RuleInput::yesOrNo(...),
        ], ['name', 'document']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
