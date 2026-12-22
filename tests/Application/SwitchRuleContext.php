<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SwitchRule\SwitchRule;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SwitchRuleContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('/^the owner turns the rule "([^"]+)" (on|off)$/')]
    public function turns(string $rule, string $way): void
    {
        $this->run(['ruleId' => $rule, 'on' => $way === 'on']);
    }

    #[When('/^the owner turns a rule with (.+)$/')]
    public function turnsWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no rule' => ['on' => true],
            'no direction' => ['ruleId' => 'rule-1'],
            'a text as on' => ['ruleId' => 'rule-1', 'on' => 'off'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('/^the automations service was asked to turn "([^"]+)" (on|off), and nothing else$/')]
    public function asked(string $rule, string $way): void
    {
        Assert::eq($this->gateway->calls, [[$way === 'on' ? 'SwitchRule' : 'SwitchRuleOff', ['id' => $rule]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SwitchRule::class, new Input($input));
    }
}
