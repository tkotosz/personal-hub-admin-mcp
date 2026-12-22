<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\Remember\Remember;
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

final readonly class RememberContext implements Context
{
    private const string MEMORY_ID = 'owner/aaaaaaaa-0000-0000-0000-000000000001';
    private const string CLAUDE_ID = 'claude/bbbbbbbb-0000-0000-0000-000000000002';
    private const string ACTION_ID = 'action-1';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain confirms the note was saved')]
    public function savedNote(): void
    {
        $this->gateway->answers['Remember'] = new Reply([
            'addBrainNote' => ['actionId' => self::ACTION_ID, 'userErrors' => []],
        ]);
    }

    #[Given('Brain refuses the note because the memory changed')]
    public function changedMemory(): void
    {
        $this->gateway->answers['Remember'] = new Reply([
            'addBrainNote' => ['actionId' => null, 'userErrors' => [['code' => 'CHANGED_MEANWHILE']]],
        ]);
    }

    #[Given('Brain could not confirm the note was saved')]
    public function uncertainNote(): void
    {
        $this->gateway->answers['Remember'] = new Problem('unavailable', 'The outcome is missing.');
    }

    #[When('I ask to remember :text on the owner bicycle memory')]
    public function rememberOnOwnerMemory(string $text): void
    {
        $this->remember(self::MEMORY_ID, $text);
    }

    #[When('I ask to remember :text on a memory of Claude\'s own')]
    public function rememberOnClaudeMemory(string $text): void
    {
        $this->remember(self::CLAUDE_ID, $text);
    }

    #[When('I ask to remember :text on a memory named by its title')]
    public function rememberByTitle(string $text): void
    {
        $this->remember('Bicycle', $text);
    }

    #[Then('the note was saved on that memory of Claude\'s own')]
    public function savedOnClaudeMemory(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, ['memoryId' => self::CLAUDE_ID, 'actionId' => self::ACTION_ID]);
    }

    #[Then('I receive the note receipt for the owner bicycle memory')]
    public function receiveReceipt(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, ['memoryId' => self::MEMORY_ID, 'actionId' => self::ACTION_ID]);
    }

    #[Then('the bicycle note was saved as :text')]
    public function saveText(string $text): void
    {
        Assert::same($this->gateway->variables, [
            'input' => ['memoryId' => self::MEMORY_ID, 'text' => $text, 'context' => 'Admin MCP'],
        ]);
    }

    #[Then('Brain received no note')]
    public function noNote(): void
    {
        Assert::same($this->gateway->variables, []);
    }

    #[Then('the note is refused as :kind')]
    public function seeRefusal(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('the note outcome is uncertain and I am told where to verify it')]
    public function verifyOutcome(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, 'uncertain');
        Assert::contains($result->message, 'Check the target memory in Brain before retrying.');
    }

    private function remember(string $id, string $text): void
    {
        $this->lastResult->value = $this->pipelines->run(
            Remember::class,
            new Input(['memoryId' => $id, 'text' => $text]),
        );
    }
}
