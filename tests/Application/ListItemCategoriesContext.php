<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListItemCategories\ListItemCategories;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListItemCategoriesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory has the category :category and items in the :location')]
    public function has(string $category, string $location): void
    {
        $this->gateway->answers['ListItemCategories'] = new Reply([
            'itemCategories' => [['id' => 'category-1', 'name' => $category, 'itemCount' => 4, 'inUseCount' => 3]],
            'itemLocations' => [['name' => $location, 'itemCount' => 2]],
        ]);
    }

    #[Given('the inventory gives the categories without the places')]
    public function hasHalf(): void
    {
        $this->gateway->answers['ListItemCategories'] = new Reply(['itemCategories' => []]);
    }

    #[When('the owner asks which categories and places there are')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[Then(':category and the :location are listed with their items')]
    public function listed(string $category, string $location): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, [
            'categories' => [['id' => 'category-1', 'name' => $category, 'itemCount' => 4, 'inUseCount' => 3]],
            'locations' => [['name' => $location, 'itemCount' => 2]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListItemCategories::class, new Input($input));
    }
}
