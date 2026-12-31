<?php

declare(strict_types=1);

namespace App\Application\AddToKit;

use App\Application\AddToKit\Component\AddLine;
use App\Application\AddToKit\Component\CheckLine;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One more thing in a kit, the rest as it is. */
final readonly class AddToKit
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add to kit')
            ->pipe(CheckLine::class)
            ->pipe(AddLine::class);
    }
}
