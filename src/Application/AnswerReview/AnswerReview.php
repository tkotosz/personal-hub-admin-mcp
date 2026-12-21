<?php

declare(strict_types=1);

namespace App\Application\AnswerReview;

use App\Application\AnswerReview\Component\AnswerProposal;
use App\Application\AnswerReview\Component\CheckAnswer;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class AnswerReview
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Answer review')
            ->pipe(CheckAnswer::class)
            ->pipe(AnswerProposal::class);
    }
}
