<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\RemoveFilterRule\RemoveFilterRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class RemoveFilterRuleContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain removes the rule')]
    public function removes(): void
    {
        $this->gateway->answers['RemoveFilterRule'] = BrainReplies::done('removeBrainFilterRule', 'a-10', [
            'rule' => ['id' => 'r-1', 'keep' => false], 'settled' => 0,
        ]);
    }

    #[Given('Brain does not know the rule')]
    public function unknown(): void
    {
        $this->gateway->answers['RemoveFilterRule'] = BrainReplies::refused(
            'removeBrainFilterRule',
            'NOT_FOUND',
            'There is no filter rule r-1.'
        );
    }

    #[Given('Brain could not confirm the removal')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['RemoveFilterRule'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[Given('Brain removes the rule without its action')]
    public function incomplete(): void
    {
        $this->gateway->answers['RemoveFilterRule'] = BrainReplies::done(
            'removeBrainFilterRule',
            null,
            ['rule' => ['id' => 'r-1']]
        );
    }

    #[When('I remove the rule')]
    public function remove(): void
    {
        $this->run('r-1');
    }

    #[When('I remove the filter rule :id')]
    public function removeById(string $id): void
    {
        $this->run($id);
    }

    #[Then('I see the rule removed with the action of its removal')]
    public function seeRemoved(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, ['rule' => ['id' => 'r-1', 'keep' => false], 'actionId' => 'a-10', 'settled' => 0]);
        Assert::same($this->gateway->variables, ['input' => ['id' => 'r-1']]);
    }

    #[Then('the removal is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no removal')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    private function run(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(RemoveFilterRule::class, new Input(['id' => $id]));
    }
}
