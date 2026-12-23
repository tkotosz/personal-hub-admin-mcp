<?php

declare(strict_types=1);

namespace App\Application\SwitchRule;

use App\Application\SwitchRule\Component\CheckSwitch;
use App\Application\SwitchRule\Component\TurnRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A rule turned on or off. */
final readonly class SwitchRule
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Switch rule')
            ->pipe(CheckSwitch::class)
            ->pipe(TurnRule::class);
    }
}
