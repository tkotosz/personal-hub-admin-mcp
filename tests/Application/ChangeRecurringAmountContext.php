<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChangeRecurringAmount\ChangeRecurringAmount;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ChangeRecurringAmountContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service changes recurring amounts')]
    public function works(): void
    {
        $this->gateway->answers['ChangeRecurringAmount'] = BillsReplies::done('change the amount', self::rent());
    }

    #[When('/^the owner changes "([^"]+)" to (-?\d+) from "([^"]+)"$/')]
    public function changes(string $recurring, string $amount, string $month): void
    {
        $this->run(['recurringBillId' => $recurring, 'fromMonth' => $month, 'amount' => (int)$amount]);
    }

    #[Then('the recurring bill is shown with both of its amounts')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['recurringBill'], self::rent());
    }

    #[Then('the bills service was given :amount from :month for :recurring')]
    public function given(string $amount, string $month, string $recurring): void
    {
        Assert::same($this->gateway->calls, [['ChangeRecurringAmount', ['input' => [
            'recurringBillId' => $recurring, 'fromMonth' => $month, 'amount' => (int)$amount,
        ]]]]);
    }

    /** @return array<string, mixed> */
    private static function rent(): array
    {
        return [
            'id' => 'rent-1', 'propertyId' => 'flat-a', 'personal' => false, 'label' => 'Rent', 'type' => 'RENT',
            'frequency' => 'MONTHLY', 'currency' => 'HUF', 'firstMonth' => '2026-01', 'lastMonth' => null,
            'amounts' => [
                ['fromMonth' => '2026-01', 'amount' => 90000],
                ['fromMonth' => '2027-02', 'amount' => 95000],
            ],
        ];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ChangeRecurringAmount::class, new Input($input));
    }
}
