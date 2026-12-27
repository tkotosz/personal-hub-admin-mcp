<?php

declare(strict_types=1);

namespace App\Application\EndShare;

use App\Application\EndShare\Component\CheckLink;
use App\Application\EndShare\Component\EndLink;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A public link stopped for good, a page's or a file's. */
final readonly class EndShare
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'End share')
            ->pipe(CheckLink::class)
            ->pipe(EndLink::class);
    }
}
