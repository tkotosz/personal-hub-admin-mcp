<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\UndoMemoryChange\UndoMemoryChange;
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

final readonly class UndoMemoryChangeContext implements Context
{
    private const string ACTION = 'aaaaaaaa-1111-1111-1111-000000000001';
    private const string UNDO = 'aaaaaaaa-1111-1111-1111-000000000002';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain can take the change back')]
    public function canUndo(): void
    {
        $this->gateway->answers['UndoMemoryChange'] = BrainReplies::done('undoBrainAction', self::UNDO, [
            'undone' => ['id' => self::ACTION, 'madeBy' => 'CLAUDE', 'reason' => 'create memory "Water meter"',
            'changedRows' => 1, 'secret' => 'x'],
        ]);
    }

    #[Given('Brain refuses to take the change back because of later changes')]
    public function blocked(): void
    {
        $this->gateway->answers['UndoMemoryChange'] = BrainReplies::refused('undoBrainAction', 'UNDO_BLOCKED', 'Undo '
            . 'the later ones first.');
    }

    #[Given('Brain could not confirm the undo')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['UndoMemoryChange'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[Given('Brain answers the undo without what it undid')]
    public function incomplete(): void
    {
        $this->gateway->answers['UndoMemoryChange'] = BrainReplies::done('undoBrainAction', self::UNDO);
    }

    #[When('I undo the change')]
    public function undo(): void
    {
        $this->run(strtoupper(self::ACTION));
    }

    #[When('I try to undo :text')]
    public function tryToUndo(string $text): void
    {
        $this->run($text);
    }

    #[Then('I receive the undo with its own action and the action it took back')]
    public function receipt(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'undoActionId' => self::UNDO,
            'undone' => ['id' => self::ACTION, 'madeBy' => 'CLAUDE', 'reason' => 'create memory "Water meter"',
            'changedRows' => 1],
        ]);
        Assert::same($this->gateway->variables, ['input' => ['actionId' => self::ACTION, 'context' => 'Admin MCP']]);
    }

    #[Then('the undo is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no undo')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    private function run(string $action): void
    {
        $this->lastResult->value = $this->pipelines->run(UndoMemoryChange::class, new Input(['actionId' => $action]));
    }
}
