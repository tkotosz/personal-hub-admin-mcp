<?php

declare(strict_types=1);

namespace App\Application\CompleteReminder;

use App\Application\CompleteReminder\Component\ChooseOccurrence;
use App\Application\Shared\SaveReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class CompleteReminder
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Complete reminder')
            ->pipe(ChooseOccurrence::class)
            ->pipe(SaveReminder::class);
    }
}
