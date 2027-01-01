<?php

declare(strict_types=1);

namespace App\Application\TickTripTodo;

use App\Application\TickTripTodo\Component\CheckTodo;
use App\Application\TickTripTodo\Component\TickTodo;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A to-do of a plan that is done, or not after all. */
final readonly class TickTripTodo
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Tick trip to-do')
            ->pipe(CheckTodo::class)
            ->pipe(TickTodo::class);
    }
}
