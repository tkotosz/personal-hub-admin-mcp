<?php

declare(strict_types=1);

namespace App\Application\WithdrawQuestion;

use App\Application\WithdrawQuestion\Component\NameQuestion;
use App\Application\WithdrawQuestion\Component\TakeBack;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A question taken back, as it no longer matters. */
final readonly class WithdrawQuestion
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Withdraw question')
            ->pipe(NameQuestion::class)
            ->pipe(TakeBack::class);
    }
}
