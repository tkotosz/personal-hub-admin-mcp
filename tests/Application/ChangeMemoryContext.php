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
    private const string FIRST_NOTE = 'owner/ffffffff-0000-0000-0000-000000000001';
    private const string SECOND_NOTE = 'owner/ffffffff-0000-0000-0000-000000000002';
    private const string OTHER_NOTE = 'owner/ffffffff-0000-0000-0000-000000000009';
    private const string REFERENCE = 'owner/99999999-0000-0000-0000-000000000001';
    private const string OLD_ADDRESS = 'https://example.test/old';
    private const string NEW_ADDRESS = 'https://example.test/new';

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
            'notes' => [['id' => self::FIRST_NOTE], ['id' => self::SECOND_NOTE], 'broken'],
            'references' => [['id' => self::REFERENCE, 'address' => self::OLD_ADDRESS], 'broken'],
        ]]);
        $this->gateway->queue['UnlinkMemories'] = [BrainReplies::done('unlinkBrainMemories', 'a-1')];
    }

    #[Given('the bicycle was deleted')]
    public function deleted(): void
    {
        $this->gateway->answers['ReadMemoryParts'] = new Reply(['brainMemory' => [
            'id' => BrainReplies::BICYCLE, 'deletedAt' => '2026-12-01T10:00:00.000Z', 'aliases' => [], 'links' => [],
            'notes' => [], 'references' => [],
        ]]);
    }

    #[Given('Brain tells only half of what the bicycle has')]
    public function halfTold(): void
    {
        $this->gateway->answers['ReadMemoryParts'] = new Reply(['brainMemory' => [
            'id' => BrainReplies::BICYCLE, 'deletedAt' => null, 'aliases' => [], 'links' => [], 'notes' => [],
        ]]);
    }

    #[Given('Brain accepts every change of the bicycle\'s notes and references')]
    public function acceptsNotesAndReferences(): void
    {
        $this->knowsParts();
        $this->gateway->answers['RemoveMemoryNote'] = BrainReplies::done('removeBrainNote', 'a-1');
        $this->gateway->answers['ChangeMemoryNote'] = BrainReplies::done('changeBrainNote', 'a-2');
        $this->gateway->answers['RemoveMemoryReference'] = BrainReplies::done('removeBrainReference', 'a-3');
        $this->gateway->answers['AddMemoryReference'] = BrainReplies::done('addBrainReference', 'a-4');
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

    #[When('I set when the bicycle is worth knowing to :when')]
    public function setAppliesWhen(string $when): void
    {
        $this->change(['appliesWhen' => $when === 'nothing' ? null : $when]);
    }

    #[When('I rewrite the first note of the bicycle as :text and remove the second')]
    public function rewriteAndRemove(string $text): void
    {
        $this->change([
            'changeNotes' => [['noteId' => str_replace('f', 'F', self::FIRST_NOTE), 'text' => $text]],
            'removeNotes' => [self::SECOND_NOTE],
        ]);
    }

    #[When('I rename the bicycle and rewrite a note it does not have')]
    public function rewriteMissing(): void
    {
        $this->change(['title' => 'x', 'changeNotes' => [['noteId' => self::OTHER_NOTE, 'text' => 'x']]]);
    }

    #[When('I rename the bicycle and remove a note it does not have')]
    public function removeMissing(): void
    {
        $this->change(['title' => 'x', 'removeNotes' => [self::OTHER_NOTE]]);
    }

    #[When('/^I replace the reference of the bicycle, named by its (address|ID)$/')]
    public function replaceReference(string $name): void
    {
        $this->change([
            'removeReferences' => [$name === 'ID' ? self::REFERENCE : self::OLD_ADDRESS],
            'addReferences' => [self::NEW_ADDRESS],
        ]);
    }

    #[When('I remove a reference the bicycle does not have')]
    public function removeMissingReference(): void
    {
        $this->change(['removeReferences' => [self::NEW_ADDRESS]]);
    }

    #[When('I set where the bicycle happened to the helmet\'s place')]
    public function setPlace(): void
    {
        $this->change(['happenedIn' => BrainReplies::HELMET]);
    }

    #[When('I clear where the bicycle happened')]
    public function clearPlace(): void
    {
        $this->change(['happenedIn' => null]);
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
            'an empty when it applies' => ['appliesWhen' => ' '],
            'a moment that is no date' => ['happenedTo' => 'tomorrow'],
            'an empty set of properties' => ['properties' => []],
            'an alias that is empty' => ['addAliases' => ['']],
            'too many links' => ['link' => array_fill(0, 11, ['memoryId' => BrainReplies::HELMET, 'type' => 'WITH'])],
            'a place that is no memory' => ['happenedIn' => 'Garage'],
            'a note to change without its text' => ['changeNotes' => [['noteId' => self::FIRST_NOTE]]],
            'notes to change that are no list' => ['changeNotes' => ['noteId' => self::FIRST_NOTE, 'text' => 'x']],
            'a note to remove by its text' => ['removeNotes' => ['New tires.']],
            'too many notes to remove' => ['removeNotes' => array_fill(0, 11, self::FIRST_NOTE)],
            'an address that is empty' => ['addReferences' => [' ']],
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

    #[Then('Brain was asked to change only when it is worth knowing, to :when')]
    public function appliesWhen(string $when): void
    {
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'appliesWhen' => $when === 'nothing' ? null : $when,
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to change the moments and the properties')]
    public function moments(): void
    {
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'happenedFrom' => null, 'happenedTo' => '2026-12-20',
            'properties' => ['sport' => 'cycling'], 'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to remove the second note, then to rewrite the first')]
    public function notesChanged(): void
    {
        Assert::same(array_slice($this->gateway->calls, 1), [
            ['RemoveMemoryNote', ['input' => ['noteId' => self::SECOND_NOTE, 'context' => 'Admin MCP']]],
            ['ChangeMemoryNote', ['input' => ['noteId' => self::FIRST_NOTE, 'text' => 'Tires: 32 mm',
                'context' => 'Admin MCP']]],
        ]);
    }

    #[Then('Brain was asked to remove the old reference, then to add the new one')]
    public function referenceReplaced(): void
    {
        Assert::same(array_slice($this->gateway->calls, 1), [
            ['RemoveMemoryReference', ['input' => ['referenceId' => self::REFERENCE, 'context' => 'Admin MCP']]],
            ['AddMemoryReference', ['input' => ['memoryId' => BrainReplies::BICYCLE, 'address' => self::NEW_ADDRESS,
                'context' => 'Admin MCP']]],
        ]);
    }

    #[Then('Brain was asked to set that place')]
    public function placeSet(): void
    {
        Assert::same($this->gateway->variables, ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'happenedInId' => BrainReplies::HELMET, 'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to clear the place')]
    public function placeCleared(): void
    {
        Assert::same($this->gateway->variables, ['input' => [
            'memoryId' => BrainReplies::BICYCLE, 'happenedInId' => null, 'context' => 'Admin MCP',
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
