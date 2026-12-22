<?php

declare(strict_types=1);

namespace App\Application\SaveMedia;

use App\Application\SaveMedia\Component\CheckEntry;
use App\Application\SaveMedia\Component\SaveEntry;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Something the owner watched, read or played: added, or changed when it is there already. */
final readonly class SaveMedia
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save media')
            ->pipe(CheckEntry::class)
            ->pipe(SaveEntry::class);
    }
}
