<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveUsualMeal\SaveUsualMeal;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveUsualMealContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the food service keeps usual meals')]
    public function keepsUsualMeals(): void
    {
        $this->gateway->answers['SaveUsualMeal'] = FoodReplies::done('save the usual meal', FoodReplies::USUAL_MEAL);
    }

    #[When('the owner saves the usual breakfast with :amount of :food')]
    public function savesUsualMeal(int $amount, string $food): void
    {
        $this->saveUsual([['foodId' => $food, 'amount' => $amount]]);
    }

    #[When('/^the owner saves the usual breakfast with (no foods|none of a food|a food without ID)$/')]
    public function savesInvalidUsualMeal(string $problem): void
    {
        $this->saveUsual(match ($problem) {
            'no foods' => [],
            'none of a food' => [['foodId' => 'food-1', 'amount' => 0]],
            default => [['amount' => 1]],
        });
    }

    #[Then('the usual breakfast is shown as it is kept')]
    public function usualMealShown(): void
    {
        Assert::eq($this->last->value, new Reply(['usualMeal' => FoodReplies::GIVEN_USUAL_MEAL]));
    }

    #[Then('the food service was given the usual breakfast with :amount of :food')]
    public function wasGivenUsualMeal(int $amount, string $food): void
    {
        Assert::same($this->gateway->calls, [['SaveUsualMeal', ['input' => [
            'name' => 'Usual breakfast', 'foods' => [['foodId' => $food, 'amount' => (float) $amount]],
        ]]]]);
    }

    /** @param list<array<string, mixed>> $foods */
    private function saveUsual(array $foods): void
    {
        $this->last->value = $this->pipelines->run(
            SaveUsualMeal::class,
            new Input(['name' => 'Usual breakfast', 'foods' => $foods]),
        );
    }
}
