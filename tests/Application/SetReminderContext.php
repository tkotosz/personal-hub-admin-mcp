<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SetReminder\SetReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class SetReminderContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $last,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner sets a reminder titled :title for :date')]
    public function sets(string $title, string $date): void
    {
        $reminder = ['id' => 'r1', 'title' => $title, 'occurrence' => 'o1'];
        $this->gateway->answers['SetReminder'] = new Reply([
            'createAutomationReminder' => ['reminder' => $reminder,
            'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(SetReminder::class, new Input([
            'title' => $title,
            'date' => $date,
            'key' => 'reminder-key',
        ]));
    }

    #[Then('the reminder creation is returned')]
    public function returnsReminder(): void
    {
        Assert::eq($this->last->value, new Reply([
            'reminder' => ['id' => 'r1',
            'title' => 'Dentist',
            'occurrence' => 'o1'],
        ]));
    }

    #[When('the owner sets a yearly birthday that ends with its day')]
    public function setsBirthday(): void
    {
        $this->gateway->answers['SetReminder'] = new Reply([
            'createAutomationReminder' => ['reminder' => ['id' => 'r1'], 'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(SetReminder::class, new Input([
            'title' => 'Birthday of Alex Example',
            'date' => '2027-03-14',
            'type' => 'event',
            'repeat' => '14 3 *',
            'closesItself' => true,
            'key' => 'birthday-alex',
        ]));
    }

    #[Then('the reminder is created to repeat every year and close by itself')]
    public function createdToClose(): void
    {
        Assert::count($this->gateway->calls, 1);
        [$operation, $variables] = $this->gateway->calls[0];
        Assert::same($operation, 'SetReminder');
        Assert::same($variables['key'] ?? null, 'birthday-alex');
        $definition = $variables['definition'] ?? null;
        Assert::isArray($definition);
        Assert::same($definition['type'] ?? null, 'event');
        Assert::same($definition['repeat'] ?? null, '14 3 *');
        Assert::same($definition['closesItself'] ?? null, true);
    }

    #[When('the owner retries a reminder key with changed details')]
    public function retriesChanged(): void
    {
        $this->gateway->answers['SetReminder'] = new Reply([
            'createAutomationReminder' => ['reminder' => ['id' => 'r1',
            'definition' => ['title' => 'Other']],
            'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(SetReminder::class, new Input([
            'title' => 'Dentist',
            'date' => '2027-01-15',
            'key' => 'reminder-key',
        ]));
    }

    #[Then('the reused reminder key is refused as a conflict')]
    public function refusesMismatch(): void
    {
        Assert::eq($this->last->value, new Problem(
            'conflict',
            'This key already names a different reminder. Check the agenda first.'
        ));
    }
}
