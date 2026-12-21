<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\Search\Search;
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

final class SearchContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('search results contain a duplicate card and unsafe links')]
    public function resultsWithDuplicates(): void
    {
        $card = [
            'service' => 'files',
            'type' => 'file',
            'documentId' => 'f1',
            'title' => 'Invoice',
            'titleParts' => [],
            'snippet' => [],
            'link' => '//outside.example',
            'date' => null,
        ];
        $this->gateway->answers['Search'] = new Reply([
            'search' => [
                'nodes' => [
                    $card,
                    $card,
                    [...$card, 'documentId' => 'f2', 'link' => "/ok\\\\\nInjected: true"],
                ],
                'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'],
                'totalCount' => 3,
            ],
        ]);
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
                ],
                [
                    'service' => 'files', 'type' => 'file', 'documentId' => 'f2', 'title' => 'Invoice',
                    'titleParts' => [], 'snippet' => [], 'link' => null, 'date' => null,
                ],
            ],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next'],
            'totalCount' => 3,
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
