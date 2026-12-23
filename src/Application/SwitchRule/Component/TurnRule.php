<?php

declare(strict_types=1);

namespace App\Application\SwitchRule\Component;

use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class TurnRule
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        [$operation, $field] = $input->data['on'] === true
            ? ['SwitchRule', 'enableAutomationRule']
            : ['SwitchRuleOff', 'disableAutomationRule'];
        $rule = RuleAnswer::saved($this->gateway->execute($operation, ['id' => $input->data['ruleId']]), $field);

        return $rule instanceof Problem ? $rule : new Reply(['rule' => RuleRows::rule($rule)]);
    }
}
