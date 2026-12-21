<?php

declare(strict_types=1);

namespace App\Application\GetContext;

use App\Application\GetContext\Component\FindMemory;
use App\Application\GetContext\Component\SelectOwnerMemory;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetContext
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get context')
            ->pipe(SelectOwnerMemory::class)
            ->pipe(FindMemory::class);
    }
}
