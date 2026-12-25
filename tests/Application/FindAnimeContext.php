<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindAnime\FindAnime;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class FindAnimeContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the anime service finds :found but not :missing')]
    public function finds(string $found, string $missing): void
    {
        $this->gateway->answers['FindAnime'] = new Reply(['animeSearch' => [
            'titles' => [
                ['title' => $found, 'matches' => [AnimeReplies::MATCH + ['synopsis' => 'Not asked for.']]],
                ['title' => $missing, 'matches' => []],
            ],
            'userErrors' => [],
        ]]);
    }

    #[Given('the anime service answers without the titles')]
    public function answersWithout(): void
    {
        $this->gateway->answers['FindAnime'] = new Reply(['animeSearch' => ['userErrors' => []]]);
    }

    #[When('the agent looks for the anime :titles')]
    public function looksFor(string $titles): void
    {
        $this->find(['titles' => explode(', ', $titles)]);
    }

    #[When('/^the agent looks for (no titles|an empty list|26 titles|a title that is empty)$/')]
    public function looksForInvalid(string $titles): void
    {
        $this->find(match ($titles) {
            'no titles' => [],
            'an empty list' => ['titles' => []],
            '26 titles' => ['titles' => array_fill(0, 26, 'Lantern Harbor')],
            default => ['titles' => ['Lantern Harbor', ' ']],
        });
    }

    #[Then(':found has its match, and :missing has none')]
    public function hasItsMatch(string $found, string $missing): void
    {
        Assert::eq($this->last->value, new Reply(['titles' => [
            ['title' => $found, 'matches' => [AnimeReplies::MATCH]],
            ['title' => $missing, 'matches' => []],
        ]]));
    }

    #[Then('the anime service was asked for :titles')]
    public function wasAskedFor(string $titles): void
    {
        Assert::same($this->gateway->calls, [['FindAnime', ['titles' => explode(', ', $titles)]]]);
    }

    /** @param array<string, mixed> $input */
    private function find(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindAnime::class, new Input($input));
    }
}
