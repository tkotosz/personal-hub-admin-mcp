<?php

declare(strict_types=1);

namespace App\Application\TryRule\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Rules\RuleAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class Simulate
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('TryRule', $input->data);
        if ($result instanceof Problem) {
            return $result;
        }
        $preview = $result->data['dryRunAutomationRule'] ?? null;
        if (!is_array($preview) || !is_array($preview['times'] ?? null) || !is_array($preview['decisions'] ?? null)) {
            return RuleAnswer::rules()->unavailable();
        }

        return RuleAnswer::wrongInDocument($preview['userErrors'] ?? null) ?? new Reply([
            'nextStarts' => $preview['times'],
            'steps' => array_map(
                static fn(array $step): array => Fields::only($step, ['id', 'status', 'arguments', 'missing']),
                array_values(array_filter($preview['decisions'], is_array(...))),
            ),
        ]);
    }
}
