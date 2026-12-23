<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListRules\ListRules;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListRulesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner asks for their rules')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the owner asks for the :count rules after :cursor')]
    public function asksFurther(int $count, string $cursor): void
    {
        $this->run(['first' => $count, 'after' => $cursor]);
    }

    #[When('the owner asks for a page of :count rules')]
    public function asksForPage(int $count): void
    {
        $this->run(['first' => $count]);
    }

    #[Then('the rule :name is listed with where to see it, one of 7, and where the next page starts')]
    public function listed(string $name): void
    {
        Assert::eq($this->last->value, new Reply([
            'rules' => [['name' => $name] + RulesContext::RULE + ['adminPath' => '/automations?rule=rule-1']],
            'totalCount' => 7,
            'nextCursor' => 'cursor-2',
        ]));
    }

    #[Then('the automations service was asked for the first 50 rules')]
    public function askedForFirst(): void
    {
        Assert::eq($this->gateway->calls, [['ListRules', ['first' => 50]]]);
    }

    #[Then('the automations service was asked for the first :count rules after :cursor')]
    public function askedForMore(int $count, string $cursor): void
    {
        Assert::eq($this->gateway->calls, [['ListRules', ['first' => $count, 'after' => $cursor]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListRules::class, new Input($input));
    }
}
