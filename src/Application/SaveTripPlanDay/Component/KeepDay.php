<?php

declare(strict_types=1);

namespace App\Application\SaveTripPlanDay\Component;

use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The day saved, in short, with the version for the next change. */
final readonly class KeepDay
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        /** @var array{number: int, version: int} $day */
        $day = $input->data['input'];
        $changed = PlanAnswer::changedDay(
            $this->gateway->execute('SaveTripPlanDay', $input->data),
            'saveTripPlanDay',
            $day['number'],
        );

        // nothing was made elsewhere for a day that had no plan
        return $changed instanceof Problem
            ? $changed
            : new Reply($changed + ['notice' => $day['version'] === 0 ? null : PlanAnswer::MAY_NOT_FIT]);
    }
}
