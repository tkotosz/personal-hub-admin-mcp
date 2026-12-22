<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\DeleteMemory\DeleteMemory;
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

final readonly class DeleteMemoryContext implements Context
{
    private const string OWN = 'claude/aaaaaaaa-0000-0000-0000-000000000009';
    private const string OTHER = 'claude/aaaaaaaa-0000-0000-0000-000000000008';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain deletes what it is asked to')]
    public function deletes(): void
    {
        $this->gateway->answers['DeleteMemory'] = BrainReplies::done('deleteBrainMemory', 'a-1');
    }

    #[Given('Brain says the bicycle was deleted before')]
    public function deletedBefore(): void
    {
        $this->gateway->answers['DeleteMemory'] = BrainReplies::refused('deleteBrainMemory', 'ALREADY_DELETED');
    }

    #[Given('another memory is the only one that guides Claude')]
    public function otherGuides(): void
    {
        $this->guides(self::OTHER);
    }

    #[Given('the memory of Claude\'s own guides Claude')]
    public function ownGuides(): void
    {
        $this->guides(self::OWN);
    }

    #[Given('the bicycle guides Claude')]
    public function bicycleGuides(): void
    {
        $this->guides(BrainReplies::BICYCLE);
    }

    #[Given('Brain answers what guides Claude with :answer')]
    public function unusable(string $answer): void
    {
        $this->gateway->answers['FindGuidance'] = $answer === 'a failure'
            ? new Problem('unavailable', 'Try again later.')
            : new Reply([]);
    }

    #[When('I delete the bicycle')]
    public function deleteBicycle(): void
    {
        $this->delete(BrainReplies::BICYCLE);
    }

    #[When('I delete the memory of Claude\'s own')]
    public function deleteOwn(): void
    {
        $this->delete(self::OWN);
    }

    #[When('I delete a memory by its title')]
    public function deleteByTitle(): void
    {
        $this->delete('Bicycle');
    }

    #[Then('I receive the deletion with its action')]
    public function receipt(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'memoryId' => BrainReplies::BICYCLE,
            'adminPath' => '/brain/memories/' . BrainReplies::BICYCLE,
            'actionIds' => ['a-1'],
            'steps' => [['what' => 'deleted the memory', 'actionId' => 'a-1']],
        ]);
    }

    #[Then('only the bicycle was deleted')]
    public function onlyDeletion(): void
    {
        Assert::same($this->gateway->calls, [['FindGuidance', []], ['DeleteMemory', ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'context' => 'Admin MCP',
        ]]]]);
    }

    #[Then('the memory of Claude\'s own was deleted')]
    public function ownDeleted(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        Assert::same(BrainReplies::operations($this->gateway), ['FindGuidance', 'DeleteMemory']);
    }

    #[Then('the deletion is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('nothing was deleted')]
    public function nothingDeleted(): void
    {
        Assert::false(in_array('DeleteMemory', BrainReplies::operations($this->gateway), true));
    }

    private function guides(string $id): void
    {
        $this->gateway->answers['FindGuidance'] = new Reply(['brainGuidance' => [
            ['memoryId' => $id, 'waits' => false],
        ]]);
    }

    private function delete(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(DeleteMemory::class, new Input(['memoryId' => $id]));
    }
}
