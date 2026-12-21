<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetContext\GetContext;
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

final readonly class GetContextContext implements Context
{
    private const string MEMORY_ID = 'owner/aaaaaaaa-0000-0000-0000-000000000001';
    private const string PLACE_ID = 'owner/bbbbbbbb-0000-0000-0000-000000000002';
    private const string PRIVATE_PLACE_ID = 'claude/cccccccc-0000-0000-0000-000000000003';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the owner bicycle memory has an active owner place')]
    public function ownerPlace(): void
    {
        $this->memory(['happenedIn' => ['id' => self::PLACE_ID, 'kind' => 'PLACE', 'deleted' => false]]);
    }

    #[Given('the owner bicycle memory has a :kind place')]
    public function unavailablePlace(string $kind): void
    {
        $this->memory(['happenedIn' => [
            'id' => $kind === 'private' ? self::PRIVATE_PLACE_ID : self::PLACE_ID,
            'kind' => 'PLACE',
            'deleted' => $kind === 'deleted owner',
        ]]);
    }

    #[Given('the owner bicycle memory was deleted')]
    public function deletedMemory(): void
    {
        $this->memory(['deletedAt' => '2026-12-21T00:00:00Z']);
    }

    #[Given('the bicycle result names a private memory')]
    public function differentMemory(): void
    {
        $this->memory(['id' => self::PRIVATE_PLACE_ID, 'mind' => 'CLAUDE']);
    }

    #[When('I ask for context for the owner bicycle memory')]
    public function askForContext(): void
    {
        $this->lastResult->value = $this->pipelines->run(GetContext::class, new Input(['memoryId' => self::MEMORY_ID]));
    }

    #[Then('I see the bicycle and its recorded place')]
    public function seeThePlace(): void
    {
        $this->seeMemory(['memoryId' => self::PLACE_ID, 'kind' => 'PLACE']);
    }

    #[Then('I see the bicycle without a recorded place')]
    public function seeNoPlace(): void
    {
        $this->seeMemory(null);
    }

    #[Then('the memory summary is refused as :kind')]
    public function seeRefusal(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    /** @param array{memoryId: string, kind: string}|null $place */
    private function seeMemory(?array $place): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'memoryId' => self::MEMORY_ID,
            'kind' => 'TOPIC',
            'title' => 'Fixture bicycle',
            'happenedFrom' => null,
            'happenedTo' => null,
            'happenedIn' => $place,
        ]);
        Assert::same($this->gateway->variables, ['id' => self::MEMORY_ID]);
    }

    /** @param array<string, mixed> $changes */
    private function memory(array $changes): void
    {
        $this->gateway->answers['GetContext'] = new Reply([
            'brainMemory' => $changes + [
                'id' => self::MEMORY_ID,
                'mind' => 'OWNER',
                'kind' => 'TOPIC',
                'title' => 'Fixture bicycle',
                'deletedAt' => null,
                'notes' => [['text' => 'unsolicited']],
                'references' => [['address' => 'https://example.test/unsolicited']],
            ],
        ]);
    }
}
