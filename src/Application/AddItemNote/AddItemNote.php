<?php

declare(strict_types=1);

namespace App\Application\AddItemNote;

use App\Application\AddItemNote\Component\CheckNote;
use App\Application\AddItemNote\Component\SaveNote;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A note, or a web page with its title, added to an item. */
final readonly class AddItemNote
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add item note')
            ->pipe(CheckNote::class)
            ->pipe(SaveNote::class);
    }
}
