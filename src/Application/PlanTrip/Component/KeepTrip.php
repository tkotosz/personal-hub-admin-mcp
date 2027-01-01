<?php

declare(strict_types=1);

namespace App\Application\PlanTrip\Component;

use App\Application\PlanTrip\Data\KeptTrip;
use App\Application\PlanTrip\Data\PlannedTrip;
use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Gateway;
use App\Domain\Problem;

/** The trip itself, made or changed first: its plan is part of it. */
final readonly class KeepTrip
{
    /** A change of these moves what was made for the trip elsewhere. */
    private const array DATES = ['from' => true, 'to' => true, 'timeZone' => true, 'daysOff' => true,
        'workDays' => true];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(PlannedTrip $planned): KeptTrip|Problem
    {
        if ($planned->tripId === null) {
            return $this->make($planned);
        }
        $moves = array_intersect_key($planned->trip + $planned->plan, self::DATES) !== [];
        $notice = $moves ? PlanAnswer::MAY_NOT_FIT : null;
        if ($planned->trip === []) {
            return new KeptTrip($planned->tripId, null, '', $planned->plan, $notice);
        }
        $trip = PlanAnswer::trips()->changed(
            $this->gateway->execute('ChangeTrip', ['input' => ['id' => $planned->tripId] + $planned->trip]),
            'changeTrip',
            'trip',
        );

        return $trip instanceof Problem ? $trip : new KeptTrip(
            $planned->tripId,
            $trip,
            'What was given of the name, the dates and the time zone is saved. ',
            $planned->plan,
            $notice,
        );
    }

    private function make(PlannedTrip $planned): KeptTrip|Problem
    {
        $trip = PlanAnswer::trips()->changed(
            $this->gateway->execute('CreateTrip', ['input' => $planned->trip]),
            'createTrip',
            'trip',
        );
        if ($trip instanceof Problem) {
            return $trip;
        }
        $id = $trip['id'] ?? null;

        return is_string($id) ? new KeptTrip(
            $id,
            $trip,
            "The trip was made, its tripId is $id: give the rest again with it, and do not make the trip again. ",
            $planned->plan,
            null,
        ) : PlanAnswer::trips()->uncertain();
    }
}
