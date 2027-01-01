<?php

declare(strict_types=1);

namespace App\Application\DrawTripPlanDay\Component;

use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The day with its new way: how far it is and how much it climbs, in short. */
final readonly class DrawWay
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        /** @var array{number: int} $day */
        $day = $input->data['input'];
        $changed = PlanAnswer::changedDay(
            $this->gateway->execute('DrawTripPlanDay', $input->data),
            'drawTripPlanDay',
            $day['number'],
        );

        return $changed instanceof Problem ? $changed : new Reply($changed);
    }
}
