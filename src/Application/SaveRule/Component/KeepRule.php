<?php

declare(strict_types=1);

namespace App\Application\SaveRule\Component;

use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class KeepRule
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $fields = array_diff_key($input->data, ['ruleId' => 0]);
        [$operation, $field, $variables] = isset($input->data['ruleId'])
            ? ['ChangeRule', 'updateAutomationRule', ['id' => $input->data['ruleId']] + $fields]
            : ['SaveRule', 'createAutomationRule', $fields];
        $rule = RuleAnswer::saved($this->gateway->execute($operation, ['input' => $variables]), $field);

        return $rule instanceof Problem ? $rule : new Reply(['rule' => RuleRows::rule($rule)]);
    }
}
