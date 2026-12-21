<?php

declare(strict_types=1);

namespace App\Application\SnoozeReminder;

use App\Application\Shared\SaveReminder;
use App\Application\SnoozeReminder\Component\CheckSnooze;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class SnoozeReminder
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Snooze reminder')
            ->pipe(CheckSnooze::class)
            ->pipe(SaveReminder::class);
    }
}
