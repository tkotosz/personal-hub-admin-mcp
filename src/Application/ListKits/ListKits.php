<?php

declare(strict_types=1);

namespace App\Application\ListKits;

use App\Application\ListKits\Component\CheckKitId;
use App\Application\ListKits\Component\ReadKits;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's kits in short, or one of them whole. */
final readonly class ListKits
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List kits')
            ->pipe(CheckKitId::class)
            ->pipe(ReadKits::class);
    }
}
