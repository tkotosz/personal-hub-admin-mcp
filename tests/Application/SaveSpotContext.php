<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveSpot\SaveSpot;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveSpotContext implements Context
{
    private const array VIDEO = ['url' => 'https://video.example/watch?v=heron01', 'title' => 'Five hidden waterfalls'];
    private const array FALLS = [
        'name' => 'Heron Falls', 'kind' => 'WATERFALL', 'latitude' => 12.5, 'longitude' => -34.25,
    ];
    private const array FROM_A_VIDEO = self::FALLS + [
        'mapId' => 'way/900001', 'countryCode' => 'XA', 'note' => 'Swim below the falls.',
        'references' => [self::VIDEO],
    ];

    private const array RIDE = [
        'name' => 'Heron River ride', 'kind' => 'ROUTE', 'latitude' => 12.25, 'longitude' => -34.5,
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service saves the spot as :outcome')]
    public function saves(string $outcome): void
    {
        $this->answers(['outcome' => $outcome, 'spot' => SpotReplies::spot(), 'similar' => [], 'userErrors' => []]);
    }

    #[Given('the explore service finds a spot that is similar')]
    public function findsSimilar(): void
    {
        $this->answers([
            'outcome' => 'SIMILAR', 'spot' => null, 'similar' => [SpotReplies::spot()], 'userErrors' => [],
        ]);
    }

    #[Given('/^the explore service answers the save with (.+)$/')]
    public function answersWith(string $answer): void
    {
        $spot = ['spot' => SpotReplies::spot(), 'similar' => [], 'userErrors' => []];
        $this->answers(match ($answer) {
            'nothing' => null,
            'no spot' => ['outcome' => 'CREATED', 'spot' => null] + $spot,
            'an outcome nobody knows' => ['outcome' => 'POSTPONED'] + $spot,
            'a refusal without a reason' => ['outcome' => 'REFUSED', 'spot' => null] + $spot,
            default => throw new RuntimeException("Unknown answer $answer"),
        });
    }

    #[When('the agent saves Heron Falls with the video that showed it')]
    public function savesFromAVideo(): void
    {
        $this->run(self::FROM_A_VIDEO);
    }

    #[When('the agent saves Heron Falls with only a name, a kind and a position')]
    public function savesOnlyNamed(): void
    {
        $this->run(self::FALLS);
    }

    #[When('/^the agent saves Heron Falls (with a star|without one)$/')]
    public function savesWithAStar(string $how): void
    {
        $this->run(self::FALLS + ['isStarred' => $how === 'with a star']);
    }

    #[When('the agent saves a ride at its start')]
    public function savesARide(): void
    {
        $this->run(self::RIDE);
    }

    #[When('/^the agent saves Heron Falls, saying it is (.+)$/')]
    public function savesSaying(string $which): void
    {
        $this->run(self::which($which) + self::FALLS);
    }

    #[When('/^the agent saves a place with (.+)$/')]
    public function savesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => ['name' => null],
            'no kind' => ['kind' => null],
            'no latitude' => ['latitude' => null],
            'no longitude' => ['longitude' => null],
            'a name of 201 characters' => ['name' => str_repeat('é', 201)],
            'a kind nobody knows' => ['kind' => 'VOLCANO'],
            'a latitude of 90.1' => ['latitude' => 90.1],
            'a latitude of -90.1' => ['latitude' => -90.1],
            'a latitude in words' => ['latitude' => '12.5'],
            'a longitude of 180.1' => ['longitude' => 180.1],
            'an unknown sort of map id' => ['mapId' => 'area/900001'],
            'a map id with more after it' => ['mapId' => "way/900001\n"],
            'a map id with more before it' => ['mapId' => 'highway/900001'],
            'a number as the map id' => ['mapId' => 900001],
            'a country by its name' => ['countryCode' => 'Norland'],
            'a note of 2001 characters' => ['note' => str_repeat('é', 2001)],
            '21 links' => ['references' => array_fill(0, 21, self::VIDEO)],
            'a link that goes nowhere' => ['references' => [self::VIDEO, ['url' => 'heron-falls']]],
            'a link of 2001 characters' => ['references' => [['url' => self::longLink(2001)]]],
            'a title without a link' => ['references' => [['title' => 'Five hidden waterfalls']]],
            'a text for a link' => ['references' => [self::VIDEO['url']]],
            'a link\'s title of 301 characters' => ['references' => [['title' => str_repeat('é', 301)] + self::VIDEO]],
            'a word for the star' => ['isStarred' => 'yes'],
            'a word for another one' => ['isAnother' => 'yes'],
            'a spot it is, and another one' => ['addTo' => 'spot-1', 'isAnother' => true],
            'a spot it is, and not another one' => ['addTo' => 'spot-1', 'isAnother' => false],
            'the longest texts and the most links' => [
                'name' => str_repeat('é', 200), 'latitude' => -90, 'longitude' => 180,
                'mapId' => 'relation/' . str_repeat('9', 19), 'note' => str_repeat('é', 2000),
                'references' => array_fill(0, 20, ['url' => self::longLink(2000), 'title' => str_repeat('é', 300)]),
            ],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::FALLS);
    }

    #[Then('the spot is given as :outcome, with where to see it')]
    public function isGiven(string $outcome): void
    {
        Assert::eq($this->last->value, new Reply([
            'outcome' => $outcome, 'spot' => SpotReplies::SHOWN, 'similar' => [],
        ]));
    }

    #[Then('no spot is given as saved, only the similar one with where to see it')]
    public function onlySimilar(): void
    {
        Assert::eq($this->last->value, new Reply([
            'outcome' => 'SIMILAR', 'spot' => null, 'similar' => [SpotReplies::SHOWN],
        ]));
    }

    #[Then('the explore service was given Heron Falls with the video, and nothing else')]
    public function wasGivenTheVideo(): void
    {
        $this->wasGiven(self::FROM_A_VIDEO);
    }

    #[Then('the explore service was given only a name, a kind and a position')]
    public function wasGivenOnlyThese(): void
    {
        $this->wasGiven(self::FALLS);
    }

    #[Then('/^the explore service was given Heron Falls (with a star|without one)$/')]
    public function wasGivenAStar(string $how): void
    {
        $this->wasGiven(self::FALLS + ['isStarred' => $how === 'with a star']);
    }

    #[Then('the explore service was given a way to go, at its start')]
    public function wasGivenARide(): void
    {
        $this->wasGiven(self::RIDE);
    }

    #[Then('/^the explore service was told it is (.+)$/')]
    public function wasTold(string $which): void
    {
        $this->wasGiven(self::FALLS + self::which($which));
    }

    /** @return array<string, mixed> */
    private static function which(string $which): array
    {
        return $which === 'another one' ? ['isAnother' => true] : ['addTo' => 'spot-1'];
    }

    private static function longLink(int $length): string
    {
        return str_pad('https://video.example/', $length, 'a');
    }

    /** @param array<string, mixed>|null $payload */
    private function answers(?array $payload): void
    {
        $this->gateway->answers['SaveSpot'] = new Reply(['saveSpot' => $payload]);
    }

    /** @param array<string, mixed> $spot */
    private function wasGiven(array $spot): void
    {
        Assert::same($this->gateway->calls, [['SaveSpot', ['input' => $spot]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveSpot::class, new Input($input));
    }
}
