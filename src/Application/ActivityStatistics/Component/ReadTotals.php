<?php

declare(strict_types=1);

namespace App\Application\ActivityStatistics\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadTotals
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('ActivityStatistics', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $totals = $answer->data['activityTotals'] ?? null;
        if (!is_array($totals)) {
            return new Problem('unavailable', 'Activity totals are unavailable. Try again shortly.');
        }
        return new Reply([
            'filters' => [
                'groupBy' => $input->data['groupBy'],
                'from' => $input->data['from'] ?? null,
                'to' => $input->data['to'] ?? null,
                'sport' => $input->data['sport'] ?? null,
            ],
            'units' => [
                'distance' => 'meters',
                'duration' => 'seconds',
                'elevationGain' => 'meters',
                'periodTimeZone' => 'UTC',
            ],
            'activityTotals' => $totals,
        ]);
    }
}
