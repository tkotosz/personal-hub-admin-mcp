<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory;

use App\Application\ChangeMemory\Component\ApplyChanges;
use App\Application\ChangeMemory\Component\PrepareChanges;
use App\Application\ChangeMemory\Component\ResolveTargets;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class ChangeMemory
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Change memory')
            ->pipe(PrepareChanges::class)
            ->pipe(ResolveTargets::class)
            ->pipe(ApplyChanges::class);
    }
}
