<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveFood\SaveFood;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveFoodContext implements Context
{
    private const array OATS = [
        'name' => 'Oats', 'otherNames' => ['zabpehely'], 'unit' => 'GRAM',
        'values' => ['kcal' => 370, 'protein' => 13], 'source' => 'the label',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the food service keeps foods')]
    public function keepsFoods(): void
    {
        $this->gateway->answers['SaveFood'] = FoodReplies::done('save the food', FoodReplies::FOOD);
    }

    #[When('the owner saves oats')]
    public function savesOats(): void
    {
        $this->save([]);
    }

    #[When('/^the owner saves oats with (.+)$/')]
    public function savesInvalid(string $problem): void
    {
        $this->save(match ($problem) {
            'no source' => ['source' => null],
            'no calories' => ['values' => ['protein' => 13]],
            'calories below zero' => ['values' => ['kcal' => -1]],
            'values that are none' => ['values' => 370],
            'a unit nobody knows' => ['unit' => 'CUP'],
            'an empty other name' => ['otherNames' => ['zab', '']],
            default => ['otherNames' => array_fill(0, 21, 'zab')],
        });
    }

    #[Then('oats are shown as they are kept')]
    public function oatsShown(): void
    {
        Assert::eq($this->last->value, new Reply(['food' => FoodReplies::FOOD]));
    }

    #[Then('the food service was given oats with only what was said')]
    public function wasGivenOats(): void
    {
        Assert::eq($this->gateway->calls, [['SaveFood', ['input' => self::OATS]]]);
    }

    /** @param array<string, mixed> $changed */
    private function save(array $changed): void
    {
        $this->last->value = $this->pipelines->run(SaveFood::class, new Input($changed + self::OATS));
    }
}
