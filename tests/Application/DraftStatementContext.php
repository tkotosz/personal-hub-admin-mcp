<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\DraftStatement\DraftStatement;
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

final readonly class DraftStatementContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service saves drafts')]
    public function works(): void
    {
        $this->gateway->answers['DraftStatement'] = BillsReplies::done(
            'save the draft',
            BillsReplies::statement('statement-1', 'DRAFT'),
        );
    }

    #[When(
        'the owner drafts the statement of :property for :month with a rent, a water bill by its total and a repair'
    )]
    public function drafts(string $property, string $month): void
    {
        $this->run(['propertyId' => $property, 'month' => $month] + self::content());
    }

    #[When('/^the owner drafts a statement with (.+)$/')]
    public function draftsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no property' => ['propertyId' => null],
            'a month that does not exist' => ['month' => '2026-13'],
            'no bills' => ['bills' => []],
            'bills that are no list' => ['bills' => ['billId' => 'rent-dec']],
            'a bill without its name' => ['bills' => [['charge' => 'TOTAL']]],
            'a charge nobody knows' => ['bills' => [['billId' => 'rent-dec', 'charge' => 'HALF']]],
            'a line without a label' => ['lines' => [['label' => ' ', 'amount' => 1]]],
            'a line of half an amount' => ['lines' => [['label' => 'Tap repair', 'amount' => 0.5]]],
            'lines that are no list' => ['lines' => 'Tap repair'],
            'a message that is too long' => ['message' => str_repeat('a', 5001)],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['propertyId' => 'flat-a', 'month' => '2026-12'] + self::content());
    }

    #[Then('the draft is shown with the total the bills service added up')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::wholeStatementRow('statement-1', 'DRAFT'),
        );
    }

    #[Then('the bills service was given the draft with what each bill charges')]
    public function given(): void
    {
        Assert::same($this->gateway->calls, [['DraftStatement', ['input' => [
            'propertyId' => 'flat-a',
            'month' => '2026-12',
            'bills' => [
                ['billId' => 'rent-dec', 'charge' => 'AMOUNT_TO_PAY'],
                ['billId' => 'water-oct', 'charge' => 'TOTAL'],
            ],
            'lines' => [['label' => 'Tap repair', 'amount' => 11000]],
        ]]]]);
    }

    /** @return array<string, mixed> */
    private static function content(): array
    {
        return [
            'bills' => [['billId' => 'rent-dec'], ['billId' => 'water-oct', 'charge' => 'TOTAL']],
            'lines' => [['label' => 'Tap repair', 'amount' => 11000]],
        ];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(DraftStatement::class, new Input($input));
    }
}
