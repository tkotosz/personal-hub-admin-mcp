<?php
declare(strict_types=1);

namespace App\Application\GetAgenda;

use App\Application\GetAgenda\Component\Run;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\Pipeline;

final readonly class GetAgenda
{
    /** @return Pipeline<Input, Reply, Problem|\Turnout\Pipeline\BrokenPipe> */
    public function __invoke(): Pipeline { return Pipeline::for(Input::class, 'Get agenda')->pipe(Run::class); }
}
