<?php

declare(strict_types=1);

namespace App\Application\GetRule\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadRule
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $rule = RuleAnswer::rules()->one($this->gateway->execute('GetRule', $input->data), 'automationRule');

        return $rule instanceof Problem ? $rule : new Reply([
            'rule' => RuleRows::rule($rule) + Fields::only($rule, ['notifyOnFailure', 'document']),
            'latestRuns' => RuleRows::runs($rule['runs'] ?? null),
        ]);
    }
}
