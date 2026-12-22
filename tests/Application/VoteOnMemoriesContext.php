<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\VoteOnMemories\VoteOnMemories;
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

final readonly class VoteOnMemoriesContext implements Context
{
    private const array UP = ['memoryId' => BrainReplies::BICYCLE, 'vote' => 'UP'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain counts the votes')]
    public function counts(): void
    {
        $this->answer([
            ['memoryId' => BrainReplies::BICYCLE, 'score' => 2.5, 'inCore' => true],
            ['memoryId' => BrainReplies::HELMET, 'score' => -1.0, 'inCore' => false],
        ], []);
    }

    #[Given('Brain counts the vote on the bicycle and refuses the one on the helmet')]
    public function countsOne(): void
    {
        $this->answer([['memoryId' => BrainReplies::BICYCLE, 'score' => 2.5, 'inCore' => true]], [[
            'path' => ['input', 'votes', '1'], 'code' => 'CANT_BE_IN_THE_CORE', 'message' => 'It is a mail.',
        ]]);
    }

    #[Given('Brain refuses all the votes')]
    public function refusesAll(): void
    {
        $this->answer([], [['path' => null, 'code' => 'NOT_A_VOTER', 'message' => 'Not you.']]);
    }

    #[Given('Brain answers the votes with :answer')]
    public function unusable(string $answer): void
    {
        $this->gateway->answers['VoteOnMemories'] = match ($answer) {
            'a failure' => new Problem('unavailable', 'Try again later.'),
            'nothing usable' => new Reply([]),
            'no list of what counted' => new Reply(['voteOnBrainMemories' => ['userErrors' => []]]),
            'no list of refusals' => new Reply(['voteOnBrainMemories' => ['counted' => []]]),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('I vote the bicycle up with a reason and the helmet down')]
    public function voteOnBoth(): void
    {
        $this->vote([
            self::UP + ['reason' => 'It named the wheel size.'],
            ['memoryId' => BrainReplies::HELMET, 'vote' => 'DOWN'],
        ]);
    }

    #[When('I give the bicycle 5 starting votes')]
    public function start(): void
    {
        $this->vote([self::UP + ['startingVotes' => 5]]);
    }

    #[When('I vote with :what')]
    public function voteWith(string $what): void
    {
        $this->vote(match ($what) {
            'no votes' => [],
            'votes that are no list' => 'UP',
            '50 votes' => array_fill(0, 50, self::UP),
            '51 votes' => array_fill(0, 51, self::UP),
            'a vote that is no vote' => [self::UP, 'UP'],
            'a memory named by its title' => [['memoryId' => 'Bicycle', 'vote' => 'UP']],
            'a vote neither up nor down' => [['memoryId' => BrainReplies::BICYCLE, 'vote' => 'up']],
            'an empty reason' => [self::UP + ['reason' => ' ']],
            'a reason of 301 characters' => [self::UP + ['reason' => str_repeat('é', 301)]],
            'no starting votes' => [self::UP + ['startingVotes' => 0]],
            '6 starting votes' => [self::UP + ['startingVotes' => 6]],
            'starting votes that are a text' => [self::UP + ['startingVotes' => '3']],
            default => throw new RuntimeException("Unknown votes $what"),
        });
    }

    #[Then('I get the score of both, and that the bicycle is in the core')]
    public function bothScores(): void
    {
        Assert::same($this->reply()->data, [
            'counted' => [
                ['memoryId' => BrainReplies::BICYCLE, 'score' => 2.5, 'inTheCore' => true],
                ['memoryId' => BrainReplies::HELMET, 'score' => -1.0, 'inTheCore' => false],
            ],
            'refused' => [],
        ]);
    }

    #[Then('I get the score of the bicycle, and why the helmet\'s vote was refused')]
    public function oneScore(): void
    {
        Assert::same($this->reply()->data, [
            'counted' => [['memoryId' => BrainReplies::BICYCLE, 'score' => 2.5, 'inTheCore' => true]],
            'refused' => [[
                'memoryId' => BrainReplies::HELMET, 'why' => 'Brain refused it (CANT_BE_IN_THE_CORE): It is a mail.',
            ]],
        ]);
    }

    #[Then('Brain was asked to count both votes')]
    public function bothAsked(): void
    {
        Assert::same($this->gateway->calls, [['VoteOnMemories', ['input' => ['votes' => [
            ['memoryId' => BrainReplies::BICYCLE, 'up' => true, 'reason' => 'It named the wheel size.'],
            ['memoryId' => BrainReplies::HELMET, 'up' => false],
        ]]]]]);
    }

    #[Then('Brain was asked to count 5 starting votes for the bicycle')]
    public function startingAsked(): void
    {
        Assert::same($this->gateway->variables, ['input' => ['votes' => [
            ['memoryId' => BrainReplies::BICYCLE, 'up' => true, 'starting' => 5],
        ]]]);
    }

    #[Then('Brain was asked to count 50 votes')]
    public function allAsked(): void
    {
        Assert::same($this->gateway->variables, ['input' => ['votes' => array_fill(
            0,
            50,
            ['memoryId' => BrainReplies::BICYCLE, 'up' => true],
        )]]);
    }

    #[Then('Brain was asked to count nothing')]
    public function nothingAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the voting is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    private function vote(mixed $votes): void
    {
        $this->lastResult->value = $this->pipelines->run(VoteOnMemories::class, new Input(['votes' => $votes]));
    }

    private function reply(): Reply
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $counted
     * @param list<array<string, mixed>> $errors
     */
    private function answer(array $counted, array $errors): void
    {
        $this->gateway->answers['VoteOnMemories'] = new Reply([
            'voteOnBrainMemories' => ['counted' => $counted, 'userErrors' => $errors],
        ]);
    }
}
