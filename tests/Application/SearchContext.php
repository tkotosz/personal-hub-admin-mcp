<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\Search\Search;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class SearchContext implements Context
{
    private const string OWN = 'claude/bbbbbbbb-0000-0000-0000-000000000001';

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    private const array CARD = [
        'service' => 'files',
        'type' => 'file',
        'documentId' => 'f1',
        'title' => 'Invoice',
        'titleParts' => [],
        'snippet' => [],
        'link' => '//outside.example',
        'date' => null,
        'foundBy' => ['WORDS'],
        'memoryLink' => null,
    ];

    #[Given('search results contain a duplicate card and unsafe links')]
    public function resultsWithDuplicates(): void
    {
        $this->finds([
            self::CARD,
            self::CARD,
            [...self::CARD, 'documentId' => 'f2', 'link' => "/ok\\\\\nInjected: true"],
        ]);
    }

    #[Given('search finds a memory, a ride with a memory about it, and an item without one')]
    public function resultsWithMemories(): void
    {
        $this->finds([
            [...self::CARD, 'service' => 'brain', 'type' => 'memory', 'title' => 'note-1',
                'documentId' => BrainReplies::BICYCLE, 'foundBy' => ['MEANING']],
            [...self::CARD, 'service' => 'activities', 'type' => 'activity', 'documentId' => 'r1',
                'title' => 'ride-1', 'memoryLink' => '/brain/memories/' . BrainReplies::HELMET,
                'foundBy' => ['WORDS', 'MEANING']],
            [...self::CARD, 'service' => 'inventory', 'type' => 'item', 'documentId' => 'i1', 'title' => 'item-1'],
        ]);
    }

    #[Given('search could not use the meaning')]
    public function meaningSkipped(): void
    {
        $this->finds([self::CARD], true);
    }

    #[Given('search answers without its :field')]
    public function incomplete(string $field): void
    {
        $answer = ['nodes' => [], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 0,
            'meaningSkipped' => false];
        unset($answer[$field]);
        $this->gateway->answers['Search'] = new Reply(['search' => $answer]);
    }

    #[Given("Brain finds the agent's own memory about invoices")]
    public function ownMemory(): void
    {
        $this->gateway->answers['SearchOwnMind'] = new Reply(['brainSearch' => ['hits' => [
            ['memory' => ['id' => self::OWN, 'kind' => 'NOTE', 'title' => 'Invoices'], 'matchedIn' => ['its title']],
        ]]]);
    }

    #[Given('Brain answers the search of the own mind with :answer')]
    public function ownMindUnusable(string $answer): void
    {
        $this->gateway->answers['SearchOwnMind'] = $answer === 'a failure'
            ? new Problem('unavailable', 'Try again later.')
            : new Reply(['brainSearch' => ['total' => 1]]);
    }

    /** @param list<array<string, mixed>> $cards */
    private function finds(array $cards, bool $meaningSkipped = false): void
    {
        $this->gateway->answers['Search'] = new Reply(['search' => [
            'nodes' => $cards,
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'],
            'totalCount' => 3,
            'meaningSkipped' => $meaningSkipped,
        ]]);
    }

    #[Given('search is unavailable')]
    public function unavailable(): void
    {
        $this->gateway->answers['Search'] = new Problem('unavailable', 'Search is down.');
    }

    #[When('the owner searches for :query')]
    public function search(string $query): void
    {
        $this->lastResult->value = $this->pipelines->run(Search::class, new Input(['query' => $query]));
    }

    #[When('the owner searches for :query with page size :size')]
    public function searchWithSize(string $query, int $size): void
    {
        $this->lastResult->value = $this->pipelines->run(
            Search::class,
            new Input(['query' => $query, 'first' => $size]),
        );
    }

    #[When('the owner searches with :narrowed')]
    public function searchNarrowed(string $narrowed): void
    {
        $this->lastResult->value = $this->pipelines->run(Search::class, new Input(['query' => 'invoice'] + match (
            $narrowed
        ) {
            'the services brain and mail' => ['services' => ['mail', 'brain']],
            'the types item and memory' => ['types' => ['item', 'memory']],
            'no services at all' => ['services' => [], 'types' => []],
            'the service bills' => ['services' => ['bills']],
            'the type item' => ['types' => ['item']],
            'a later page' => ['after' => 'next'],
            default => throw new RuntimeException("Unknown search $narrowed"),
        }));
    }

    #[Then('the cards name these memories:')]
    public function cardsNameMemories(TableNode $table): void
    {
        $named = array_map(
            static fn(array $row): array => [$row['card'], $row['memory'] === '' ? null : $row['memory']],
            $table->getHash(),
        );
        Assert::same(array_map(
            static fn(array $card): array => [$card['title'] ?? null, $card['memoryId'] ?? null],
            $this->cards(),
        ), $named);
    }

    #[Then('I am told what each card was found by')]
    public function cardsSayWhatFoundThem(): void
    {
        Assert::same(array_column($this->cards(), 'foundBy'), [['MEANING'], ['WORDS', 'MEANING'], ['WORDS']]);
    }

    #[Then('I am told the meaning was not used by the search')]
    public function toldOnlyWords(): void
    {
        Assert::true($this->reply()['meaningSkipped'] ?? null);
    }

    #[Then("the agent's own memory about invoices stands beside the cards")]
    public function ownMemoryBeside(): void
    {
        Assert::same($this->reply()['ownMemories'] ?? null, [
            ['memoryId' => self::OWN, 'kind' => 'NOTE', 'title' => 'Invoices', 'matchedIn' => ['its title']],
        ]);
        Assert::count($this->cards(), 2);
    }

    #[Then('the cards are given without own memories')]
    public function withoutOwnMemories(): void
    {
        Assert::keyExists($this->reply(), 'ownMemories');
        Assert::null($this->reply()['ownMemories']);
        Assert::count($this->cards(), 2);
    }

    #[Then('Brain was asked for the best :first on :words in :mind')]
    public function ownMindAsked(int $first, string $words, string $mind): void
    {
        Assert::same(end($this->gateway->calls), [
            'SearchOwnMind', ['words' => $words, 'mind' => $mind, 'first' => $first],
        ]);
    }

    #[Then('Brain was not asked')]
    public function ownMindNotAsked(): void
    {
        Assert::same(array_column($this->gateway->calls, 0), ['Search']);
    }

    /** @return array<string, mixed> */
    private function reply(): array
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);

        return $this->lastResult->value->data;
    }

    /** @return list<array<mixed>> */
    private function cards(): array
    {
        $cards = $this->reply()['nodes'] ?? null;
        Assert::isList($cards);
        Assert::allIsArray($cards);

        return $cards;
    }

    #[Then('one card for each record is returned with safe links only')]
    public function cardsAreSafe(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        $reply = $this->lastResult->value;
        Assert::eq($reply->data, [
            'nodes' => [
                [
                    'service' => 'files', 'type' => 'file', 'documentId' => 'f1', 'title' => 'Invoice',
                    'titleParts' => [], 'snippet' => [], 'link' => null, 'date' => null,
                    'foundBy' => ['WORDS'], 'memoryId' => null,
                ],
                [
                    'service' => 'files', 'type' => 'file', 'documentId' => 'f2', 'title' => 'Invoice',
                    'titleParts' => [], 'snippet' => [], 'link' => null, 'date' => null,
                    'foundBy' => ['WORDS'], 'memoryId' => null,
                ],
            ],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'],
            'totalCount' => 3,
            'meaningSkipped' => false,
            'ownMemories' => null,
        ]);
    }

    #[Then('the search input is refused')]
    public function badInput(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'invalid_input');
    }
    #[Then('the search is unavailable')]
    public function unavailableResult(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'unavailable');
    }
}
