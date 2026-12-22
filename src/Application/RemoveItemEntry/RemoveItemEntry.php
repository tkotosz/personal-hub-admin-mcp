<?php

declare(strict_types=1);

namespace App\Application\RemoveItemEntry;

use App\Application\RemoveItemEntry\Component\CheckEntryId;
use App\Application\RemoveItemEntry\Component\TakeOff;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A note, a link or a file's record taken off its item. */
final readonly class RemoveItemEntry
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Remove item entry')
            ->pipe(CheckEntryId::class)
            ->pipe(TakeOff::class);
    }
}
