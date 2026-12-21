<?php

declare(strict_types=1);

namespace App\Application\ReviewPile;

use App\Application\ReviewPile\Component\CheckPile;
use App\Application\ReviewPile\Component\ReadPile;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class ReviewPile
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Review pile')
            ->pipe(CheckPile::class)
            ->pipe(ReadPile::class);
    }
}
