<?php

declare(strict_types=1);

namespace App\Application\PlanTrip;

use App\Application\PlanTrip\Component\KeepPlan;
use App\Application\PlanTrip\Component\KeepTrip;
use App\Application\PlanTrip\Component\PreparePlan;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A trip made, or one changed, with its plan as a whole. */
final readonly class PlanTrip
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Plan trip')
            ->pipe(PreparePlan::class)
            ->pipe(KeepTrip::class)
            ->pipe(KeepPlan::class);
    }
}
