<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindMedia\FindMedia;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class FindMediaContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner looks for :words among finished series rated 8 or more since :day, the best first')]
    public function looksFor(string $words, string $day): void
    {
        $this->run([
            'words' => $words, 'kinds' => ['SERIES'], 'statuses' => ['FINISHED'], 'minRating' => 8,
            'finishedFrom' => $day, 'order' => 'RATING', 'first' => 50,
        ]);
    }

    #[When('the owner looks at all media')]
    public function looksAtAll(): void
    {
        $this->run([]);
    }

    #[When('the owner looks at the :count after :cursor')]
    public function looksFurther(int $count, string $cursor): void
    {
        $this->run(['first' => $count, 'after' => $cursor]);
    }

    #[When('/^the owner looks for media with (.+)$/')]
    public function looksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'an unknown kind' => ['kinds' => ['MOVIE', 'PLAY']],
            'no kinds' => ['kinds' => []],
            'one kind, not a list' => ['kinds' => 'MOVIE'],
            'a number as a kind' => ['kinds' => ['MOVIE', 1]],
            'an unknown status' => ['statuses' => ['SEEN']],
            'a rating of 11' => ['minRating' => 11],
            'only a month' => ['finishedFrom' => '2026-01'],
            'an unknown order' => ['order' => 'YEAR'],
            'a page of 51' => ['first' => 51],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the series :title is shown with where to see it, one of 7, and where the next page starts')]
    public function shown(string $title): void
    {
        Assert::eq($this->last->value, new Reply([
            'entries' => [['title' => $title] + MediaContext::ENTRY + ['adminPath' => '/media?entry=entry-1']],
            'totalCount' => 7,
            'nextCursor' => 'cursor-2',
        ]));
    }

    #[Then('the media service was asked for exactly that')]
    public function askedForThat(): void
    {
        Assert::eq($this->gateway->calls, [['FindMedia', [
            'text' => 'ferry', 'kinds' => ['SERIES'], 'statuses' => ['FINISHED'], 'minOutOfTen' => 8,
            'finishedFrom' => '2026-01-01', 'order' => 'RATING', 'first' => 50,
        ]]]);
    }

    #[Then('the media service was asked for the first 20 as they were added')]
    public function askedForAll(): void
    {
        Assert::eq($this->gateway->calls, [['FindMedia', ['first' => 20, 'order' => 'ADDED']]]);
    }

    #[Then('the media service was asked for the first :count after :cursor')]
    public function askedForMore(int $count, string $cursor): void
    {
        Assert::eq($this->gateway->calls, [
            ['FindMedia', ['first' => $count, 'after' => $cursor, 'order' => 'ADDED']],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindMedia::class, new Input($input));
    }
}
