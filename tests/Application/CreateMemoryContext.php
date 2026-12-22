<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\CreateMemory\CreateMemory;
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

final readonly class CreateMemoryContext implements Context
{
    private const string NEW_MEMORY = 'owner/cccccccc-0000-0000-0000-000000000001';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain makes the memory :title and accepts its alias and link')]
    public function makesTheMemory(string $title): void
    {
        $this->gateway->queue['CreateMemory'] = [
            BrainReplies::done('createBrainMemory', 'a-1', ['memory' => ['id' => self::NEW_MEMORY]]),
        ];
        $this->gateway->queue['AddMemoryAlias'] = [BrainReplies::done('addBrainAlias', 'a-2')];
        $this->gateway->queue['LinkMemories'] = [BrainReplies::done('linkBrainMemories', 'a-3')];
    }

    #[Given('Brain makes the memory :title and accepts its notes and reference')]
    public function acceptsNotes(string $title): void
    {
        $this->makesTheMemory($title);
        $this->gateway->queue['AddMemoryNote'] = [
            BrainReplies::done('addBrainNote', 'a-2'), BrainReplies::done('addBrainNote', 'a-3'),
        ];
        $this->gateway->queue['AddMemoryReference'] = [BrainReplies::done('addBrainReference', 'a-4')];
    }

    #[Given('Brain makes the memory :title but refuses its alias')]
    public function refusesTheAlias(string $title): void
    {
        $this->makesTheMemory($title);
        $this->gateway->queue['AddMemoryAlias'] = [BrainReplies::refused('addBrainAlias', 'ALIAS_TAKEN', 'Already '
            . 'called that.')];
    }

    #[Given('Brain could not confirm the creation')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['CreateMemory'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[Given('no memory has the page :address')]
    public function noMemoryHas(string $address): void
    {
        $this->gateway->answers['FindByAddress'] = new Reply(['brainMemoryAt' => null]);
    }

    #[Given('the memory :title has the page :address')]
    public function memoryHas(string $title, string $address): void
    {
        $this->gateway->answers['FindByAddress'] = new Reply(['brainMemoryAt' => [
            'id' => BrainReplies::HELMET, 'kind' => 'BOOKMARK', 'title' => $title, 'deletedAt' => null,
        ]]);
    }

    #[Given('the deleted memory :title has the page :address')]
    public function deletedMemoryHas(string $title, string $address): void
    {
        $this->gateway->answers['FindByAddress'] = new Reply(['brainMemoryAt' => [
            'id' => BrainReplies::HELMET, 'kind' => 'BOOKMARK', 'title' => $title,
            'deletedAt' => '2026-12-01T10:00:00Z',
        ]]);
    }

    #[Given('Brain answers :answer about the page')]
    public function answersAboutThePage(string $answer): void
    {
        $this->gateway->answers['FindByAddress'] = match ($answer) {
            'not available' => new Problem('unavailable', 'Brain is not running.'),
            'nothing' => new Reply([]),
            'a memory without ID' => new Reply(['brainMemoryAt' => ['title' => 'Knots']]),
            'a memory without name' => new Reply(['brainMemoryAt' => ['id' => BrainReplies::HELMET]]),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('I bookmark :address as :title')]
    public function bookmark(string $address, string $title): void
    {
        $this->create([
            'kind' => 'BOOKMARK', 'title' => $title, 'origin' => 'the owner said so', 'references' => [$address],
            'properties' => ['by' => 'A sailor'],
        ]);
    }

    #[When('I create a note :title from :origin called :alias and linked to the bicycle')]
    public function createNote(string $title, string $origin, string $alias): void
    {
        $this->create([
            'kind' => 'NOTE', 'title' => $title, 'origin' => $origin, 'aliases' => [$alias],
            'linkTo' => [['memoryId' => BrainReplies::BICYCLE, 'type' => 'ABOUT']],
        ]);
    }

    #[When('I create a note :title with two notes, a place and a reference')]
    public function createWithText(string $title): void
    {
        $this->create([
            'kind' => 'NOTE', 'title' => $title, 'origin' => 'the owner said so', 'notes' => ['In the cellar.', 'New.'],
            'happenedIn' => BrainReplies::HELMET, 'references' => ['https://example.test/meter'],
        ]);
    }

    #[When('I create a topic of my own :title from :origin')]
    public function createOwnTopic(string $title, string $origin): void
    {
        $this->create(['kind' => 'TOPIC', 'mind' => 'OWN', 'title' => $title, 'origin' => $origin]);
    }

    #[When('I create a topic :title worth knowing when :appliesWhen')]
    public function createTopic(string $title, string $appliesWhen): void
    {
        $this->create([
            'kind' => 'TOPIC', 'title' => $title, 'origin' => 'the owner said so', 'appliesWhen' => $appliesWhen,
        ]);
    }

    #[When('I create a note with :problem')]
    public function createInvalid(string $problem): void
    {
        $valid = ['kind' => 'NOTE', 'title' => 'Water meter', 'origin' => 'the owner said so'];
        $this->create(match ($problem) {
            'no title' => array_diff_key($valid, ['title' => 1]),
            'no origin' => array_diff_key($valid, ['origin' => 1]),
            'a kind nobody knows' => ['kind' => 'GADGET'] + $valid,
            'a mind nobody knows' => $valid + ['mind' => 'OTHER'],
            'the mind of another agent' => $valid + ['mind' => 'GEMINI'],
            'a moment that is no date' => $valid + ['happenedFrom' => 'yesterday'],
            'properties that are a list' => $valid + ['properties' => ['a', 'b']],
            'an alias that is empty' => $valid + ['aliases' => ['  ']],
            'a link of the wrong type' => $valid + ['linkTo' => [['memoryId' => BrainReplies::BICYCLE,
            'type' => 'MERGED_INTO']]],
            'a place that is no memory' => $valid + ['happenedIn' => 'Cellar'],
            'a note that is empty' => $valid + ['notes' => [' ']],
            'an address that is empty' => $valid + ['references' => ['']],
            'a too long when it applies' => $valid + ['appliesWhen' => str_repeat('a', 201)],
            'a bookmark without a page' => ['kind' => 'BOOKMARK'] + $valid,
            'a bookmark of two pages' => ['kind' => 'BOOKMARK'] + $valid
                + ['references' => ['https://example.test/a', 'https://example.test/b']],
            'a bookmark of a file' => ['kind' => 'BOOKMARK'] + $valid + ['references' => ['hub://files/f1']],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I receive the receipt of the new memory with :count actions')]
    public function receipt(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['memoryId'], self::NEW_MEMORY);
        Assert::same($result->data['adminPath'], '/brain/memories/' . self::NEW_MEMORY);
        Assert::same($result->data['actionIds'], array_slice(['a-1', 'a-2', 'a-3', 'a-4'], 0, (int)$count));
        Assert::count($result->data['steps'], (int)$count);
        Assert::same(BrainReplies::at($result, 'steps', 0, 'what'), 'created memory ' . self::NEW_MEMORY);
    }

    #[Then('Brain was asked to create, to add the alias, then to link, in that order')]
    public function order(): void
    {
        Assert::same(BrainReplies::operations($this->gateway), ['CreateMemory', 'AddMemoryAlias', 'LinkMemories']);
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'mind' => 'OWNER', 'kind' => 'NOTE', 'title' => 'Water meter', 'origin' => 'the owner said so',
            'context' => 'Admin MCP',
        ]]);
        Assert::same($this->gateway->calls[1][1], ['input' => [
            'memoryId' => self::NEW_MEMORY, 'alias' => 'Meter', 'context' => 'Admin MCP',
        ]]);
        Assert::same($this->gateway->calls[2][1], ['input' => [
            'fromId' => self::NEW_MEMORY, 'toId' => BrainReplies::BICYCLE, 'type' => 'ABOUT', 'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to create it there, then to add both notes and the reference')]
    public function withText(): void
    {
        $on = ['memoryId' => self::NEW_MEMORY];
        $context = ['context' => 'Admin MCP'];
        $made = new Reply($this->gateway->calls[0][1]);
        Assert::same(BrainReplies::at($made, 'input', 'happenedInId'), BrainReplies::HELMET);
        Assert::same(array_slice($this->gateway->calls, 1), [
            ['AddMemoryNote', ['input' => $on + ['text' => 'In the cellar.'] + $context]],
            ['AddMemoryNote', ['input' => $on + ['text' => 'New.'] + $context]],
            ['AddMemoryReference', ['input' => $on + ['address' => 'https://example.test/meter'] + $context]],
        ]);
    }

    #[Then('Brain was asked to create it with when it is worth knowing')]
    public function withAppliesWhen(): void
    {
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'mind' => 'OWNER', 'kind' => 'TOPIC', 'title' => 'The model boat', 'origin' => 'the owner said so',
            'appliesWhen' => 'the model boat is worked on', 'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to create it in :mind')]
    public function madeIn(string $mind): void
    {
        Assert::same($this->gateway->calls[0][1], ['input' => [
            'mind' => $mind, 'kind' => 'TOPIC', 'title' => 'Prefers short answers', 'origin' => 'the owner said so',
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('Brain was asked to create a bookmark of the site :site with the page :address')]
    public function bookmarked(string $site, string $address): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        Assert::same($this->gateway->calls, [
            ['FindByAddress', ['address' => $address]],
            ['CreateMemory', ['input' => [
                'mind' => 'OWNER', 'kind' => 'BOOKMARK', 'title' => 'Knots for sailors',
                'origin' => 'the owner said so', 'properties' => ['site' => $site, 'by' => 'A sailor'],
                'context' => 'Admin MCP',
            ]]],
            ['AddMemoryReference', ['input' => [
                'memoryId' => self::NEW_MEMORY, 'address' => $address, 'context' => 'Admin MCP',
            ]]],
        ]);
    }

    #[Then('the refusal names the memory :title and says to change it')]
    public function saysToChangeIt(string $title): void
    {
        $this->assertRefusal('Memory ' . BrainReplies::HELMET . " (\"$title\") has this page already. Nothing was "
            . 'made. Add what is new to it with change_memory.');
    }

    #[Then('the refusal names the memory :title and says to undo its deletion')]
    public function saysToUndo(string $title): void
    {
        $this->assertRefusal('Memory ' . BrainReplies::HELMET . " (\"$title\") has this page already. Nothing was "
            . 'made. It was deleted: to bring it back, undo that action (list_memory_changes, undo_memory_change).');
    }

    #[Then('the creation is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('the refusal says the memory was made and the link was not tried')]
    public function refusalMessage(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->message, 'Brain refused it (ALIAS_TAKEN): Already called that. Stopped at: added alias '
            . '"Meter".'
            . ' Done before it: created memory ' . self::NEW_MEMORY . ' (action a-1). 1 further step(s) were not '
            . 'tried.');
    }

    #[Then('Brain received no creation')]
    public function nothingSent(): void
    {
        Assert::notInArray('CreateMemory', BrainReplies::operations($this->gateway));
    }

    private function assertRefusal(string $message): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->message, $message);
    }

    /** @param array<string, mixed> $input */
    private function create(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(CreateMemory::class, new Input($input));
    }
}
