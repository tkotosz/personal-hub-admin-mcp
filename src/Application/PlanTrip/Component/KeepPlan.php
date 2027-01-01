<?php

declare(strict_types=1);

namespace App\Application\PlanTrip\Component;

use App\Application\PlanTrip\Data\KeptTrip;
use App\Application\Shared\Trips\PlanAnswer;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

/** What is given of its plan. When that is refused, the problem says what of the trip was saved before. */
final readonly class KeepPlan
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(KeptTrip $kept): Reply|Problem
    {
        if ($kept->plan === []) {
            return self::reply($kept->trip ?? [], null, $kept->notice);
        }
        $plan = PlanAnswer::trips()->changed(
            $this->gateway->execute('PlanTrip', ['input' => ['tripId' => $kept->tripId] + $kept->plan]),
            'changeTripPlan',
            'plan',
        );
        if ($plan instanceof Problem) {
            return $kept->done === ''
                ? $plan
                : new Problem($plan->kind, $kept->done . 'Of the plan: ' . lcfirst($plan->message));
        }

        return is_array($plan['trip'] ?? null) && is_array($plan['head'] ?? null)
            ? self::reply($plan['trip'], PlanRows::head($plan['head']), $kept->notice)
            : PlanAnswer::trips()->uncertain();
    }

    /**
     * @param array<mixed> $trip
     * @param array<mixed>|null $plan
     */
    private static function reply(array $trip, ?array $plan, ?string $notice): Reply
    {
        return new Reply(['trip' => PlanRows::trip($trip), 'plan' => $plan, 'notice' => $notice]);
    }
}
