<?php

declare(strict_types=1);

namespace App\Application\CancelReminder;

use App\Application\CancelReminder\Component\ChooseReminder;
use App\Application\Shared\SaveReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A reminder ended for good, with every later time of a series. */
final readonly class CancelReminder
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Cancel reminder')
            ->pipe(ChooseReminder::class)
            ->pipe(SaveReminder::class);
    }
}
