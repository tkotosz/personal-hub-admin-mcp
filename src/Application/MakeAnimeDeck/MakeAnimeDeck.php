<?php

declare(strict_types=1);

namespace App\Application\MakeAnimeDeck;

use App\Application\MakeAnimeDeck\Component\CheckDeck;
use App\Application\MakeAnimeDeck\Component\MakeDeck;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A deck of anime for the owner to sort through, made from a list. */
final readonly class MakeAnimeDeck
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Make anime deck')
            ->pipe(CheckDeck::class)
            ->pipe(MakeDeck::class);
    }
}
