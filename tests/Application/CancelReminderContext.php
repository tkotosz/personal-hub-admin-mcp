<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\CancelReminder\CancelReminder;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class CancelReminderContext implements Context
{
    private const array CANCELED = ['id' => 'r1', 'occurrence' => 'o2', 'status' => 'CANCELLED'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner cancels reminder :id occurrence :occurrence')]
    public function cancels(string $id, string $occurrence): void
    {
        $this->gateway->answers['CancelReminder'] = new Reply([
            'cancelAutomationReminder' => ['reminder' => self::CANCELED, 'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(
            CancelReminder::class,
            new Input(['id' => $id, 'occurrence' => $occurrence]),
        );
    }

    #[When('the owner cancels a stale reminder occurrence')]
    public function cancelsStale(): void
    {
        $this->gateway->answers['CancelReminder'] = new Reply([
            'cancelAutomationReminder' => [
                'reminder' => null,
                'userErrors' => [['code' => 'INVALID_REMINDER', 'path' => ['occurrence']]],
            ],
        ]);
        $this->last->value = $this->pipelines->run(
            CancelReminder::class,
            new Input(['id' => 'r1', 'occurrence' => 'old']),
        );
    }

    #[Then('the reminder cancellation is returned')]
    public function returnsIt(): void
    {
        Assert::eq($this->last->value, new Reply(['reminder' => self::CANCELED]));
        Assert::same($this->gateway->calls, [['CancelReminder', ['id' => 'r1', 'occurrence' => 'o1']]]);
    }
}
