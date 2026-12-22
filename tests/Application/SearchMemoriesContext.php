<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SearchMemories\SearchMemories;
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

final readonly class SearchMemoriesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain finds the bicycle by its meaning')]
    public function finds(): void
    {
        $this->gateway->answers['SearchMemories'] = new Reply(['brainSearch' => [
            'hits' => [['memory' => ['id' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle',
                'happenedFrom' => null, 'deleted' => false], 'matchedIn' => ['its meaning']]],
            'total' => 1, 'meaningSkipped' => false,
        ]]);
    }

    #[Given('Brain finds nothing and could not use the meaning')]
    public function findsNothing(): void
    {
        $this->gateway->answers['SearchMemories'] = new Reply(['brainSearch' => [
            'hits' => [], 'total' => 0, 'meaningSkipped' => true,
        ]]);
    }

    #[Given('Brain answers the search of memories with :answer')]
    public function unusable(string $answer): void
    {
        $this->gateway->answers['SearchMemories'] = $answer === 'a failure'
            ? new Problem('unavailable', 'Try again later.')
            : new Reply(['brainSearch' => ['hits' => []]]);
    }

    #[When('I search the memories for :words')]
    public function search(string $words): void
    {
        $this->run(['words' => $words]);
    }

    #[When('I search my own deleted notes of December for :words')]
    public function searchNarrowed(string $words): void
    {
        $this->run(['words' => $words, 'mind' => 'OWN', 'kind' => 'NOTE', 'happenedFrom' => '2026-12-01',
            'happenedTo' => '2026-12-31', 'deleted' => true, 'first' => 5]);
    }

    #[When('I search the memories with :problem')]
    public function invalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no words' => ['words' => ' '],
            'an unknown mind' => ['words' => 'ride', 'mind' => 'OTHER'],
            'another agent\'s mind' => ['words' => 'ride', 'mind' => 'CHATGPT'],
            'an unknown kind' => ['words' => 'ride', 'kind' => 'GADGET'],
            'a time that is none' => ['words' => 'ride', 'happenedFrom' => 'yesterday'],
            'too many at once' => ['words' => 'ride', 'first' => 51],
            'an unclear deleted' => ['words' => 'ride', 'deleted' => 'maybe'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I find the bicycle, with where it matched')]
    public function found(): void
    {
        $this->sees(['memories' => [['memoryId' => BrainReplies::BICYCLE, 'kind' => 'TOPIC', 'title' => 'Bicycle',
            'happenedFrom' => null, 'deleted' => false, 'matchedIn' => ['its meaning']]],
            'total' => 1, 'meaningSkipped' => false]);
    }

    #[Then('I find nothing and am told the meaning was not used')]
    public function foundNothing(): void
    {
        $this->sees(['memories' => [], 'total' => 0, 'meaningSkipped' => true]);
    }

    #[Then('Brain was asked to look in every mind for the first 20')]
    public function askedAll(): void
    {
        Assert::eq($this->gateway->variables, ['words' => 'what do I ride', 'mind' => 'ALL', 'deleted' => false,
            'first' => 20]);
    }

    #[Then('Brain was asked for exactly that in :mind')]
    public function askedNarrowed(string $mind): void
    {
        Assert::eq($this->gateway->variables, ['words' => 'ride', 'mind' => $mind, 'deleted' => true,
            'kind' => 'NOTE', 'happenedFrom' => '2026-12-01', 'happenedTo' => '2026-12-31', 'first' => 5]);
    }

    #[Then('the search of memories is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain was asked for no memories')]
    public function notAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $expected */
    private function sees(array $expected): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, $expected);
    }

    /** @param array<string, mixed> $search */
    private function run(array $search): void
    {
        $this->lastResult->value = $this->pipelines->run(SearchMemories::class, new Input($search));
    }
}
