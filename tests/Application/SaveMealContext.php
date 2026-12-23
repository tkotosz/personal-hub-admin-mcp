<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveMeal\SaveMeal;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveMealContext implements Context
{
    private const array ONE_OF_EACH = [
        ['amount' => 150.0, 'foodId' => 'food-1'],
        ['usualMealId' => 'usual-1'],
        ['amount' => 0.5, 'dishCode' => 'F1', 'dishDay' => '2027-01-03'],
        ['name' => 'Pancake', 'values' => ['kcal' => 310.0, 'fat' => 9.5]],
    ];
    private const array COFFEE = ['name' => 'Coffee', 'values' => ['kcal' => 40.0]];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner tells the :meal of :day with one of each')]
    public function tells(string $meal, string $day): void
    {
        $this->save(['day' => $day, 'meal' => $meal, 'lines' => self::ONE_OF_EACH]);
    }

    #[When('the owner adds a coffee to the :meal of :day')]
    public function adds(string $meal, string $day): void
    {
        $this->save(['day' => $day, 'meal' => $meal, 'lines' => [self::COFFEE], 'add' => true]);
    }

    #[When('the owner tells that the :meal of :day was nothing')]
    public function skipped(string $meal, string $day): void
    {
        $this->save(['day' => $day, 'meal' => $meal, 'lines' => []]);
    }

    #[When('/^the owner tells a meal with (.+)$/')]
    public function tellsInvalid(string $problem): void
    {
        $this->save(match ($problem) {
            'no lines given' => ['lines' => null],
            'a second breakfast' => ['meal' => 'BRUNCH'],
            'an empty line' => ['lines' => [[]]],
            'a food and a name' => ['lines' => [['foodId' => 'food-1', ...self::COFFEE]]],
            'a name without values' => ['lines' => [['name' => 'Coffee']]],
            'a food with values' => ['lines' => [['foodId' => 'food-1', 'values' => ['kcal' => 1]]]],
            'none of a food' => ['lines' => [['foodId' => 'food-1', 'amount' => 0]]],
            'values without calories' => ['lines' => [['name' => 'Coffee', 'values' => ['fat' => 1]]]],
            default => ['add' => 'yes'],
        } + ['day' => '2027-01-04', 'meal' => 'BREAKFAST', 'lines' => [self::COFFEE]]);
    }

    #[Then('the food service was given one of each for the :meal of :day')]
    public function wasGiven(string $meal, string $day): void
    {
        $this->wasTold($day, $meal, self::ONE_OF_EACH, false);
    }

    #[Then('the food service was asked to add the coffee to the :meal of :day')]
    public function wasAskedToAdd(string $meal, string $day): void
    {
        $this->wasTold($day, $meal, [self::COFFEE], true);
    }

    #[Then('the food service was given no lines for the :meal of :day')]
    public function wasGivenNothing(string $meal, string $day): void
    {
        $this->wasTold($day, $meal, [], false);
    }

    /** @param list<array<string, mixed>> $lines */
    private function wasTold(string $day, string $meal, array $lines, bool $add): void
    {
        Assert::same($this->gateway->calls, [
            ['SaveMeal', ['input' => ['day' => $day, 'kind' => $meal, 'lines' => $lines, 'add' => $add]]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function save(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveMeal::class, new Input($input));
    }
}
