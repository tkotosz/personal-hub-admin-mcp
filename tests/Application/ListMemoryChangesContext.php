<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListMemoryChanges\ListMemoryChanges;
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

final readonly class ListMemoryChangesContext implements Context
{
    private const array RENAMING = [
        'madeBy' => 'CLAUDE', 'context' => 'Admin MCP', 'at' => '2026-12-01T10:00:00.000Z', 'undoes' => null,
        'undoneBy' => null, 'changedRows' => 1,
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has recorded that Claude renamed the bicycle')]
    public function recorded(): void
    {
        $this->gateway->answers['ListMemoryChanges'] = new Reply(['brainActions' => [
            'nodes' => [['id' => 'a-1', 'reason' => 'change topic "Bicycle": title'] + self::RENAMING],
            'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 1,
        ]]);
    }

    #[Given('Brain answers the changes with :answer')]
    public function unusable(string $answer): void
    {
        $this->gateway->answers['ListMemoryChanges'] = $answer === 'a failure'
            ? new Problem('unavailable', 'Try again later.')
            : new Reply(['brainActions' => ['nodes' => []]]);
    }

    #[When('I list the latest changes')]
    public function listLatest(): void
    {
        $this->run([]);
    }

    #[When('I list the latest 51 changes')]
    public function listTooMany(): void
    {
        $this->run(['first' => 51]);
    }

    #[Then('I see the renaming with its action')]
    public function sees(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'changes' => [['actionId' => 'a-1', 'what' => 'change topic "Bicycle": title'] + self::RENAMING],
            'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 1,
        ]);
        Assert::same($this->gateway->variables, ['first' => 20]);
    }

    #[Then('the changes are refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    /** @param array<string, mixed> $page */
    private function run(array $page): void
    {
        $this->lastResult->value = $this->pipelines->run(ListMemoryChanges::class, new Input($page));
    }
}
