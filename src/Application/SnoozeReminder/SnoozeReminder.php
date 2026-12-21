<?php
declare(strict_types=1);

namespace App\Application\SnoozeReminder;

use App\Application\SnoozeReminder\Component\Run;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\Pipeline;

final readonly class SnoozeReminder
{
    /** @return Pipeline<Input, Reply, Problem|\Turnout\Pipeline\BrokenPipe> */
    public function __invoke(): Pipeline { return Pipeline::for(Input::class, 'Snooze reminder')->pipe(Run::class); }
}
