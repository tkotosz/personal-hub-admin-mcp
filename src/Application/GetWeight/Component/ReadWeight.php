<?php

declare(strict_types=1);

namespace App\Application\GetWeight\Component;

use App\Application\Shared\Fields;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The latest weigh-in of the time asked for, its course, and how fresh both are. */
final readonly class ReadWeight
{
    public const array WEIGH_IN = [
        'measuredAt', 'day', 'weightKilograms', 'bmi', 'bodyFatPercent', 'bodyWaterPercent', 'muscleMassKilograms',
        'boneMassKilograms',
    ];
    public const array POINT = [
        'startsOn', 'count', 'averageKilograms', 'lowestKilograms', 'highestKilograms', 'bodyFatPercent',
        'muscleMassKilograms',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('GetWeight', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $weighIns = $answer->data['weighIns'] ?? null;
        $nodes = is_array($weighIns) ? $weighIns['nodes'] ?? null : null;
        $count = is_array($weighIns) ? $weighIns['totalCount'] ?? null : null;
        $trend = $answer->data['weightTrend'] ?? null;
        $status = $answer->data['healthStatus'] ?? null;
        if (!is_array($nodes) || !is_int($count) || !is_array($trend) || !is_array($status)) {
            return new Problem('unavailable', 'The health service gave no usable answer. Try again shortly.');
        }
        $latest = $nodes[0] ?? null;
        $problem = $status['problem'] ?? null;

        return new Reply([
            'latest' => is_array($latest) ? Fields::only($latest, self::WEIGH_IN) : null,
            'weighIns' => $count,
            'by' => $input->data['by'],
            'trend' => array_map(
                static fn (array $point): array => Fields::only($point, self::POINT),
                array_values(array_filter($trend, is_array(...))),
            ),
            'readFromGarminAt' => $status['lastSuccessAt'] ?? null,
            'syncProblem' => is_array($problem) ? Fields::only($problem, ['message', 'whatToDo']) : null,
        ]);
    }
}
