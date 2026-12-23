<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindFoods\FindFoods;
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

final readonly class FindFoodsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the food service has oats and the usual breakfast')]
    public function hasBoth(): void
    {
        $this->table(['foods' => [FoodReplies::FOOD], 'usualMeals' => [FoodReplies::USUAL_MEAL]]);
    }

    #[Given('/^the food service (is down|answers without (?:a table|foods|usual meals)) for foods$/')]
    public function trouble(string $trouble): void
    {
        match ($trouble) {
            'is down' => $this->gateway->answers['FindFoods'] = new Problem('unavailable', 'Hub is down.'),
            'answers without a table' => $this->table('nothing'),
            'answers without foods' => $this->table(['usualMeals' => []]),
            default => $this->table(['foods' => []]),
        };
    }

    #[When('the owner asks for the table of foods')]
    public function looks(): void
    {
        $this->last->value = $this->pipelines->run(FindFoods::class, new Input([]));
    }

    #[When('the owner asks for foods with :words')]
    public function looksFor(string $words): void
    {
        $this->last->value = $this->pipelines->run(FindFoods::class, new Input(['words' => $words]));
    }

    #[Then('oats and the usual breakfast are found')]
    public function bothFound(): void
    {
        Assert::eq($this->last->value, new Reply([
            'foods' => [FoodReplies::FOOD],
            'usualMeals' => [FoodReplies::GIVEN_USUAL_MEAL],
        ]));
    }

    #[Then('the food service was asked for the words :words')]
    public function wasAskedFor(string $words): void
    {
        Assert::same($this->gateway->calls, [['FindFoods', ['words' => $words]]]);
    }

    private function table(mixed $table): void
    {
        $this->gateway->answers['FindFoods'] = new Reply(['foodTable' => $table]);
    }
}
