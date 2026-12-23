<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetFoodDays\GetFoodDays;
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

final readonly class GetFoodDaysContext implements Context
{
    private const array DISH = [
        'code' => 'F1', 'name' => 'Bean soup', 'quantity' => 2, 'price' => 2400, 'kcal' => 370.0,
    ];
    private const array COURSE = ['name' => 'Bean soup', 'kcal' => 370.0, 'allergens' => ['CELERY']];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the food service knows the day :day with an ordered lunch')]
    public function knowsOrdered(string $day): void
    {
        $this->answers([
            'foodDays' => [FoodReplies::day($day)],
            'foodOrderedDays' => [[
                'day' => $day, 'price' => 2400, 'kcal' => 740.0,
                'dishes' => [[...self::DISH, 'details' => 'KNOWN', 'courses' => [self::COURSE]]],
            ]],
        ]);
    }

    #[Given('the food service knows the day :day without an order')]
    public function knowsUnordered(string $day): void
    {
        $this->answers(['foodDays' => [FoodReplies::day($day)], 'foodOrderedDays' => []]);
    }

    #[Given('/^the food service (is down|answers without (?:meals|orders)) for days$/')]
    public function trouble(string $trouble): void
    {
        match ($trouble) {
            'is down' => $this->gateway->answers['GetFoodDays'] = new Problem('unavailable', 'Hub is down.'),
            'answers without meals' => $this->answers(['foodOrderedDays' => []]),
            default => $this->answers(['foodDays' => []]),
        };
    }

    #[When('the owner asks for the food of :day')]
    public function asksFor(string $day): void
    {
        $this->ask(['from' => $day]);
    }

    #[When('the owner asks for the food from :from through :through')]
    public function asksForDays(string $from, string $through): void
    {
        $this->ask(['from' => $from, 'through' => $through]);
    }

    #[When('/^the owner asks for the food with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->ask(match ($problem) {
            'no day' => [],
            'a day that does not exist' => ['from' => '2027-02-30'],
            'the end before the start' => ['from' => '2027-01-05', 'through' => '2027-01-04'],
            default => ['from' => '2027-01-05', 'through' => '2027-04-15'],
        });
    }

    #[Then('the day has the lunch as it was ordered, and the order')]
    public function hasOrder(): void
    {
        Assert::same($this->data(), ['days' => [[
            ...FoodReplies::givenDay('2027-01-04'),
            'orderedLunch' => [
                'price' => 2400, 'kcal' => 740.0,
                'dishes' => [[...self::DISH, 'detailsKnown' => true, 'courses' => [self::COURSE]]],
            ],
        ]]]);
    }

    #[Then('the meals missing are :meals')]
    public function missing(string $meals): void
    {
        Assert::same(FoodReplies::givenDay('2027-01-04')['missingMeals'], explode(', ', $meals));
    }

    #[Then('the day has no order')]
    public function hasNoOrder(): void
    {
        Assert::same(
            $this->data(),
            ['days' => [[...FoodReplies::givenDay('2027-01-05'), 'orderedLunch' => null]]],
        );
    }

    #[Then('the food service was asked for :from through :through')]
    public function wasAsked(string $from, string $through): void
    {
        Assert::same($this->gateway->calls, [['GetFoodDays', ['from' => $from, 'through' => $through]]]);
    }

    /** @param array<string, mixed> $answer */
    private function answers(array $answer): void
    {
        $this->gateway->answers['GetFoodDays'] = new Reply($answer);
    }

    /** @param array<string, mixed> $input */
    private function ask(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetFoodDays::class, new Input($input));
    }

    /** @return array<mixed> */
    private function data(): array
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value->data;
    }
}
