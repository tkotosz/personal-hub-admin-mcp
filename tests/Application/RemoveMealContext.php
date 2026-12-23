<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\RemoveMeal\RemoveMeal;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class RemoveMealContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner removes the :meal of :day')]
    public function removes(string $meal, string $day): void
    {
        $this->last->value = $this->pipelines->run(RemoveMeal::class, new Input(['day' => $day, 'meal' => $meal]));
    }

    #[Then('the food service was asked to forget the :meal of :day')]
    public function wasAskedToForget(string $meal, string $day): void
    {
        Assert::same($this->gateway->calls, [['RemoveMeal', ['day' => $day, 'kind' => $meal]]]);
    }
}
