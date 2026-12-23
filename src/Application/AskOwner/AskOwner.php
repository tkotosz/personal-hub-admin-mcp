<?php

declare(strict_types=1);

namespace App\Application\AskOwner;

use App\Application\AskOwner\Component\CheckQuestion;
use App\Application\AskOwner\Component\SendQuestion;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A question for the owner, whose choices carry what they do. */
final readonly class AskOwner
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Ask owner')
            ->pipe(CheckQuestion::class)
            ->pipe(SendQuestion::class);
    }
}
