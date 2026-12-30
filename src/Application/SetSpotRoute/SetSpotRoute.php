<?php

declare(strict_types=1);

namespace App\Application\SetSpotRoute;

use App\Application\SetSpotRoute\Component\CheckSource;
use App\Application\SetSpotRoute\Component\DrawLine;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The line of a spot that is a way to go, in place of the one it had. */
final readonly class SetSpotRoute
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Set spot route')
            ->pipe(CheckSource::class)
            ->pipe(DrawLine::class);
    }
}
