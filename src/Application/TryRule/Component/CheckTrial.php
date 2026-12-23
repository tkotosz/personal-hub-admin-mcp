<?php

declare(strict_types=1);

namespace App\Application\TryRule\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Photos\PhotoInput;
use App\Application\Shared\Rules\RuleInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckTrial
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'document' => RuleInput::document(...),
            'event' => RuleInput::map(...),
            'inputs' => RuleInput::map(...),
            'results' => RuleInput::map(...),
            'at' => PhotoInput::moment(...),
        ], ['document']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (isset($given['at'])) {
            $given['time'] = $given['at'];
            unset($given['at']);
        }

        return new Input($given);
    }
}
