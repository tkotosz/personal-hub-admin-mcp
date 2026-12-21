<?php
declare(strict_types=1);

namespace App\Application\SetReminder;

use App\Application\SetReminder\Component\Run;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\Pipeline;

final readonly class SetReminder
{
    /** @return Pipeline<Input, Reply, Problem|\Turnout\Pipeline\BrokenPipe> */
    public function __invoke(): Pipeline { return Pipeline::for(Input::class, 'Set reminder')->pipe(Run::class); }
}
