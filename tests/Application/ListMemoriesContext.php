<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListMemories\ListMemories;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListMemoriesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has one topic, the bicycle, and more on the next page')]
    public function hasTopics(): void
    {
        $this->gateway->answers['ListMemories'] = new Reply(['brainMemories' => [
            'nodes' => [['id' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle', 'happenedFrom' => null,
                'happenedTo' => null, 'properties' => []]],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'], 'totalCount' => 2,
        ]]);
    }

    #[Given('Brain answers the list with :answer')]
    public function unusable(string $answer): void
    {
        $this->gateway->answers['ListMemories'] = $answer === 'a failure'
            ? new Problem('unavailable', 'Try again later.')
            : new Reply(['brainMemories' => ['nodes' => []]]);
    }

    #[When('I list the topics')]
    public function listTopics(): void
    {
        $this->run(['kind' => 'TOPIC']);
    }

    #[When('I list the next 5 topics of December')]
    public function listNext(): void
    {
        $this->run(['kind' => 'TOPIC', 'happenedFrom' => '2026-12-01', 'happenedTo' => '2026-12-31', 'first' => 5,
            'after' => 'next']);
    }

    #[When('I list memories with :problem')]
    public function invalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no kind' => [],
            'an unknown kind' => ['kind' => 'GADGET'],
            'a time that is none' => ['kind' => 'TOPIC', 'happenedTo' => 'yesterday'],
            'none at once' => ['kind' => 'TOPIC', 'first' => 0],
            'an empty page mark' => ['kind' => 'TOPIC', 'after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I see the bicycle and where the next page starts')]
    public function sees(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::eq($result->data, [
            'memories' => [['memoryId' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle',
                'happenedFrom' => null, 'happenedTo' => null, 'properties' => (object)[]]],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'], 'totalCount' => 2,
        ]);
    }

    #[Then('Brain was asked for the first 20 topics')]
    public function askedFirst(): void
    {
        Assert::eq($this->gateway->variables, ['kind' => 'TOPIC', 'first' => 20]);
    }

    #[Then('Brain was asked for exactly that page')]
    public function askedPage(): void
    {
        Assert::eq($this->gateway->variables, ['kind' => 'TOPIC', 'happenedFrom' => '2026-12-01',
            'happenedTo' => '2026-12-31', 'first' => 5, 'after' => 'next']);
    }

    #[Then('the list is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain was asked for no list')]
    public function notAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $list */
    private function run(array $list): void
    {
        $this->lastResult->value = $this->pipelines->run(ListMemories::class, new Input($list));
    }
}
