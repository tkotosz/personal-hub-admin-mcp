<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetSpending\GetSpending;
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

final class GetSpendingContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('category spending has EUR and HUF totals')]
    public function totals(): void
    {
        $this->gateway->answers['GetSpending'] = new Reply([
            'itemSpending' => [[
                'category' => ['name' => 'Gear'],
                'year' => null,
                'itemCount' => 2,
                'totals' => [
                    ['amount' => '120.00', 'currency' => 'EUR'],
                    ['amount' => '1000.00', 'currency' => 'HUF'],
                ],
            ]],
        ]);
    }
    #[Given('spending is unavailable')]
    public function unavailable(): void
    {
        $this->gateway->answers['GetSpending'] = new Problem('unavailable', 'Inventory is down.');
    }
    #[When('the owner asks for category spending since :date')]
    public function categorySince(string $date): void
    {
        $this->lastResult->value = $this->pipelines->run(
            GetSpending::class,
            new Input(['groupBy' => 'CATEGORY', 'from' => $date]),
        );
    }
    #[When('the owner asks for yearly spending since :date')]
    public function yearlySince(string $date): void
    {
        $this->lastResult->value = $this->pipelines->run(
            GetSpending::class,
            new Input(['groupBy' => 'YEAR', 'from' => $date]),
        );
    }
    #[When('the owner asks for yearly spending')]
    public function yearly(): void
    {
        $this->lastResult->value = $this->pipelines->run(GetSpending::class, new Input(['groupBy' => 'YEAR']));
    }
    #[When('the owner asks for monthly spending')]
    public function monthly(): void
    {
        $this->lastResult->value = $this->pipelines->run(GetSpending::class, new Input(['groupBy' => 'MONTH']));
    }
    #[Then('spending totals and currency policy are returned')]
    public function totalsReturned(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        $reply = $this->lastResult->value;
        Assert::eq($reply->data, [
            'filters' => ['groupBy' => 'CATEGORY', 'from' => '2026-01-01', 'to' => null],
            'currencyPolicy' => 'separate; no conversion; item prices less refunds; shipping excluded',
            'itemSpending' => [[
                'category' => ['name' => 'Gear'],
                'year' => null,
                'itemCount' => 2,
                'totals' => [
                    ['amount' => '120.00', 'currency' => 'EUR'],
                    ['amount' => '1000.00', 'currency' => 'HUF'],
                ],
            ]],
        ]);
    }
    #[Then('the spending input is refused')]
    public function badInput(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'invalid_input');
    }
    #[Then('the spending report is unavailable')]
    public function unavailableResult(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'unavailable');
    }
}
