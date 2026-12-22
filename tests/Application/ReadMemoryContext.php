<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReadMemory\ReadMemory;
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

final readonly class ReadMemoryContext implements Context
{
    private const string OWN = 'claude/aaaaaaaa-0000-0000-0000-000000000009';
    private const string PLACE = 'owner/aaaaaaaa-0000-0000-0000-000000000003';
    private const string AT = '2026-12-01T10:00:00.000Z';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has the bicycle with a note, another name, a link and a reference')]
    public function bicycle(): void
    {
        $this->answer([
            'origin' => 'the owner said so', 'happenedFrom' => self::AT,
            'happenedIn' => ['id' => self::PLACE, 'kind' => 'PLACE', 'title' => 'Garage', 'deleted' => false],
            'properties' => ['color' => 'red'],
            'aliases' => [['id' => 'owner/alias', 'name' => 'Bike']],
            'notes' => [['id' => 'owner/note', 'text' => 'New tires.', 'madeBy' => 'CLAUDE', 'writtenAt' => self::AT]],
            'references' => [['id' => 'owner/reference', 'address' => 'https://example.test/bike', 'smallCopy' => [],
                'goneAt' => null, 'brokenAt' => null], 'broken'],
            'links' => [['type' => 'WITH', 'status' => 'CONFIRMED', 'outgoing' => true, 'other' => [
                'id' => BrainReplies::HELMET, 'kind' => 'TOPIC', 'title' => 'Helmet', 'deleted' => false]]],
            'happenedHere' => [['id' => self::PLACE, 'kind' => 'NOTE', 'title' => 'Ride', 'happenedFrom' => self::AT]],
            'happenedHereCount' => 1,
        ]);
    }

    #[Given('Brain has a memory of Claude\'s own with only a title')]
    public function bareMemory(): void
    {
        $this->answer(['id' => self::OWN, 'title' => 'Short answers', 'properties' => []]);
    }

    #[Given('Brain has the bicycle, deleted')]
    public function deleted(): void
    {
        $this->answer(['deletedAt' => self::AT]);
    }

    #[Given('Brain has no such memory')]
    public function missing(): void
    {
        $this->gateway->answers['ReadMemory'] = new Reply(['brainMemory' => null]);
    }

    #[Given('Brain answers the reading with :answer')]
    public function unusable(string $answer): void
    {
        match ($answer) {
            'another memory' => $this->answer(['id' => BrainReplies::HELMET]),
            'nothing usable' => $this->gateway->answers['ReadMemory'] = new Reply([]),
            'a failure' => $this->gateway->answers['ReadMemory'] = new Problem('unavailable', 'Try again later.'),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('I read the bicycle')]
    public function readBicycle(): void
    {
        $this->read(BrainReplies::BICYCLE);
    }

    #[When('I read that memory of Claude\'s own')]
    public function readOwn(): void
    {
        $this->read(self::OWN);
    }

    #[When('I read a memory by its title')]
    public function readByTitle(): void
    {
        $this->read('Bicycle');
    }

    #[Then('I see its note, its other name, its link and its reference, each with its ID')]
    public function everything(): void
    {
        Assert::eq($this->seen(), [
            'memoryId' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle',
            'adminPath' => '/brain/memories/' . BrainReplies::BICYCLE, 'deletedAt' => null, 'why' => null,
            'appliesWhen' => null, 'origin' => 'the owner said so', 'evidence' => null, 'happenedFrom' => self::AT,
            'happenedTo' => null,
            'happenedIn' => ['memoryId' => self::PLACE, 'kind' => 'PLACE', 'title' => 'Garage', 'deleted' => false],
            'properties' => ['color' => 'red'],
            'notes' => [['noteId' => 'owner/note', 'text' => 'New tires.', 'madeBy' => 'CLAUDE',
                'writtenAt' => self::AT]],
            'aliases' => [['aliasId' => 'owner/alias', 'name' => 'Bike']],
            'links' => [['type' => 'WITH', 'outgoing' => true, 'status' => 'CONFIRMED',
                'memoryId' => BrainReplies::HELMET, 'kind' => 'TOPIC', 'title' => 'Helmet', 'deleted' => false]],
            'references' => [['referenceId' => 'owner/reference', 'address' => 'https://example.test/bike',
                'smallCopy' => (object)[], 'goneAt' => null, 'brokenAt' => null]],
            'happenedHere' => [['memoryId' => self::PLACE, 'kind' => 'NOTE', 'title' => 'Ride',
                'happenedFrom' => self::AT]],
            'happenedHereCount' => 1,
        ]);
    }

    #[Then('Brain was told that the bicycle was opened')]
    public function openingTold(): void
    {
        // no answer is set for it: the memory was read all the same
        Assert::same($this->gateway->calls, [
            ['ReadMemory', ['id' => BrainReplies::BICYCLE]],
            ['CountMemoryOpening', ['input' => ['memoryId' => BrainReplies::BICYCLE]]],
        ]);
    }

    #[Then('Brain was told of no opening')]
    public function noOpeningTold(): void
    {
        Assert::same(BrainReplies::operations($this->gateway), ['ReadMemory']);
    }

    #[Then('I see its title and that it has nothing else')]
    public function nothingElse(): void
    {
        $seen = $this->seen();
        Assert::same($seen['title'], 'Short answers');
        Assert::eq($seen['properties'], (object)[]);
        foreach (['notes', 'aliases', 'links', 'references', 'happenedHere'] as $part) {
            Assert::same($seen[$part], []);
        }
        Assert::null($seen['happenedIn']);
        Assert::same($seen['happenedHereCount'], 0);
    }

    #[Then('I see when it was deleted')]
    public function deletedAt(): void
    {
        Assert::same($this->seen()['deletedAt'], self::AT);
    }

    #[Then('the reading is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain was not asked for a memory')]
    public function notAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @return array<string, mixed> */
    private function seen(): array
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);

        return $result->data;
    }

    private function read(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(ReadMemory::class, new Input(['memoryId' => $id]));
    }

    /** @param array<string, mixed> $memory */
    private function answer(array $memory): void
    {
        $this->gateway->answers['ReadMemory'] = new Reply(['brainMemory' => $memory + [
            'id' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle', 'deletedAt' => null,
        ]]);
    }
}
