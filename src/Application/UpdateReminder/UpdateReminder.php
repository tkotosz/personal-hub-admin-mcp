<?php

declare(strict_types=1);

namespace App\Application\UpdateReminder;

use App\Application\Shared\SaveReminder;
use App\Application\UpdateReminder\Component\ChangeDefinition;
use App\Application\UpdateReminder\Component\CheckChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An open reminder corrected: what is not mentioned stays as it is. */
final readonly class UpdateReminder
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Update reminder')
            ->pipe(CheckChanges::class)
            ->pipe(ChangeDefinition::class)
            ->pipe(SaveReminder::class);
    }
}
