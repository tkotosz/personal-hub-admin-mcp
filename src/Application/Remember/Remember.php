<?php

declare(strict_types=1);

namespace App\Application\Remember;

use App\Application\Remember\Component\PrepareNote;
use App\Application\Remember\Component\SaveNote;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class Remember
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Remember')
            ->pipe(PrepareNote::class)
            ->pipe(SaveNote::class);
    }
}
