<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

final readonly class MediaContext implements Context
{
    public const array ENTRY = [
        'id' => 'entry-1', 'kind' => 'SERIES', 'title' => 'Night Ferry',
        'titles' => ['hungarian' => null, 'english' => 'Night Ferry', 'original' => null],
        'format' => 'TV mini series', 'year' => 2024, 'creators' => ['Ada Example'],
        'links' => [['site' => 'imdb', 'url' => 'https://films.example/night-ferry']], 'status' => 'FINISHED',
        'rating' => ['score' => 8, 'scale' => 10, 'outOfTen' => 8], 'note' => 'quiet', 'progress' => '6/6 episodes',
        'startedOn' => '2026-02', 'finishedOn' => '2026-03-01', 'ratedOn' => null, 'times' => 1,
    ];

    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the media service has the series :title, and more of them')]
    public function has(string $title): void
    {
        $this->gateway->answers['FindMedia'] = new Reply(['mediaEntries' => [
            'nodes' => [['title' => $title, 'sourceIds' => ['imdb:tt1']] + self::ENTRY],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'],
            'totalCount' => 7,
        ]]);
    }

    #[Given('the media service saves entries')]
    public function saves(): void
    {
        $this->answersChanges(['entry' => self::ENTRY, 'userErrors' => []]);
    }

    #[Given('the media service refuses it with :code')]
    public function refuses(string $code): void
    {
        $this->answersChanges([
            'entry' => null,
            'userErrors' => [['path' => ['input'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]);
    }

    #[Given('the media service does not confirm it')]
    public function doesNotConfirm(): void
    {
        $this->answersChanges(['entry' => null, 'userErrors' => []]);
    }

    #[Given('the media service is down')]
    public function isDown(): void
    {
        $this->gateway->answers['FindMedia'] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[Given('the media service gives another answer')]
    public function givesAnother(): void
    {
        $this->gateway->answers['FindMedia'] = new Reply(['mediaEntries' => null]);
    }

    #[Then('the media service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $payload */
    private function answersChanges(array $payload): void
    {
        $this->gateway->answers['SaveMedia'] = new Reply(['createMediaEntry' => $payload]);
        $this->gateway->answers['ChangeMedia'] = new Reply(['updateMediaEntry' => $payload]);
    }
}
