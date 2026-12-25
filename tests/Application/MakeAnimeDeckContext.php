<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MakeAnimeDeck\MakeAnimeDeck;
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

final readonly class MakeAnimeDeckContext implements Context
{
    private const array OF_A_VIDEO = [
        'name' => 'Top 4 of winter 2027',
        'source' => 'https://video.example/watch?v=top4',
        'malIds' => ['900001', '900002', '900003', '900004'],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the anime service makes a deck')]
    public function makes(): void
    {
        $this->answer(AnimeReplies::DECK, AnimeReplies::TO_DECIDE);
    }

    #[Given('the anime service has nothing left to decide')]
    public function hasNothingLeft(): void
    {
        $this->answer(null, []);
    }

    #[Given('the anime service does not confirm the deck')]
    public function doesNotConfirm(): void
    {
        $this->gateway->answers['MakeAnimeDeck'] = new Problem('uncertain', 'No answer came.');
    }

    #[When('the agent makes a deck of a video\'s anime')]
    public function makesOfVideo(): void
    {
        $this->make(self::OF_A_VIDEO);
    }

    #[When('the agent makes a deck without a source')]
    public function makesWithoutSource(): void
    {
        $this->make(array_diff_key(self::OF_A_VIDEO, ['source' => 0]));
    }

    #[When('/^the agent makes a deck with (.+)$/')]
    public function makesInvalid(string $problem): void
    {
        $this->make(match ($problem) {
            'no name' => ['name' => null],
            'a name that is too long' => ['name' => str_repeat('a', 101)],
            'a source that is no link' => ['source' => 'the video'],
            'no anime given' => ['malIds' => null],
            'an empty list' => ['malIds' => []],
            '51 anime' => ['malIds' => array_fill(0, 51, '900001')],
            default => ['malIds' => ['900001', 'Lantern Harbor']],
        } + self::OF_A_VIDEO);
    }

    #[Then('the deck is given with its link, what is to decide and what was left out')]
    public function deckGiven(): void
    {
        Assert::eq($this->last->value, new Reply([
            'deck' => AnimeReplies::DECK + ['adminPath' => '/anime?deck=deck%2F1'],
            'toDecide' => AnimeReplies::TO_DECIDE,
            ...AnimeReplies::LEFT_OUT,
        ]));
    }

    #[Then('there is no deck, only what was left out')]
    public function noDeck(): void
    {
        Assert::eq($this->last->value, new Reply(['deck' => null, 'toDecide' => [], ...AnimeReplies::LEFT_OUT]));
    }

    #[Then('the anime service was given the video\'s anime')]
    public function wasGivenVideo(): void
    {
        Assert::same($this->gateway->calls, [['MakeAnimeDeck', ['input' => self::OF_A_VIDEO]]]);
    }

    #[Then('the anime service was given no source')]
    public function wasGivenNoSource(): void
    {
        Assert::same($this->gateway->calls, [
            ['MakeAnimeDeck', ['input' => array_diff_key(self::OF_A_VIDEO, ['source' => 0])]],
        ]);
    }

    /**
     * @param array<string, mixed>|null $deck
     * @param list<array<string, string>> $toDecide
     */
    private function answer(?array $deck, array $toDecide): void
    {
        $this->gateway->answers['MakeAnimeDeck'] = new Reply(['makeAnimeDeck' => [
            'deck' => $deck, 'toDecide' => $toDecide, ...AnimeReplies::LEFT_OUT, 'userErrors' => [],
        ]]);
    }

    /** @param array<string, mixed> $input */
    private function make(array $input): void
    {
        $this->last->value = $this->pipelines->run(MakeAnimeDeck::class, new Input($input));
    }
}
