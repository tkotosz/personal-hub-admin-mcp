<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetBill\GetBill;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetBillContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service has the unreadable bill :bill')]
    public function unreadable(string $bill): void
    {
        $this->gateway->answers['GetBill'] = new Reply(['bill' => BillsReplies::bill($bill, [
            'state' => 'UNREADABLE', 'reason' => 'No total found', 'corrected' => ['type'],
            'handledOutside' => ['note' => 'passed on by hand', 'at' => '2026-12-01T08:00:00.000Z'],
        ])]);
    }

    #[Given('the bills service has no bill of that name')]
    public function none(): void
    {
        $this->gateway->answers['GetBill'] = new Reply(['bill' => null]);
    }

    #[When('the owner reads the bill :bill')]
    public function reads(string $bill): void
    {
        $this->run(['billId' => $bill]);
    }

    #[Then('the bill is shown with its reason, its numbers and its place-of-use address')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, ['bill' => BillsReplies::billRow('bill-1') + [
            'state' => 'UNREADABLE', 'propertyId' => 'flat-a', 'propertyName' => 'Flat A', 'personal' => false,
            'statement' => null, 'reason' => 'No total found',
            'placeAddress' => '6720 Sampletown, Example utca 12. 2/5',
            'numbers' => [['kind' => 'PLACE_OF_USE', 'value' => '100200']],
            'number' => 'W-1', 'origin' => 'IMPORTED', 'parser' => 'sample-water@1', 'recurringBillId' => null,
            'recurringMonth' => null, 'corrected' => ['type'],
            'handledOutside' => ['note' => 'passed on by hand', 'at' => '2026-12-01T08:00:00.000Z'],
        ]]);
    }

    #[Then('the bills service was asked for the bill :bill')]
    public function asked(string $bill): void
    {
        Assert::same($this->gateway->calls, [['GetBill', ['id' => $bill]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetBill::class, new Input($input));
    }
}
