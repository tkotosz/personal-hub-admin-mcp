<?php

declare(strict_types=1);

namespace App\Application\DryRunProposal;

use App\Application\DryRunProposal\Component\CheckProposal;
use App\Application\DryRunProposal\Component\TryProposal;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class DryRunProposal
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Dry run proposal')
            ->pipe(CheckProposal::class)
            ->pipe(TryProposal::class);
    }
}
