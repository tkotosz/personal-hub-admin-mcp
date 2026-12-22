<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetBillingMonth\GetBillingMonth;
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

final readonly class GetBillingMonthContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the month\'s records of two properties, "Flat A" with a tenant and "Flat B" without one')]
    public function theRecords(): void
    {
        $this->records();
    }

    #[Given('there are more waiting bills than one page')]
    public function moreBills(): void
    {
        $this->records(moreBills: true);
    }

    #[Given('there are older statements')]
    public function olderStatements(): void
    {
        $this->records(moreStatements: true);
    }

    #[Given('the bills service leaves out the statements')]
    public function noStatements(): void
    {
        $this->records(statements: false);
    }

    #[When('the owner asks for the billing month :month')]
    public function asks(string $month): void
    {
        $this->run(['month' => $month]);
    }

    #[Then('"Flat A" has a tenant and "Flat B" has none')]
    public function tenants(): void
    {
        Assert::same($this->property('Flat A')['hasTenant'], true);
        Assert::same($this->property('Flat B')['hasTenant'], false);
    }

    #[Then('"Flat A" has the rent of :rent and the common cost of :cost running')]
    public function running(string $rent, string $cost): void
    {
        Assert::same($this->property('Flat A')['recurringBills'], [
            ['id' => 'rent-1', 'label' => 'Rent', 'type' => 'RENT', 'frequency' => 'MONTHLY', 'amount' => (int)$rent,
                'currency' => 'HUF'],
            ['id' => 'common-1', 'label' => 'Common cost', 'type' => 'COMMON_COST', 'frequency' => 'MONTHLY',
                'amount' => (int)$cost, 'currency' => 'HUF'],
        ]);
    }

    #[Then('the bills waiting for "Flat A" are :bill')]
    public function waiting(string $bill): void
    {
        Assert::same($this->property('Flat A')['waitingBills'], [BillsReplies::billRow($bill)]);
    }

    #[Then('no bills wait for "Flat B"')]
    public function noneWaiting(): void
    {
        Assert::same($this->property('Flat B')['waitingBills'], []);
    }

    #[Then('the problem bills are :first, :second')]
    public function problems(string $first, string $second): void
    {
        $problems = $this->reply()->data['problemBills'];
        Assert::isArray($problems);
        Assert::same(array_column($problems, 'id'), [$first, $second]);
        Assert::same(array_column($problems, 'reason'), ['No property found', 'Not read']);
        Assert::same(array_column($problems, 'numbers'), [
            [['kind' => 'PLACE_OF_USE', 'value' => '100200']],
            [['kind' => 'PLACE_OF_USE', 'value' => '100200']],
        ]);
    }

    #[Then('the statement of "Flat A" is :current and the previous one is :previous')]
    public function statementsAre(string $current, string $previous): void
    {
        $property = $this->property('Flat A');
        Assert::isArray($property['statement']);
        Assert::isArray($property['previousStatement']);
        Assert::same([$property['statement']['id'], $property['previousStatement']['id']], [$current, $previous]);
    }

    #[Then('everything was looked at')]
    public function complete(): void
    {
        Assert::same([$this->reply()->data['incomplete'], $this->reply()->data['note']], [false, null]);
    }

    #[Then('it says that :text')]
    public function says(string $text): void
    {
        Assert::true($this->reply()->data['incomplete']);
        Assert::string($this->reply()->data['note']);
        Assert::contains($this->reply()->data['note'], $text);
    }

    private function records(bool $moreBills = false, bool $moreStatements = false, bool $statements = true): void
    {
        $running = ['frequency' => 'MONTHLY', 'currency' => 'HUF', 'firstMonth' => '2026-01', 'lastMonth' => null];
        $statement = static fn(string $id, string $month, string $status): array
            => BillsReplies::statement($id, $status, ['month' => $month]);
        $records = [
            'properties' => [
                ['id' => 'flat-a', 'name' => 'Flat A', 'recurringBills' => [
                    ['id' => 'rent-1', 'label' => 'Rent', 'type' => 'RENT', 'amounts' => [
                        ['fromMonth' => '2026-01', 'amount' => 90000],
                        ['fromMonth' => '2027-02', 'amount' => 95000],
                    ]] + $running,
                    ['id' => 'common-1', 'label' => 'Common cost', 'type' => 'COMMON_COST', 'amounts' => [
                        ['fromMonth' => '2026-01', 'amount' => 11000],
                    ]] + $running,
                ]],
                ['id' => 'flat-b', 'name' => 'Flat B', 'recurringBills' => [
                    ['id' => 'rent-2', 'label' => 'Old rent', 'type' => 'RENT', 'lastMonth' => '2026-09',
                        'amounts' => [['fromMonth' => '2026-01', 'amount' => 80000]]] + $running,
                    ['id' => 'rent-3', 'label' => 'Next rent', 'type' => 'RENT', 'firstMonth' => '2027-06',
                        'amounts' => [['fromMonth' => '2027-06', 'amount' => 80000]]] + $running,
                ]],
            ],
            'waiting' => BillsReplies::page([
                BillsReplies::bill('water-oct'),
                BillsReplies::bill('unreadable-1', ['state' => 'UNREADABLE']),
                BillsReplies::bill('unassigned-1', ['state' => 'UNASSIGNED', 'propertyId' => null]),
            ], $moreBills),
            'unassigned' => BillsReplies::page([BillsReplies::bill('unassigned-1', [
                'state' => 'UNASSIGNED', 'propertyId' => null, 'propertyName' => null, 'reason' => 'No property found',
            ])]),
            'unreadable' => BillsReplies::page([
                BillsReplies::bill('unreadable-1', ['state' => 'UNREADABLE', 'reason' => 'Not read']),
            ]),
            'statements' => BillsReplies::page([
                $statement('void december', '2026-12', 'VOID'),
                $statement('december', '2026-12', 'DRAFT'),
                $statement('void november', '2026-11', 'VOID'),
                $statement('november', '2026-11', 'SENT'),
                $statement('october', '2026-10', 'PAID'),
            ], $moreStatements),
        ];
        if (!$statements) {
            unset($records['statements']);
        }
        $this->gateway->answers['GetBillingMonth'] = new Reply($records);
    }

    private function reply(): Reply
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value;
    }

    /** @return array<mixed> */
    private function property(string $name): array
    {
        $properties = $this->reply()->data['properties'];
        Assert::isArray($properties);
        foreach ($properties as $property) {
            if (is_array($property) && ($property['name'] ?? null) === $name) {
                return $property;
            }
        }
        throw new RuntimeException("No property $name");
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetBillingMonth::class, new Input($input));
    }
}
