<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\TryRule\TryRule;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class TryRuleContext implements Context
{
    private const array EVENT = ['type' => 'sync.item.received', 'data' => ['title' => 'New ferry']];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner tries a rule with an event, a made-up result and a moment')]
    public function triesWithEvent(): void
    {
        $this->run([
            'document' => RulesContext::DOCUMENT, 'event' => self::EVENT, 'results' => ['step-1' => ['id' => 'x']],
            'at' => '2027-01-15T09:00:00+01:00',
        ]);
    }

    #[When('the owner tries a rule with inputs')]
    public function triesByHand(): void
    {
        $this->run(['document' => RulesContext::DOCUMENT, 'inputs' => ['title' => 'Night Ferry']]);
    }

    #[When('the owner tries a rule that sends mail')]
    public function triesMail(): void
    {
        $this->run(['document' => [
            'trigger' => ['manual' => []], 'steps' => [['call' => 'mail_send', 'allowDestructive' => true]],
        ]]);
    }

    #[When('/^the owner tries a rule that has (.+)$/')]
    public function triesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no document' => ['document' => null],
            'no steps' => ['document' => ['steps' => []] + RulesContext::DOCUMENT],
            'a list as event' => ['event' => ['sync.item.received']],
            'a text as inputs' => ['inputs' => 'Night Ferry'],
            'a list of results' => ['results' => ['x']],
            'only a month' => ['at' => '2027-01'],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['document' => RulesContext::DOCUMENT]);
    }

    #[Then('what each step would do is shown')]
    public function shown(): void
    {
        Assert::eq($this->last->value, new Reply(['nextStarts' => [], 'steps' => [
            ['id' => 'step-1', 'status' => 'WOULD_RUN', 'arguments' => ['title' => 'New ferry'], 'missing' => []],
        ]]));
    }

    #[Then('the automations service was asked to try exactly that')]
    public function askedForThat(): void
    {
        Assert::eq($this->gateway->calls, [['TryRule', [
            'document' => RulesContext::DOCUMENT, 'event' => self::EVENT, 'results' => ['step-1' => ['id' => 'x']],
            'time' => '2027-01-15T08:00:00.000Z',
        ]]]);
    }

    #[Then('the automations service was asked to try it with those inputs')]
    public function askedWithInputs(): void
    {
        Assert::eq($this->gateway->calls, [
            ['TryRule', ['document' => RulesContext::DOCUMENT, 'inputs' => ['title' => 'Night Ferry']]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(TryRule::class, new Input($input));
    }
}
