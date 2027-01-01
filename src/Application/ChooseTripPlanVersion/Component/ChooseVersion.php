<?php

declare(strict_types=1);

namespace App\Application\ChooseTripPlanVersion\Component;

use App\Application\Shared\Trips\PlanAnswer;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** Every day that has versions, in short: choosing one may choose others on other days. */
final readonly class ChooseVersion
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $plan = PlanAnswer::trips()->changed(
            $this->gateway->execute('ChooseTripPlanVersion', $input->data),
            'choosePlanVersion',
            'plan',
        );
        if ($plan instanceof Problem) {
            return $plan;
        }

        if (!is_array($plan['trip'] ?? null)) {
            return PlanAnswer::trips()->uncertain();
        }

        return new Reply([
            'trip' => PlanRows::trip($plan['trip']),
            'days' => array_values(array_filter(
                PlanRows::days($plan),
                static fn(array $day): bool => $day['versions'] !== [],
            )),
            'notice' => PlanAnswer::MAY_NOT_FIT,
        ]);
    }
}
