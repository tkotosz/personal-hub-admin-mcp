<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetRule\GetRule;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetRuleContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner opens the rule :rule')]
    public function opens(string $rule): void
    {
        $this->run(['ruleId' => $rule]);
    }

    #[When('the owner opens a rule without naming it')]
    public function opensNone(): void
    {
        $this->run([]);
    }

    #[Then('the whole rule :name is shown with its latest run')]
    public function shown(string $name): void
    {
        Assert::eq($this->last->value, new Reply([
            'rule' => ['name' => $name] + RulesContext::RULE + [
                'adminPath' => '/automations?rule=rule-1', 'notifyOnFailure' => true,
                'document' => RulesContext::DOCUMENT,
            ],
            'latestRuns' => [RulesContext::RUN + ['adminPath' => '/automations?run=run-1']],
        ]));
    }

    #[Then('the automations service was asked for the rule :rule')]
    public function asked(string $rule): void
    {
        Assert::eq($this->gateway->calls, [['GetRule', ['id' => $rule]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetRule::class, new Input($input));
    }
}
