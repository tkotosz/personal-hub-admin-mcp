<?php

declare(strict_types=1);

namespace App\Application\ListLakes;

use App\Application\ListLakes\Component\CheckLake;
use App\Application\ListLakes\Component\ReadLakes;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The lakes the owner rides around and how often they did, or one with its laps. */
final readonly class ListLakes
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List lakes')
            ->pipe(CheckLake::class)
            ->pipe(ReadLakes::class);
    }
}
