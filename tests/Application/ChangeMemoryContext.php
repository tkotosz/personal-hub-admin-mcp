<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChangeMemory\ChangeMemory;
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

final readonly class ChangeMemoryContext implements Context
{
    private const string OLD_ALIAS = 'owner/dddddddd-0000-0000-0000-000000000001';
    private const string LINK = 'owner/eeeeeeee-0000-0000-0000-000000000001';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain accepts every change of the bicycle')]
    public function acceptsEverything(): void
    {
        $this->knowsParts();
        $this->gateway->queue['ChangeMemory'] = [BrainReplies::done('changeBrainMemory', 'a-1')];
        $this->gateway->queue['RemoveMemoryAlias'] = [BrainReplies::done('removeBrainAlias', 'a-2')];
        $this->gateway->queue['AddMemoryAlias'] = [BrainReplies::done('addBrainAlias', 'a-3')];
        $this->gateway->queue['LinkMemories'] = [BrainReplies::done('linkBrainMemories', 'a-4')];
        $this->gateway->queue['UnlinkMemories'] = [BrainReplies::done('unlinkBrainMemories', 'a-5')];
    }

    #[Given('Brain knows the bicycle\'s alias and its link with the helmet')]
    public function knowsParts(): void
    {
        $this->gateway->answers['ReadMemoryParts'] = new Reply(['brainMemory' => [
            'id' => BrainReplies::BICYCLE,
            'deletedAt' => null,
            'aliases' => [['id' => self::OLD_ALIAS, 'name' => 'Old bike']],
            'links' => [
                ['id' => self::LINK, 'type' => 'ABOUT', 'outgoing' => true, 'other' => ['id' => BrainReplies::HELMET]],
                ['id' => 'owner/eeeeeeee-0000-0000-0000-000000000002', 'type' => 'RELATED', 'outgoing' => false,
                    'other' => ['id' => BrainReplies::HELMET]],
                ['broken'],
            ],
        ]]);
        $this->gateway->queue['UnlinkMemories'] = [BrainReplies::done('unlinkBrainMemories', 'a-1')];
    }

    #[Given('the bicycle was deleted')]
    public function deleted(): void
    {
        $this->gateway->answers['ReadMemoryParts'] = new Reply(['brainMemory' => [
            'id' => BrainReplies::BICYCLE, 'deletedAt' => '2026-12-01T10:00:00.000Z', 'aliases' => [], 'links' => [],
        ]]);
    }

    #[Given('Brain refuses the new title of the bicycle')]
    public function refusesTitle(): void
    {
        $this->gateway->answers['ChangeMemory'] = BrainReplies::refused('changeBrainMemory', 'INVALID_VALUE', 'title '
            . 'is too long.');
    }

    #[Given('Brain could not confirm the change')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['ChangeMemory'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[When('I rename the bicycle :title, add the alias :add and remove the alias :remove')]
    public function renameAndAlias(string $title, string $add, string $remove): void
    {
        $this->change(['title' => $title, 'addAliases' => [$add], 'removeAliases' => [$remove]]);
    }

    #[When('I rename the bicycle :title and remove the alias :remove')]
    public function renameAndRemove(string $title, string $remove): void
    {
        $this->change(['title' => $title, 'removeAliases' => [$remove]]);
    }

    #[When('I rename the bicycle :title and link it to the helmet')]
    public function renameAndLink(string $title): void
    {
        $this->change(['title' => $title, 'link' => [['memoryId' => BrainReplies::HELMET, 'type' => 'WITH']]]);
    }

    #[When('I remove the alias :alias from the bicycle')]
    public function removeAlias(string $alias): void
    {
        $this->change(['removeAliases' => [$alias]]);
    }

    #[When('I remove the alias with its ID from the bicycle')]
    public function removeAliasById(): void
    {
        $this->change(['removeAliases' => [strtoupper(self::OLD_ALIAS)]]);
    }

    #[When('I unlink the helmet from the bicycle')]
    public function unlink(): void
    {
        $this->change(['unlink' => [['memoryId' => BrainReplies::HELMET, 'type' => 'ABOUT']]]);
    }

    #[When('I unlink the helmet from the bicycle by a type it has no link of')]
    public function unlinkMissing(): void
    {
        $this->change(['unlink' => [['memoryId' => BrainReplies::HELMET, 'type' => 'PART_OF']]]);
    }

    #[When('I clear when the bicycle happened')]
    public function clearMoment(): void
    {
        $this->change(['happenedFrom' => null, 'happenedTo' => '2026-12-20', 'properties' => ['sport' => 'cycling']]);
    }

    #[When('I ask to change the bicycle in no way')]
    public function nothing(): void
    {
        $this->change([]);
    }

    #[When('I change the bicycle with :problem')]
    public function invalid(string $problem): void
    {
        $this->change(match ($problem) {
            'an empty title' => ['title' => ' '],
            'a moment that is no date' => ['happenedTo' => 'tomorrow'],
            'an empty set of properties' => ['properties' => []],
            'an alias that is empty' => ['addAliases' => ['']],
            'too many links' => ['link' => array_fill(0, 11, ['memoryId' => BrainReplies::HELMET, 'type' => 'WITH'])],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[When('I change another memory by the wrong ID')]
    public function wrongId(): void
    {
        $this->lastResult->value = $this->pipelines->run(ChangeMemory::class, new Input(['memoryId' => 'Bicycle',
            'title' => 'x']));
    }

    #[Then('I receive the receipt of the bicycle with :count actions')]
    public function receipt(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['memoryId'], BrainReplies::BICYCLE);
        Assert::same($result->data['adminPath'], '/brain/memories/' . BrainReplies::BICYCLE);
        Assert::count($result->data['actionIds'], (int)$count);
        Assert::count($result->data['steps'], (int)$count);
    }

    #[Then('the changes were made in the order of fields, removal, addition')]
    public function order(): void
    {
        Assert::same(
            BrainReplies::operations($this->gateway),
            ['ReadMemoryParts', 'ChangeMemory', 'RemoveMemoryAlias', 'AddMemoryAlias'],
        );
        Assert::same($this->gateway->calls[1][1], ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'title' => 'City bike', 'context' => 'Admin MCP',
        ]]);
        Assert::same($this->gateway->calls[2][1], ['input' => ['aliasId' => self::OLD_ALIAS, 'context' => 'Admin '
            . 'MCP']]);
        Assert::same($this->gateway->calls[3][1], ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'alias' => 'Bike', 'context' => 'Admin MCP',
        ]]);
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same(BrainReplies::at($result, 'steps', 0, 'what'), 'changed title');
        Assert::same(BrainReplies::at($result, 'steps', 1, 'what'), 'removed alias "Old bike"');
    }

    #[Then('Brain was asked to remove that link')]
    public function linkRemoved(): void
    {
        Assert::same(BrainReplies::operations($this->gateway), ['ReadMemoryParts', 'UnlinkMemories']);
        Assert::same($this->gateway->calls[1][1], ['input' => ['linkId' => self::LINK, 'context' => 'Admin MCP']]);
    }

    #[Then('Brain was asked to remove the alias by its ID')]
    public function aliasById(): void
    {
        Assert::same(BrainReplies::operations($this->gateway), ['RemoveMemoryAlias']);
        Assert::same($this->gateway->calls[0][1], ['input' => ['aliasId' => self::OLD_ALIAS, 'context' => 'Admin '
            . 'MCP']]);
    }

    #[Then('Brain was asked to change the moments and the properties')]
    public function moments(): void
    {
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'happenedFrom' => null, 'happenedTo' => '2026-12-20',
            'properties' => ['sport' => 'cycling'], 'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to change nothing')]
    public function nothingChanged(): void
    {
        Assert::same(BrainReplies::operations($this->gateway), ['ReadMemoryParts']);
    }

    #[Then('the change is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('the refusal says nothing was done before it and a further step was not tried')]
    public function refusalMessage(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->message, 'Brain refused it (INVALID_VALUE): title is too long. Stopped at: changed title.'
            . ' Nothing was done before it. 1 further step(s) were not tried.');
    }

    #[Then('Brain received no change')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $changes */
    private function change(array $changes): void
    {
        $this->lastResult->value = $this->pipelines->run(
            ChangeMemory::class,
            new Input(['memoryId' => BrainReplies::BICYCLE] + $changes),
        );
    }
}
