<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** The steps the food tools share: how the food service answers a change, and what it was asked. */
final readonly class FoodContext implements Context
{
    public function __construct(private LastResult $last, private InMemoryGateway $gateway)
    {
    }

    #[Given('the food service refuses to :change with :code')]
    public function refuses(string $change, string $code): void
    {
        [$operation, $field, $record] = FoodReplies::CHANGES[$change];
        $this->gateway->answers[$operation] = new Reply([$field => [
            $record => null,
            'userErrors' => [['path' => ['id'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('the food service does not confirm to :change')]
    public function doesNotConfirm(string $change): void
    {
        $this->gateway->answers[FoodReplies::CHANGES[$change][0]] = new Problem('uncertain', 'No answer came.');
    }

    #[Given('the food service keeps meals')]
    public function keepsMeals(): void
    {
        foreach (['save the meal' => 'SaveMeal', 'remove the meal' => 'RemoveMeal'] as $change => $operation) {
            $this->gateway->answers[$operation] = FoodReplies::done($change, FoodReplies::day('2027-01-04'));
        }
    }

    #[Then('the day is shown with its meals')]
    public function dayShown(): void
    {
        Assert::eq($this->last->value, new Reply(['day' => FoodReplies::givenDay('2027-01-04')]));
    }

    #[Then('the food service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }
}
