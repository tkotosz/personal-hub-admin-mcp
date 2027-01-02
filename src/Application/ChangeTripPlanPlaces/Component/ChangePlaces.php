<?php

declare(strict_types=1);

namespace App\Application\ChangeTripPlanPlaces\Component;

use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The day drawn again from its changed file, in short, with the version for the next change. */
final readonly class ChangePlaces
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        /** @var array{number: int} $day */
        $day = $input->data['input'];
        $changed = PlanAnswer::changedDay(
            $this->gateway->execute('ChangeTripPlanPlaces', $input->data),
            'changeTripPlanPlaces',
            $day['number'],
        );

        return $changed instanceof Problem ? $changed : new Reply($changed);
    }
}
