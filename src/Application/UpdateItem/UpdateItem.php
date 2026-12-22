<?php

declare(strict_types=1);

namespace App\Application\UpdateItem;

use App\Application\UpdateItem\Component\CheckChanges;
use App\Application\UpdateItem\Component\SaveChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An item's fields changed or cleared. */
final readonly class UpdateItem
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Update item')
            ->pipe(CheckChanges::class)
            ->pipe(SaveChanges::class);
    }
}
