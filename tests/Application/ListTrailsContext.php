<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListTrails\ListTrails;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListTrailsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the owner has two trails and a trip')]
    public function hasTwo(): void
    {
        $this->lists([TrailReplies::river(), TrailReplies::TRIP, TrailReplies::hills()]);
    }

    #[Given('the owner has only a trip')]
    public function hasNone(): void
    {
        $this->lists([TrailReplies::TRIP]);
    }

    #[Given('the trips service gives no list of adventures')]
    public function noList(): void
    {
        $this->lists(null);
    }

    #[Given('the owner has the trail :id')]
    public function hasOne(string $id): void
    {
        $this->gateway->answers['ListTrails'] = new Reply(['trail' => ['id' => $id] + TrailReplies::whole()]);
    }

    #[Given('there is no such trail')]
    public function hasNoSuch(): void
    {
        $this->gateway->answers['ListTrails'] = new Reply(['trail' => null]);
    }

    #[When('the owner asks for their trails')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the owner opens the trail :id')]
    public function opens(string $id): void
    {
        $this->run(['trailId' => $id]);
    }

    #[Then('the trails are listed with how far they are done and where to see them')]
    public function areListed(): void
    {
        Assert::eq($this->last->value, new Reply([
            'trails' => [TrailReplies::riverShown(), TrailReplies::hillsShown()], 'trail' => null,
        ]));
    }

    #[Then('no trail is listed')]
    public function noneListed(): void
    {
        Assert::eq($this->last->value, new Reply(['trails' => [], 'trail' => null]));
    }

    #[Then('the trail is shown with its stages and what is planned on it')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(['trails' => null, 'trail' => TrailReplies::wholeShown()]));
    }

    #[Then('the trails were asked for in short')]
    public function askedInShort(): void
    {
        Assert::same($this->gateway->calls, [['ListTrails', ['id' => '', 'whole' => false]]]);
    }

    #[Then('the trail :id was asked for whole')]
    public function askedWhole(string $id): void
    {
        Assert::same($this->gateway->calls, [['ListTrails', ['id' => $id, 'whole' => true]]]);
    }

    /** @param list<array<string, mixed>>|null $adventures */
    private function lists(?array $adventures): void
    {
        $this->gateway->answers['ListTrails'] = new Reply(['adventures' => $adventures]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListTrails::class, new Input($input));
    }
}
