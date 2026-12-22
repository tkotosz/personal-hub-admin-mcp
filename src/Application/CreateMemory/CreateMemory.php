<?php

declare(strict_types=1);

namespace App\Application\CreateMemory;

use App\Application\CreateMemory\Component\AddItsParts;
use App\Application\CreateMemory\Component\KeepPageOnce;
use App\Application\CreateMemory\Component\MakeMemory;
use App\Application\CreateMemory\Component\PrepareMemory;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class CreateMemory
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Create memory')
            ->pipe(PrepareMemory::class)
            ->pipe(KeepPageOnce::class)
            ->pipe(MakeMemory::class)
            ->pipe(AddItsParts::class);
    }
}
