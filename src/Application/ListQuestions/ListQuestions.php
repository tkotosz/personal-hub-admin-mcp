<?php

declare(strict_types=1);

namespace App\Application\ListQuestions;

use App\Application\ListQuestions\Component\CheckPage;
use App\Application\ListQuestions\Component\ReadQuestions;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The questions this agent asked, with how they were answered. */
final readonly class ListQuestions
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List questions')
            ->pipe(CheckPage::class)
            ->pipe(ReadQuestions::class);
    }
}
