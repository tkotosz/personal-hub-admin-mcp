<?php

declare(strict_types=1);

namespace App\Application\GetHubStatus;

use App\Application\GetHubStatus\Component\AskEverything;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** How the hub is: what fails, what needs the owner, what each outside source did last. */
final readonly class GetHubStatus
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get hub status')
            ->pipe(AskEverything::class);
    }
}
