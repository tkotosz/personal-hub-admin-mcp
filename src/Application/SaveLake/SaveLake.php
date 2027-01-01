<?php

declare(strict_types=1);

namespace App\Application\SaveLake;

use App\Application\SaveLake\Component\CheckFields;
use App\Application\SaveLake\Component\KeepLake;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A lake put on the list, or changed: with the laps found around it. */
final readonly class SaveLake
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save lake')
            ->pipe(CheckFields::class)
            ->pipe(KeepLake::class);
    }
}
