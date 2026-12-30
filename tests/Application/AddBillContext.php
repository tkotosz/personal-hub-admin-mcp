<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddBill\AddBill;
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

final readonly class AddBillContext implements Context
{
    private const array HEATING = [
        'type' => 'HEATING', 'label' => 'Heating share, 1st floor',
        'periodFrom' => '2026-10-05', 'periodTo' => '2026-11-04',
    ];
    private const array SUBSCRIPTION = [
        'personal' => true, 'type' => 'SUBSCRIPTION', 'label' => 'Map app',
        'periodFrom' => '2026-01-01', 'periodTo' => '2026-12-31', 'amount' => 60, 'currency' => 'EUR',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service adds bills')]
    public function works(): void
    {
        $this->gateway->answers['AddBill'] = BillsReplies::done(
            'add the bill',
            BillsReplies::bill('bill-9', ['origin' => 'MANUAL', 'label' => 'Heating share, 1st floor']),
        );
    }

    #[When('/^the owner adds a heating share of (\d+) for the property "([^"]+)" with the photo "([^"]+)"$/')]
    public function addsAShare(string $amount, string $property, string $photo): void
    {
        $this->run(['propertyId' => $property, 'amount' => (int)$amount, 'fileId' => $photo] + self::HEATING);
    }

    #[When('the owner adds a yearly subscription of 60 EUR as their own')]
    public function addsTheirOwn(): void
    {
        $this->run(self::SUBSCRIPTION);
    }

    #[When('/^the owner adds a bill with (.+)$/')]
    public function addsAWrongOne(string $problem): void
    {
        $this->run(match ($problem) {
            'no place' => ['propertyId' => null],
            'a property and their own' => ['personal' => true],
            'not their own and no other' => ['propertyId' => null, 'personal' => false],
            'no type' => ['type' => null],
            'nothing it is for' => ['label' => null],
            'no first day' => ['periodFrom' => null],
            'no last day' => ['periodTo' => null],
            'no amount' => ['amount' => null],
            'a type nobody knows' => ['type' => 'FIREWOOD'],
            'a day that does not exist' => ['periodTo' => '2026-11-31'],
            'half an amount' => ['amount' => 0.5],
            'a currency in words' => ['currency' => 'forint'],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['propertyId' => 'flat-a', 'amount' => 9000] + self::HEATING);
    }

    #[Then('the added bill is shown')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $bill = $this->last->value->data['bill'];
        Assert::isArray($bill);
        Assert::same(
            [$bill['id'], $bill['origin'], $bill['label'], $bill['propertyName']],
            ['bill-9', 'MANUAL', 'Heating share, 1st floor', 'Flat A'],
        );
    }

    #[Then('/^the bills service was given the heating share of (\d+) for "([^"]+)" with the photo "([^"]+)"$/')]
    public function givenAShare(string $amount, string $property, string $photo): void
    {
        Assert::eq($this->gateway->calls, [['AddBill', ['input' => [
            'propertyId' => $property, 'amount' => (int)$amount, 'documentFileId' => $photo,
        ] + self::HEATING]]]);
    }

    #[Then('the bills service was given the yearly subscription of 60 EUR as the owner\'s own')]
    public function givenTheirOwn(): void
    {
        Assert::eq($this->gateway->calls, [['AddBill', ['input' => self::SUBSCRIPTION]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddBill::class, new Input($input));
    }
}
