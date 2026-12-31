<?php

declare(strict_types=1);

namespace App\Application\SaveKit;

use App\Application\SaveKit\Component\CheckKit;
use App\Application\SaveKit\Component\KeepKit;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A kit written whole: a new one, or a change of one that was read. */
final readonly class SaveKit
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save kit')
            ->pipe(CheckKit::class)
            ->pipe(KeepKit::class);
    }
}
