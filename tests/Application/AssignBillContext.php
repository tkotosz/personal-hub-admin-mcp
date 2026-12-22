<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AssignBill\AssignBill;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class AssignBillContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service puts bills where it is told')]
    public function works(): void
    {
        $this->gateway->answers['AssignBill'] = BillsReplies::done('assign the bill', BillsReplies::bill('bill-1'));
    }

    #[When('the owner gives :bill to the property :property')]
    public function gives(string $bill, string $property): void
    {
        $this->run(['billId' => $bill, 'propertyId' => $property]);
    }

    #[When('the owner keeps :bill as their own')]
    public function keeps(string $bill): void
    {
        $this->run(['billId' => $bill, 'personal' => true]);
    }

    #[When('/^the owner gives "([^"]+)" to (no place|a property and their own|not their own and no other)$/')]
    public function givesToWrongPlaces(string $bill, string $places): void
    {
        $this->run(['billId' => $bill] + match ($places) {
            'a property and their own' => ['propertyId' => 'flat-a', 'personal' => true],
            'not their own and no other' => ['personal' => false],
            default => [],
        });
    }

    #[Then('the bill is shown at its new place')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::isArray($this->last->value->data['bill']);
        Assert::same(
            [$this->last->value->data['bill']['id'], $this->last->value->data['bill']['propertyName']],
            ['bill-1', 'Flat A'],
        );
    }

    #[Then('the bills service was told to give :bill to the property :property')]
    public function toldProperty(string $bill, string $property): void
    {
        Assert::same($this->gateway->calls, [
            ['AssignBill', ['input' => ['billId' => $bill, 'propertyId' => $property]]],
        ]);
    }

    #[Then('the bills service was told to keep :bill as the owner\'s own')]
    public function toldPersonal(string $bill): void
    {
        Assert::same($this->gateway->calls, [['AssignBill', ['input' => ['billId' => $bill, 'personal' => true]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AssignBill::class, new Input($input));
    }
}
