<?php

declare(strict_types=1);

namespace App\Application\AddItem;

use App\Application\AddItem\Component\CheckItem;
use App\Application\AddItem\Component\SaveItem;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One item added, without an order or to one that is there. */
final readonly class AddItem
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add item')
            ->pipe(CheckItem::class)
            ->pipe(SaveItem::class);
    }
}
