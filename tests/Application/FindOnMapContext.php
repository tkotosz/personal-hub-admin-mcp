<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindOnMap\FindOnMap;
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

final readonly class FindOnMapContext implements Context
{
    private const array FALLS = [
        'mapId' => 'way/900001', 'name' => 'Heron Falls', 'fullName' => 'Heron Falls, Riverton, Norland',
        'type' => 'waterfall', 'latitude' => 12.5, 'longitude' => -34.25, 'countryCode' => 'XA',
    ];
    private const array INN = [
        'mapId' => 'node/900002', 'name' => 'Heron Falls Inn', 'fullName' => 'Heron Falls Inn, Riverton, Norland',
        'type' => 'hotel', 'latitude' => 12.625, 'longitude' => -34.5, 'countryCode' => 'XA',
    ];
    private const array SAVED = ['id' => 'spot/1', 'name' => 'Heron Falls', 'been' => true];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the map knows Heron Falls, saved already, and Heron Falls Inn')]
    public function knowsBoth(): void
    {
        $this->answers([
            ['savedAs' => self::SAVED + ['note' => 'Not asked for.'], 'rank' => 1] + self::FALLS,
            ['savedAs' => null] + self::INN,
        ]);
    }

    #[Given('the map knows nothing by these words')]
    public function knowsNothing(): void
    {
        $this->answers([]);
    }

    #[Given('the explore service answers without the places')]
    public function answersWithout(): void
    {
        $this->gateway->answers['FindOnMap'] = new Reply(['mapPlaces' => ['userErrors' => []]]);
    }

    #[When('the agent looks for :words on the map')]
    public function looksFor(string $words): void
    {
        $this->run(['query' => $words]);
    }

    #[When('the agent looks for :words on the map of :country')]
    public function looksInACountry(string $words, string $country): void
    {
        $this->run(['query' => $words, 'countryCode' => $country]);
    }

    #[When('/^the agent looks on the map with (.+)$/')]
    public function looksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no words' => [],
            'only spaces' => ['query' => '  '],
            '200 characters' => ['query' => str_repeat('é', 200)],
            '201 characters' => ['query' => str_repeat('é', 201)],
            'a country in small letters' => ['query' => 'Heron Falls', 'countryCode' => 'xa'],
            'a country by its name' => ['query' => 'Heron Falls', 'countryCode' => 'NORLAND'],
            'a number as the country' => ['query' => 'Heron Falls', 'countryCode' => 12],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('both places are given with their positions, the falls with the spot they are saved as')]
    public function bothAreGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['places' => [
            self::FALLS + ['savedAs' => self::SAVED + ['adminPath' => '/adventures/ideas?place=spot%2F1']],
            self::INN + ['savedAs' => null],
        ]]));
    }

    #[Then('no places are given')]
    public function noneAreGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['places' => []]));
    }

    #[Then('the map was asked for :words')]
    public function wasAskedFor(string $words): void
    {
        Assert::same($this->gateway->calls, [['FindOnMap', ['query' => $words]]]);
    }

    #[Then('the map was asked for :words in :country')]
    public function wasAskedInACountry(string $words, string $country): void
    {
        Assert::same($this->gateway->calls, [['FindOnMap', ['query' => $words, 'countryCode' => $country]]]);
    }

    /** @param list<array<string, mixed>> $places */
    private function answers(array $places): void
    {
        $this->gateway->answers['FindOnMap'] = new Reply(['mapPlaces' => ['places' => $places, 'userErrors' => []]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindOnMap::class, new Input($input));
    }
}
