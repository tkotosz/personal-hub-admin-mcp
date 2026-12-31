<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddToKit\AddToKit;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class AddToKitContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory adds to kits')]
    public function works(): void
    {
        $this->gateway->answers['AddToKit'] = InventoryReplies::done(
            'add to the kit',
            ['kit' => KitReplies::whole('Weekend')],
        );
    }

    #[When('the owner adds the item :item to :group of the kit :kit')]
    public function addsItem(string $item, string $group, string $kit): void
    {
        $this->run(['kitId' => $kit, 'group' => $group, 'itemId' => $item, 'bag' => null]);
    }

    #[When('/^the owner adds (\d+) "([^"]+)" of (\d+) grams each to "([^"]+)" of the kit "([^"]+)"$/')]
    public function addsWords(string $count, string $name, string $grams, string $group, string $kit): void
    {
        $this->run(['kitId' => $kit, 'group' => $group] + self::words($count, $name, $grams));
    }

    #[When('/^the owner adds to a kit with (.+)$/')]
    public function addsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no kit' => ['kitId' => null, 'name' => 'Bars'],
            'no group' => ['group' => null, 'name' => 'Bars'],
            'nothing' => ['quantity' => 2],
            'none of it' => ['name' => 'Bars', 'quantity' => 0],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['kitId' => 'kit-1', 'group' => 'Food']);
    }

    #[Then('the inventory was given only the item :item for :group of :kit')]
    public function givenItem(string $item, string $group, string $kit): void
    {
        $this->given($kit, $group, ['itemId' => $item]);
    }

    #[Then('/^the inventory was given (\d+) "([^"]+)" of (\d+) grams each for "([^"]+)" of "([^"]+)"$/')]
    public function givenWords(string $count, string $name, string $grams, string $group, string $kit): void
    {
        $this->given($kit, $group, self::words($count, $name, $grams));
    }

    /** @return array<string, mixed> */
    private static function words(string $count, string $name, string $grams): array
    {
        return [
            'name' => $name, 'weight' => ['grams' => (int)$grams, 'from' => 'MAKER'], 'quantity' => (int)$count,
        ];
    }

    /** @param array<string, mixed> $line */
    private function given(string $kit, string $group, array $line): void
    {
        Assert::same($this->gateway->calls, [
            ['AddToKit', ['input' => ['kitId' => $kit, 'group' => $group, 'line' => $line]]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddToKit::class, new Input($input));
    }
}
