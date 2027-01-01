<?php

declare(strict_types=1);

namespace App\Application\ListTrails;

use App\Application\ListTrails\Component\CheckTrail;
use App\Application\ListTrails\Component\ReadTrails;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's trails and how far each is done, or one with its stages and what is planned on it. */
final readonly class ListTrails
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List trails')
            ->pipe(CheckTrail::class)
            ->pipe(ReadTrails::class);
    }
}
