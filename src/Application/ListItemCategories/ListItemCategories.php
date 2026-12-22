<?php

declare(strict_types=1);

namespace App\Application\ListItemCategories;

use App\Application\ListItemCategories\Component\ReadNames;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The names in use for categories and locations. */
final readonly class ListItemCategories
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List item categories')
            ->pipe(ReadNames::class);
    }
}
