<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveMedia\SaveMedia;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveMediaContext implements Context
{
    private const array LINK = ['site' => 'imdb', 'url' => 'https://films.example/night-ferry'];
    private const array NEW = ['kind' => 'BOOK', 'status' => 'FINISHED', 'originalTitle' => 'Glass Orchards'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner adds the series :title, want to, with a link and its creators')]
    public function addsSeries(string $title): void
    {
        $this->run([
            'kind' => 'SERIES', 'status' => 'WANT_TO', 'englishTitle' => $title,
            'creators' => ['Ada Example'], 'links' => [self::LINK],
        ]);
    }

    #[When('the owner adds the book :title, finished, with no note')]
    public function addsBook(string $title): void
    {
        $this->run(['originalTitle' => $title, 'note' => null] + self::NEW);
    }

    #[When('the owner finished :entry in :month, rated :score')]
    public function finished(string $entry, string $month, int $score): void
    {
        $this->run([
            'id' => $entry, 'status' => 'FINISHED', 'rating' => ['score' => $score], 'finishedOn' => $month,
        ]);
    }

    #[When('the owner rates :entry :score out of :scale')]
    public function rates(string $entry, int $score, int $scale): void
    {
        $this->run(['id' => $entry, 'rating' => ['score' => $score, 'scale' => $scale]]);
    }

    #[When('the owner clears the note and the links of :entry')]
    public function clears(string $entry): void
    {
        $this->run(['id' => $entry, 'note' => null, 'links' => null]);
    }

    #[When('/^the owner adds an entry with (.+)$/')]
    public function addsWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no kind' => ['kind' => null],
            'no status' => ['status' => null],
            'no title' => ['originalTitle' => null],
            'an unknown kind' => ['kind' => 'PLAY'],
            'an unknown status' => ['status' => 'SEEN'],
            'a title of 301 characters' => ['originalTitle' => str_repeat('é', 301)],
            'a title of only spaces' => ['originalTitle' => '  '],
            'a note of two lines' => ['note' => "quiet\nslow"],
            'a note of 501 characters' => ['note' => str_repeat('é', 501)],
            'a number as note' => ['note' => 5],
            'the year 1799' => ['year' => 1799],
            'the year 2201' => ['year' => 2201],
            '31 creators' => ['creators' => array_fill(0, 31, 'Ada Example')],
            'a creator of only spaces' => ['creators' => ['Ada Example', ' ']],
            'a creator of 201 characters' => ['creators' => [str_repeat('é', 201)]],
            'a number as creator' => ['creators' => ['Ada Example', 5]],
            'one creator, not a list' => ['creators' => 'Ada Example'],
            '31 links' => ['links' => array_fill(0, 31, self::LINK)],
            'one link, not a list' => ['links' => 'https://films.example/night-ferry'],
            'a link without a site' => ['links' => [['url' => self::LINK['url']]]],
            'a link with a long site name' => ['links' => [['site' => str_repeat('a', 31)] + self::LINK]],
            'a link with a space before' => ['links' => [['site' => ' imdb'] + self::LINK]],
            'a link that goes nowhere' => ['links' => [self::LINK, ['url' => 'night-ferry'] + self::LINK]],
            'a text as link' => ['links' => ['https://films.example/night-ferry']],
            'a rating of 11' => ['rating' => ['score' => 11]],
            'a rating of 0' => ['rating' => ['score' => 0]],
            '6 stars of 5' => ['rating' => ['score' => 6, 'scale' => 5]],
            '7 out of 7' => ['rating' => ['score' => 7, 'scale' => 7]],
            'a rating of 7.5' => ['rating' => ['score' => 7.5]],
            'a number as rating' => ['rating' => 8],
            'the month 13' => ['finishedOn' => '2026-13'],
            'finished 1001 times' => ['times' => 1001],
            'the longest texts and lists' => [
                'originalTitle' => str_repeat('é', 300), 'note' => str_repeat('é', 500), 'year' => 1800,
                'creators' => array_fill(0, 30, str_repeat('é', 200)),
                'links' => array_fill(0, 30, ['site' => str_repeat('a', 30)] + self::LINK),
                'rating' => ['score' => 1], 'times' => 1000,
            ],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::NEW);
    }

    #[When('/^the owner changes the entry "([^"]*)": (.+)$/')]
    public function changesWith(string $entry, string $problem): void
    {
        $this->run(['id' => $entry] + match ($problem) {
            'nothing' => [],
            'a cleared kind' => ['kind' => null, 'note' => 'quiet'],
            'a cleared state' => ['status' => null],
            'a wrong year' => ['year' => 1],
            'a new note' => ['note' => 'quiet'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the entry is shown with where to see it')]
    public function shown(): void
    {
        Assert::eq(
            $this->last->value,
            new Reply(['entry' => MediaContext::ENTRY + ['adminPath' => '/media?entry=entry-1']]),
        );
    }

    #[Then('a new entry was sent with what was given, and nothing else')]
    public function sentNew(): void
    {
        $this->sent('SaveMedia', [
            'kind' => 'SERIES', 'status' => 'WANT_TO', 'englishTitle' => 'Night Ferry',
            'creators' => ['Ada Example'], 'links' => [self::LINK],
        ]);
    }

    #[Then('a new entry was sent without a note')]
    public function sentWithoutNote(): void
    {
        $this->sent('SaveMedia', self::NEW);
    }

    #[Then('the change of :entry was sent with its status, rating and day, and nothing else')]
    public function sentFinished(string $entry): void
    {
        $this->sent('ChangeMedia', [
            'id' => $entry, 'status' => 'FINISHED', 'rating' => ['score' => 8, 'scale' => 10],
            'finishedOn' => '2026-12',
        ]);
    }

    #[Then('the change of :entry was sent with :score out of :scale')]
    public function sentRating(string $entry, int $score, int $scale): void
    {
        $this->sent('ChangeMedia', ['id' => $entry, 'rating' => ['score' => $score, 'scale' => $scale]]);
    }

    #[Then('the change of :entry was sent with a cleared note and links')]
    public function sentCleared(string $entry): void
    {
        $this->sent('ChangeMedia', ['id' => $entry, 'note' => null, 'links' => null]);
    }

    /** @param array<string, mixed> $input */
    private function sent(string $operation, array $input): void
    {
        ksort($input);
        Assert::count($this->gateway->calls, 1);
        [$called, $variables] = $this->gateway->calls[0];
        Assert::same($called, $operation);
        Assert::isArray($variables['input']);
        ksort($variables['input']);
        Assert::same($variables, ['input' => $input]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveMedia::class, new Input($input));
    }
}
