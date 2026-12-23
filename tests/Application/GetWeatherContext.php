<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetWeather\GetWeather;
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

final class GetWeatherContext implements Context
{
    private const array WIND = ['metersPerSecond' => 3.6, 'gustsMetersPerSecond' => 8.4, 'directionDegrees' => 325];
    private const array WIND_TOLD = ['windKmh' => 13, 'gustsKmh' => 30, 'windFromDegrees' => 325];
    private const array NOW = [
        'at' => '2026-12-16T08:00:00.000Z', 'temperatureCelsius' => 6.6, 'feelsLikeCelsius' => 3.8, 'sky' => 'OVERCAST',
    ];
    private const array HOUR = [
        'startsAt' => '2026-12-16T09:00:00.000Z', 'temperatureCelsius' => 7.1, 'sky' => 'RAIN',
        'precipitationChancePercent' => 80, 'precipitationMillimeters' => 1.2,
    ];
    private const array DAY = [
        'day' => '2026-12-16', 'highCelsius' => 8.1, 'lowCelsius' => -2.4, 'sky' => 'SNOW',
        'precipitationChancePercent' => 60, 'precipitationMillimeters' => 3.4, 'uvIndex' => 1.25,
        'sunriseAt' => '2026-12-16T07:20:00.000Z', 'sunsetAt' => '2026-12-16T15:50:00.000Z',
    ];

    /** @var array<string, mixed> */
    private array $weather = [];

    /** @var list<array{name: string}> */
    private array $places = [];

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('the owner follows :names')]
    public function follows(string $names): void
    {
        $this->places = array_map(static fn (string $name): array => ['name' => $name], explode(', ', $names));
        $this->weather = [
            ...$this->places[0], 'region' => 'Westland', 'timeZone' => 'UTC',
            'updatedAt' => '2026-12-16T08:05:00.000Z', 'failing' => false,
            'current' => self::NOW + ['wind' => self::WIND],
            'hours' => [self::HOUR + ['wind' => self::WIND]],
            'days' => [self::DAY + ['gustsMetersPerSecond' => 12]],
        ];
        $this->answers($this->weather);
    }

    #[Given('the owner follows no place')]
    public function followsNone(): void
    {
        $this->places = [];
        $this->answers(null);
    }

    #[Given('no forecast came yet')]
    public function noForecast(): void
    {
        $this->answers(['updatedAt' => null, 'current' => null, 'hours' => [], 'days' => []] + $this->weather);
    }

    #[Given('the last forecast could not be renewed')]
    public function olderForecast(): void
    {
        $this->answers(['failing' => true] + $this->weather);
    }

    #[Given('the weather service does not know the place')]
    public function unknownPlace(): void
    {
        $this->answers(null);
    }

    #[Given('the weather service is down')]
    public function isDown(): void
    {
        $this->gateway->answers['GetWeather'] = new Problem('unavailable', 'Hub is down.');
    }

    #[Given('the weather service answers without places')]
    public function answersWithoutPlaces(): void
    {
        $this->gateway->answers['GetWeather'] = new Reply(['weather' => null]);
    }

    #[When('the owner asks for the weather')]
    public function asks(): void
    {
        $this->lastResult->value = $this->pipelines->run(GetWeather::class, new Input([]));
    }

    #[When('/^the owner asks for (\d+) hours of weather in "([^"]*)"$/')]
    public function asksFor(int $hours, string $place): void
    {
        $this->lastResult->value = $this->pipelines->run(
            GetWeather::class,
            new Input(['place' => $place, 'hours' => $hours]),
        );
    }

    #[Then('it is the weather of :name')]
    public function isTheWeatherOf(string $name): void
    {
        $data = $this->data();
        Assert::same($data['place'], ['name' => $name, 'region' => 'Westland', 'timeZone' => 'UTC']);
        Assert::same($data['places'], array_column($this->places, 'name'));
        Assert::same($data['updatedAt'], '2026-12-16T08:05:00.000Z');
        Assert::false($data['isOlder']);
    }

    #[Then('/^the wind now is (\d+) km\/h with gusts of (\d+) km\/h from (\d+) degrees$/')]
    public function theWindIs(int $wind, int $gusts, int $degrees): void
    {
        Assert::same(
            $this->data()['now'],
            self::NOW + ['windKmh' => $wind, 'gustsKmh' => $gusts, 'windFromDegrees' => $degrees],
        );
    }

    #[Then('there are 1 hour and 1 day ahead')]
    public function oneOfEachAhead(): void
    {
        Assert::same($this->data()['hours'], [self::HOUR + self::WIND_TOLD]);
        Assert::same($this->data()['days'], [self::DAY + ['gustsKmh' => 43]]);
    }

    #[Then('there is no weather yet')]
    public function noWeatherYet(): void
    {
        $data = $this->data();
        Assert::same([$data['updatedAt'], $data['now'], $data['hours'], $data['days']], [null, null, [], []]);
    }

    #[Then('the forecast is an older one')]
    public function isOlder(): void
    {
        Assert::true($this->data()['isOlder']);
    }

    #[Then('the reason names :what')]
    public function theReasonNames(string $what): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::contains($this->lastResult->value->message, $what);
    }

    #[Then('the weather service was asked for 24 hours of the first place')]
    public function askedForTheFirst(): void
    {
        Assert::same($this->gateway->calls, [['GetWeather', ['hours' => 24]]]);
    }

    #[Then('the weather service was asked for :hours hours of :place')]
    public function askedFor(int $hours, string $place): void
    {
        Assert::same($this->gateway->calls, [['GetWeather', ['place' => $place, 'hours' => $hours]]]);
    }

    #[Then('the weather service is asked nothing')]
    public function askedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed>|null $weather */
    private function answers(?array $weather): void
    {
        $this->gateway->answers['GetWeather'] = new Reply(['weather' => $weather, 'weatherPlaces' => $this->places]);
    }

    /** @return array<mixed> */
    private function data(): array
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);

        return $this->lastResult->value->data;
    }
}
