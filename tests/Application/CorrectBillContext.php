<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\CorrectBill\CorrectBill;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class CorrectBillContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    private const array SETTLEMENT = [
        'type' => 'HEATING', 'periodFrom' => '2025-10-01', 'periodTo' => '2026-09-30', 'kind' => 'SETTLEMENT',
        'total' => 0, 'amountToPay' => 0,
    ];

    #[Given('the bills service saves corrections')]
    public function works(): void
    {
        $this->gateway->answers['CorrectBill'] = BillsReplies::done(
            'correct the bill',
            BillsReplies::bill('bill-1', self::SETTLEMENT + ['corrected' => ['type', 'period', 'total']]),
        );
    }

    #[When('the owner corrects :bill to a heating settlement of 0')]
    public function corrects(string $bill): void
    {
        $this->run(['billId' => $bill] + self::SETTLEMENT);
    }

    #[When('/^the owner corrects "([^"]+)" with (.+)$/')]
    public function correctsInvalid(string $bill, string $problem): void
    {
        $this->run(['billId' => $bill] + match ($problem) {
            'nothing' => ['provider' => null],
            'a day that does not exist' => ['dueOn' => '2026-11-31'],
            'half an amount' => ['total' => 10.5],
            'an amount too large' => ['total' => 2147483648],
            'a kind nobody knows' => ['kind' => 'STRANGE'],
            'a currency in words' => ['currency' => 'forint'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the corrected bill is shown with the fields corrected')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $bill = $this->last->value->data['bill'];
        Assert::isArray($bill);
        Assert::same([$bill['type'], $bill['total'], $bill['corrected']], ['HEATING', 0, ['type', 'period', 'total']]);
    }

    #[Then('the bills service was given only the fields of the heating settlement')]
    public function given(): void
    {
        Assert::eq($this->gateway->calls, [['CorrectBill', ['id' => 'bill-1', 'input' => self::SETTLEMENT]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(CorrectBill::class, new Input($input));
    }
}
