<?php

declare(strict_types=1);

namespace App\Application\GetItem;

use App\Application\GetItem\Component\CheckItemId;
use App\Application\GetItem\Component\FindItsMemory;
use App\Application\GetItem\Component\ReadItem;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One item in full, with the memory the brain has of it. */
final readonly class GetItem
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get item')
            ->pipe(CheckItemId::class)
            ->pipe(ReadItem::class)
            ->pipe(FindItsMemory::class);
    }
}
