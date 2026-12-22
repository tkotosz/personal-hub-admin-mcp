<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetRuleRun\GetRuleRun;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetRuleRunContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner opens the run :run')]
    public function opens(string $run): void
    {
        $this->run(['runId' => $run]);
    }

    #[When('the owner opens a run without naming it')]
    public function opensNone(): void
    {
        $this->run([]);
    }

    #[Then('the run is shown with what started it and its 2 steps, the second with what went wrong')]
    public function shown(): void
    {
        $step = ['inputs' => [], 'startedAt' => null, 'finishedAt' => null];
        Assert::eq($this->last->value, new Reply(['run' => RulesContext::RUN + [
            'adminPath' => '/automations?run=run-1', 'resumeAt' => null, 'waitingFor' => null,
            'trigger' => ['type' => 'sync.item.received'],
            'steps' => [
                $step + [
                    'stepId' => 'check', 'kind' => 'check', 'status' => 'SUCCEEDED', 'result' => true,
                    'error' => null, 'attempts' => 1,
                ],
                $step + [
                    'stepId' => 'add', 'kind' => 'call', 'status' => 'FAILED', 'result' => null,
                    'error' => 'The library is closed.', 'attempts' => 3,
                ],
            ],
        ]]));
    }

    #[Then('the automations service was asked for the run :run')]
    public function asked(string $run): void
    {
        Assert::eq($this->gateway->calls, [['GetRuleRun', ['id' => $run]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetRuleRun::class, new Input($input));
    }
}
