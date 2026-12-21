<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddFilterRule\AddFilterRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class AddFilterRuleContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain accepts the rule and settles :count held proposals')]
    public function accepts(string $count): void
    {
        $this->gateway->answers['AddFilterRule'] = BrainReplies::done('addBrainFilterRule', 'a-9', [
            'rule' => ['id' => 'r-1', 'service' => 'gmail', 'kind' => 'MAIL', 'sender' => 'news@example.com',
            'subject' => null,
                'keep' => false, 'reason' => 'newsletter', 'madeBy' => 'CLAUDE',
                'madeAt' => '2026-12-21T09:00:00.000Z'],
            'settled' => (int)$count,
        ]);
    }

    #[Given('Brain refuses the rule as invalid')]
    public function refuses(): void
    {
        $this->gateway->answers['AddFilterRule'] = BrainReplies::refused(
            'addBrainFilterRule',
            'INVALID_VALUE',
            'sender is not an address.'
        );
    }

    #[Given('Brain could not confirm the rule')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['AddFilterRule'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[Given('Brain saves a rule but does not say how many it settled')]
    public function incomplete(): void
    {
        $this->gateway->answers['AddFilterRule'] = BrainReplies::done(
            'addBrainFilterRule',
            'a-9',
            ['rule' => ['id' => 'r-1']]
        );
    }

    #[When('I add a rule forgetting the mail of the sender :sender because :reason')]
    public function add(string $sender, string $reason): void
    {
        $this->run([
            'service' => 'gmail', 'kind' => 'MAIL', 'sender' => $sender, 'subject' => null, 'keep' => false,
            'reason' => $reason,
        ]);
    }

    #[When('I add a rule with :problem')]
    public function invalid(string $problem): void
    {
        $valid = ['service' => 'gmail', 'kind' => 'MAIL', 'keep' => false, 'reason' => 'newsletter'];
        $this->run(match ($problem) {
            'no reason' => array_diff_key($valid, ['reason' => 1]),
            'a reason that is long' => ['reason' => str_repeat('x', 201)] + $valid,
            'a kind nobody knows' => ['kind' => 'GADGET'] + $valid,
            'no decision' => array_diff_key($valid, ['keep' => 1]),
            'a service with capitals' => ['service' => 'Gmail'] + $valid,
            'an empty sender' => $valid + ['sender' => ''],
            'an empty subject' => $valid + ['subject' => ' '],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I see the rule saved with its action and that :count held proposals were settled')]
    public function seeRule(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same(BrainReplies::at($result, 'rule', 'id'), 'r-1');
        Assert::same($result->data['actionId'], 'a-9');
        Assert::same($result->data['settled'], (int)$count);
    }

    #[Then('Brain was given the rule as written')]
    public function given(): void
    {
        Assert::same($this->gateway->variables, ['input' => [
            'service' => 'gmail', 'kind' => 'MAIL', 'keep' => false, 'reason' => 'newsletter',
            'sender' => 'news@example.com',
        ]]);
    }

    #[Then('the rule is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no rule')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(AddFilterRule::class, new Input($input));
    }
}
