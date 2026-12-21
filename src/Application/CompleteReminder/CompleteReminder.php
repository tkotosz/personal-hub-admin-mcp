<?php
declare(strict_types=1);

namespace App\Application\CompleteReminder;

use App\Application\CompleteReminder\Component\Run;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\Pipeline;

final readonly class CompleteReminder
{
    /** @return Pipeline<Input, Reply, Problem|\Turnout\Pipeline\BrokenPipe> */
    public function __invoke(): Pipeline { return Pipeline::for(Input::class, 'Complete reminder')->pipe(Run::class); }
}
