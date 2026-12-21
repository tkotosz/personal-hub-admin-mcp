<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetAgenda\GetAgenda;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class GetAgendaContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $last,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner asks for their agenda from :from through :to')]
    public function asks(string $from, string $to): void
    {
        $agenda = ['nodes' => [], 'totalCount' => 0, 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null]];
        $this->gateway->answers['GetAgenda'] = new Reply(['automationAgenda' => $agenda]);
        $this->last->value = $this->pipelines->run(GetAgenda::class, new Input(['from' => $from, 'to' => $to]));
    }

    #[Then('the agenda reply includes the configured local date range')]
    public function getsAgenda(): void
    {
        Assert::eq($this->last->value, new Reply([
            'from' => '2026-12-21',
            'to' => '2026-12-28',
            'zone' => 'Europe/Budapest',
            'nodes' => [],
            'totalCount' => 0,
            'pageInfo' => ['hasNextPage' => false,
            'endCursor' => null],
        ]));
    }

    #[Then('the agenda request is refused as invalid input')]
    public function refusesBadDate(): void
    {
        Assert::eq($this->last->value, new Problem(
            'invalid_input',
            'from and to must be valid YYYY-MM-DD dates.'
        ));
    }

    #[When('the owner asks for their agenda and the reminders come back without their count')]
    public function asksIncomplete(): void
    {
        $agenda = ['nodes' => [], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null]];
        $this->gateway->answers['GetAgenda'] = new Reply(['automationAgenda' => $agenda]);
        $input = new Input(['from' => '2026-12-21', 'to' => '2026-12-28']);
        $this->last->value = $this->pipelines->run(GetAgenda::class, $input);
    }

    #[Then('the agenda is reported as unavailable')]
    public function reportsUnavailable(): void
    {
        Assert::eq($this->last->value, new Problem('unavailable', 'The agenda is unavailable. Try again shortly.'));
    }
}
