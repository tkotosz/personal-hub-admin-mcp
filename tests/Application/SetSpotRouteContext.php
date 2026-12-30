<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SetSpotRoute\SetSpotRoute;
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

final readonly class SetSpotRouteContext implements Context
{
    private const array START = ['latitude' => 12.25, 'longitude' => -34.5];
    private const array END = ['latitude' => 12.5, 'longitude' => -34];
    private const string FILE = 'https://rides.example/heron-river.gpx';
    private const array SOURCES = [
        'a file with its track' => ['gpxUrl' => self::FILE],
        'two marked routes in order' => ['mapIds' => ['relation/900012', 'relation/900011']],
        'the towns it goes through' => ['stops' => [self::START, self::END]],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service sets routes')]
    public function setsRoutes(): void
    {
        $this->gateway->answers['SetSpotRoute'] = new Reply(['setSpotRoute' => [
            'spot' => SpotReplies::ride(), 'userErrors' => [],
        ]]);
    }

    #[When('/^the agent gives "([^"]*)" its route from (.+)$/')]
    public function givesItsRoute(string $spot, string $source): void
    {
        $this->run(['spotId' => $spot] + self::SOURCES[$source]);
    }

    #[When('/^the agent gives a spot its route with (.+)$/')]
    public function givesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no spot' => ['spotId' => null, 'gpxUrl' => self::FILE],
            'no source' => [],
            'only drawn lines' => ['lines' => ['_p~iF~ps|U']],
            'a file and marked routes' => ['gpxUrl' => self::FILE, 'mapIds' => ['relation/900011']],
            'marked routes and stops' => ['mapIds' => ['relation/900011'], 'stops' => [self::START, self::END]],
            'all three sources' => array_merge(...array_values(self::SOURCES)),
            'a file that is nowhere' => ['gpxUrl' => 'heron-river.gpx'],
            'no marked routes' => ['mapIds' => []],
            '51 marked routes' => ['mapIds' => array_fill(0, 51, 'relation/900011')],
            'a path of the map' => ['mapIds' => ['relation/900011', 'way/900001']],
            'a marked route with more after it' => ['mapIds' => ["relation/900011\n"]],
            'a marked route with more before it' => ['mapIds' => ['a relation/900011']],
            'a number as a marked route' => ['mapIds' => [900011]],
            'one stop' => ['stops' => [self::START]],
            '51 stops' => ['stops' => array_fill(0, 51, self::START)],
            'a stop by its name' => ['stops' => [self::START, 'Lakeside']],
            'a stop off the map' => ['stops' => [self::START, ['latitude' => -90.1] + self::END]],
            'the most marked routes' => ['mapIds' => array_fill(0, 50, 'relation/' . str_repeat('9', 19))],
            'the most stops' => ['stops' => array_fill(0, 50, self::START)],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['spotId' => 'spot-2']);
    }

    #[Then('the spot is given with how long its route is, and without the line')]
    public function isGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['spot' => SpotReplies::RIDE_SHOWN]));
    }

    #[Then('/^the explore service was given for "([^"]+)" the route from (.+)$/')]
    public function wasGiven(string $spot, string $source): void
    {
        Assert::same($this->gateway->calls, [
            ['SetSpotRoute', ['input' => ['id' => $spot] + self::SOURCES[$source]]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SetSpotRoute::class, new Input($input));
    }
}
