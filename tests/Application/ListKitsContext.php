<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListKits\ListKits;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListKitsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory has the kits :first and :second')]
    public function hasTwo(string $first, string $second): void
    {
        $this->lists([KitReplies::brief($first), KitReplies::bike($second)]);
    }

    #[Given('the inventory has no kit')]
    public function hasNone(): void
    {
        $this->lists([]);
    }

    #[Given('the inventory gives no list of kits')]
    public function noList(): void
    {
        $this->lists(null);
    }

    #[Given('the inventory has the kit :name')]
    public function hasOne(string $name): void
    {
        $this->gateway->answers['ListKits'] = new Reply(['inventoryKit' => KitReplies::whole($name)]);
    }

    #[Given('the inventory has no such kit')]
    public function hasNoSuch(): void
    {
        $this->gateway->answers['ListKits'] = new Reply(['inventoryKit' => null]);
    }

    #[When('the owner asks for their kits')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the owner opens the kit :id')]
    public function opens(string $id): void
    {
        $this->run(['kitId' => $id]);
    }

    #[Then(':name is listed with what it weighs in summer and in winter')]
    public function isListed(string $name): void
    {
        Assert::eq($this->kits()[0], KitReplies::listed($name));
        Assert::null($this->reply()->data['kit']);
    }

    #[Then(':name is listed with the bike it describes')]
    public function bikeIsListed(string $name): void
    {
        Assert::eq($this->kits()[1], KitReplies::listedBike($name));
    }

    #[Then('no kit is listed')]
    public function noneListed(): void
    {
        Assert::same($this->kits(), []);
    }

    #[Then('the kit is shown whole, with its bags, its groups and where to see it')]
    public function isShown(): void
    {
        Assert::eq($this->reply()->data['kit'], KitReplies::shown('Weekend'));
    }

    #[Then('the kits were asked for in short')]
    public function askedInShort(): void
    {
        Assert::same($this->gateway->calls, [['ListKits', ['id' => '', 'whole' => false]]]);
    }

    #[Then('the kit :id was asked for whole')]
    public function askedWhole(string $id): void
    {
        Assert::null($this->reply()->data['kits']);
        Assert::same($this->gateway->calls, [['ListKits', ['id' => $id, 'whole' => true]]]);
    }

    /** @param list<array<string, mixed>>|null $kits */
    private function lists(?array $kits): void
    {
        $this->gateway->answers['ListKits'] = new Reply(['inventoryKits' => $kits]);
    }

    private function reply(): Reply
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value;
    }

    /** @return array<mixed> */
    private function kits(): array
    {
        Assert::isArray($this->reply()->data['kits']);

        return $this->reply()->data['kits'];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListKits::class, new Input($input));
    }
}
