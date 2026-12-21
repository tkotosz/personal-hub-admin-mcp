<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Component;

use App\Application\ChangeMemory\Data\Plan;
use App\Application\Shared\RunSteps;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ApplyChanges
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(Plan $plan): Reply|Problem
    {
        $done = $this->steps->all($plan->steps);

        return $done instanceof Problem ? $done : $done->reply($plan->memory);
    }
}
