<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListRuleParts\ListRuleParts;
use App\Domain\Input;
use App\Domain\Reply;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListRulePartsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
    ) {
    }

    #[When('the owner asks what a rule can be built from')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the owner asks what :service offers a rule')]
    public function asksOf(string $service): void
    {
        $this->run(['service' => $service]);
    }

    #[When('the owner asks for the actions :one and :other in full')]
    public function asksInFull(string $one, string $other): void
    {
        $this->run(['actions' => [$one, $other]]);
    }

    #[When('/^the owner asks for actions with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->run(['actions' => match ($problem) {
            'no names' => [],
            'one name, not a list' => 'media_add',
            'a number as a name' => ['media_add', 1],
            '21 names' => array_fill(0, 21, 'media_add'),
            default => throw new RuntimeException("Unknown problem $problem"),
        }]);
    }

    #[Then('the events and the 3 actions are listed briefly, :name as the owner\'s only')]
    public function listed(string $name): void
    {
        Assert::eq($this->last->value, new Reply([
            'events' => ['sync.item.received', 'files.*.created'],
            'actions' => [
                ['name' => $name, 'service' => 'mail', 'writes' => true, 'ownerOnly' => true],
                ['name' => 'mail_find', 'service' => 'mail', 'writes' => false, 'ownerOnly' => false],
                ['name' => 'media_add', 'service' => 'media', 'writes' => true, 'ownerOnly' => false],
            ],
        ]));
    }

    #[Then('only the action :name is listed')]
    public function listedOnly(string $name): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::eq($this->last->value->data['actions'], [
            ['name' => $name, 'service' => 'media', 'writes' => true, 'ownerOnly' => false],
        ]);
    }

    #[Then('both are given with what they do and take, in that order, without the events')]
    public function givenInFull(): void
    {
        [$send, , $add] = RulesContext::ACTIONS;
        unset($send['destructive'], $add['destructive']);
        Assert::eq($this->last->value, new Reply([
            'events' => null,
            'actions' => [$send + ['ownerOnly' => true], $add + ['ownerOnly' => false]],
        ]));
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListRuleParts::class, new Input($input));
    }
}
