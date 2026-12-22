<?php

declare(strict_types=1);

namespace App\Application\BrowseFiles;

use App\Application\BrowseFiles\Component\CheckFolder;
use App\Application\BrowseFiles\Component\ReadFolder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What is in a folder of the hub's files. */
final readonly class BrowseFiles
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Browse files')
            ->pipe(CheckFolder::class)
            ->pipe(ReadFolder::class);
    }
}
