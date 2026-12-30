<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindRoute\FindRoute;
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

final readonly class FindRouteContext implements Context
{
    private const array START = ['latitude' => 12.25, 'longitude' => -34.5];
    private const array END = ['latitude' => 12.5, 'longitude' => -34];
    private const array NORTH_BANK = [
        'mapId' => 'relation/900011', 'name' => 'Heron River Trail, north bank', 'ref' => 'HR1', 'type' => 'bicycle',
        'from' => 'Riverton', 'to' => 'Lakeside', 'south' => 12.25, 'west' => -34.5, 'north' => 12.5, 'east' => -34.0,
    ];
    private const array SOUTH_BANK = [
        'mapId' => 'relation/900012', 'name' => 'Heron River Trail, south bank', 'ref' => null, 'type' => 'hiking',
        'from' => null, 'to' => null, 'south' => 12.0, 'west' => -34.5, 'north' => 12.25, 'east' => -34.25,
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the map knows the Heron River Trail on both banks')]
    public function knowsBothBanks(): void
    {
        $this->answers([['network' => 'Not asked for.'] + self::NORTH_BANK, self::SOUTH_BANK]);
    }

    #[Given('the map knows no route by these words')]
    public function knowsNone(): void
    {
        $this->answers([]);
    }

    #[Given('the explore service answers without the routes')]
    public function answersWithout(): void
    {
        $this->gateway->answers['FindRoute'] = new Reply(['mapRoutes' => ['userErrors' => []]]);
    }

    #[When('the agent looks for the route :words between a start and an end')]
    public function looksFor(string $words): void
    {
        $this->run(['query' => $words, 'near' => [self::START, self::END]]);
    }

    #[When('/^the agent looks for a route with (.+)$/')]
    public function looksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no words' => ['query' => null],
            'only spaces' => ['query' => '  '],
            '201 characters' => ['query' => str_repeat('é', 201)],
            'no points' => ['near' => null],
            'an empty list of points' => ['near' => []],
            '11 points' => ['near' => array_fill(0, 11, self::START)],
            'a point in words' => ['near' => [self::START, 'Lakeside']],
            'a point without a latitude' => ['near' => [['longitude' => -34.5]]],
            'a point without a longitude' => ['near' => [['latitude' => 12.25]]],
            'a latitude of 90.1' => ['near' => [['latitude' => 90.1] + self::START]],
            'a longitude of -180.1' => ['near' => [self::START, ['longitude' => -180.1] + self::START]],
            'the longest words and one point' => ['query' => str_repeat('é', 200), 'near' => [self::START]],
            'the most points' => ['near' => array_fill(0, 10, self::START)],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['query' => 'Heron River', 'near' => [self::START]]);
    }

    #[Then('both routes are given with the area each lies in')]
    public function bothAreGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['routes' => [self::NORTH_BANK, self::SOUTH_BANK]]));
    }

    #[Then('no routes are given')]
    public function noneAreGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['routes' => []]));
    }

    #[Then('the map was asked for the route :words between the start and the end')]
    public function wasAskedFor(string $words): void
    {
        Assert::same($this->gateway->calls, [
            ['FindRoute', ['query' => $words, 'near' => [self::START, self::END]]],
        ]);
    }

    /** @param list<array<string, mixed>> $routes */
    private function answers(array $routes): void
    {
        $this->gateway->answers['FindRoute'] = new Reply(['mapRoutes' => ['routes' => $routes, 'userErrors' => []]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindRoute::class, new Input($input));
    }
}
