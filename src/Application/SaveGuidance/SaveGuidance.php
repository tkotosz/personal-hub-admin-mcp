<?php

declare(strict_types=1);

namespace App\Application\SaveGuidance;

use App\Application\SaveGuidance\Component\SaveForApproval;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A core memory or a skill saved in one change, waiting for the owner to approve it. */
final readonly class SaveGuidance
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save guidance')
            ->pipe(SaveForApproval::class);
    }
}
