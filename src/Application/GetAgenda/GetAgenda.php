<?php

declare(strict_types=1);

namespace App\Application\GetAgenda;

use App\Application\GetAgenda\Component\ListOccurrences;
use App\Application\GetAgenda\Component\ReadAgenda;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetAgenda
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get agenda')
            ->pipe(ListOccurrences::class)
            ->pipe(ReadAgenda::class);
    }
}
