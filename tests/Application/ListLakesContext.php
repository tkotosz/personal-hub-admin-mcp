<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListLakes\ListLakes;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListLakesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the owner has two lakes, one of them still to ride')]
    public function hasTwo(): void
    {
        $this->gateway->answers['ListLakes'] = new Reply(['lakes' => LakeReplies::listed()]);
    }

    #[Given('no lake is on the list')]
    public function hasNone(): void
    {
        $this->gateway->answers['ListLakes'] = new Reply(['lakes' => ['lakes' => []] + LakeReplies::listed()]);
    }

    #[Given('the trips service gives no list of lakes')]
    public function noList(): void
    {
        $this->gateway->answers['ListLakes'] = new Reply(['lakes' => null]);
    }

    #[Given('the owner has the lake :id')]
    public function hasOne(string $id): void
    {
        $this->gateway->answers['ListLakes'] = new Reply(['lake' => ['id' => $id] + LakeReplies::whole()]);
    }

    #[Given('there is no such lake')]
    public function hasNoSuch(): void
    {
        $this->gateway->answers['ListLakes'] = new Reply(['lake' => null]);
    }

    #[When('the owner asks for their lakes')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the owner opens the lake :id')]
    public function opens(string $id): void
    {
        $this->run(['lakeId' => $id]);
    }

    #[Then('the lakes are listed with how often they were ridden around and where to see them')]
    public function areListed(): void
    {
        Assert::eq($this->last->value, new Reply(['list' => LakeReplies::listedShown(), 'lake' => null]));
    }

    #[Then('an empty list is shown')]
    public function noneListed(): void
    {
        Assert::eq($this->last->value, new Reply([
            'list' => ['lakes' => []] + LakeReplies::listedShown(), 'lake' => null,
        ]));
    }

    #[Then('the lake is shown with its laps and those left out')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(['list' => null, 'lake' => LakeReplies::wholeShown()]));
    }

    #[Then('the lakes were asked for in short')]
    public function askedInShort(): void
    {
        Assert::same($this->gateway->calls, [['ListLakes', ['id' => '', 'whole' => false]]]);
    }

    #[Then('the lake :id was asked for whole')]
    public function askedWhole(string $id): void
    {
        Assert::same($this->gateway->calls, [['ListLakes', ['id' => $id, 'whole' => true]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListLakes::class, new Input($input));
    }
}
