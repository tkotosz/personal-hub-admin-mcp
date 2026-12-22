<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetBillCosts\GetBillCosts;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetBillCostsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    private const array TOTALS = [
        ['currency' => 'HUF', 'amount' => 120000],
        ['currency' => 'EUR', 'amount' => 126],
    ];

    #[Given('the bills service adds up the costs')]
    public function addsUp(): void
    {
        $this->gateway->answers['GetBillCosts'] = new Reply(['costs' => self::costs()]);
    }

    #[Given('the bills service leaves out the totals')]
    public function noTotals(): void
    {
        $costs = self::costs();
        unset($costs['totals']);
        $this->gateway->answers['GetBillCosts'] = new Reply(['costs' => $costs]);
    }

    #[When('the owner asks for the costs from :from to :to by :group')]
    public function asksBy(string $from, string $to, string $group): void
    {
        $this->run(['from' => $from, 'to' => $to, 'groupBy' => $group]);
    }

    #[When('the owner asks for the costs from :from to :to')]
    public function asks(string $from, string $to): void
    {
        $this->run(['from' => $from, 'to' => $to]);
    }

    #[Then('the costs are shown per group and overall in "HUF" and "EUR"')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, self::costs());
    }

    #[Then(':notCounted bills are not counted and :unassigned waits for its place')]
    public function missing(string $notCounted, string $unassigned): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            [$this->last->value->data['notCounted'], $this->last->value->data['unassigned']],
            [(int)$notCounted, (int)$unassigned],
        );
    }

    #[Then('the bills service was asked for :from to :to by :group')]
    public function asked(string $from, string $to, string $group): void
    {
        Assert::eq($this->gateway->calls, [['GetBillCosts', ['from' => $from, 'to' => $to, 'groupBy' => $group]]]);
    }

    /** @return array<string, mixed> */
    private static function costs(): array
    {
        return [
            'from' => '2026-01', 'to' => '2026-12', 'groupBy' => 'TYPE',
            'groups' => [['key' => 'WATER', 'label' => 'WATER', 'totals' => self::TOTALS]],
            'totals' => self::TOTALS,
            'notCounted' => 2, 'unassigned' => 1,
        ];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetBillCosts::class, new Input($input));
    }
}
