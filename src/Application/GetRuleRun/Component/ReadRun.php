<?php

declare(strict_types=1);

namespace App\Application\GetRuleRun\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadRun
{
    private const array STEP = [
        'stepId', 'kind', 'status', 'inputs', 'result', 'error', 'attempts', 'startedAt', 'finishedAt',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $run = RuleAnswer::runs()->one($this->gateway->execute('GetRuleRun', $input->data), 'automationRun');
        if ($run instanceof Problem) {
            return $run;
        }
        $steps = is_array($run['steps'] ?? null) ? $run['steps'] : [];

        return new Reply([
            'run' => RuleRows::run($run) + Fields::only($run, ['resumeAt', 'waitingFor', 'trigger']) + [
                'steps' => array_map(
                    static fn(array $step): array => Fields::only($step, self::STEP),
                    array_values(array_filter($steps, is_array(...))),
                ),
            ],
        ]);
    }
}
