<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveKit\SaveKit;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveKitContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory saves kits')]
    public function works(): void
    {
        $this->gateway->answers['SaveKit'] = InventoryReplies::done(
            'save the kit',
            ['kit' => KitReplies::whole('Weekend')],
        );
    }

    #[When('the owner writes the new kit :name')]
    public function writes(string $name): void
    {
        $this->run(KitReplies::given($name));
    }

    #[When('/^the owner changes version (\d+) of the kit "([^"]+)" to "([^"]+)"$/')]
    public function changes(string $version, string $id, string $name): void
    {
        $this->run(['kitId' => $id, 'version' => (int)$version] + KitReplies::given($name));
    }

    #[When('the owner writes a kit with only the name :name')]
    public function writesName(string $name): void
    {
        $this->run(['name' => $name, 'text' => null]);
    }

    #[When('/^the owner writes a kit with (?!only)(.+)$/')]
    public function writesInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => ['name' => null],
            'an ID and no version' => ['kitId' => 'kit-1'],
            'a version and no ID' => ['version' => 4],
            'an empty ID' => ['kitId' => '', 'version' => 4],
            'version 0' => ['kitId' => 'kit-1', 'version' => 0],
            'a line of nothing' => [
                'groups' => [['name' => 'Food', 'lines' => [['name' => 'Bars'], ['quantity' => 2]]]],
            ],
            'a bag of 0 liters' => ['bags' => [['name' => 'Pockets', 'liters' => 0]]],
            'a fact without a value' => ['facts' => [['name' => 'Nights']]],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['name' => 'Weekend']);
    }

    #[Then('the inventory was given the whole kit :name as a new one')]
    public function givenNew(string $name): void
    {
        $this->given(null, null, KitReplies::given($name));
    }

    #[Then('/^the inventory was given the whole kit "([^"]+)" for version (\d+) of "([^"]+)"$/')]
    public function givenChange(string $name, string $version, string $id): void
    {
        $this->given($id, (int)$version, KitReplies::given($name));
    }

    #[Then('the inventory was given only the name :name')]
    public function givenName(string $name): void
    {
        $this->given(null, null, ['name' => $name]);
    }

    /** @param array<string, mixed> $kit */
    private function given(?string $id, ?int $version, array $kit): void
    {
        Assert::same($this->gateway->calls, [['SaveKit', ['id' => $id, 'version' => $version, 'input' => $kit]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveKit::class, new Input($input));
    }
}
