<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListQuestions\ListQuestions;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListQuestionsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the agent asks for its questions')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[When('the agent asks for the :count open questions after :cursor')]
    public function asksFurther(int $count, string $cursor): void
    {
        $this->run(['status' => 'OPEN', 'first' => $count, 'after' => $cursor]);
    }

    #[When('/^the agent asks for its questions with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'an unknown status' => ['status' => 'LOST'],
            'a page of 0' => ['first' => 0],
            'a page of 51' => ['first' => 51],
            'an empty cursor' => ['after' => ' '],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the question is listed as answered :label with :comment, one of 4, and where the next page starts')]
    public function listed(string $label, string $comment): void
    {
        Assert::eq($this->last->value, new Reply([
            'questions' => [
                ['status' => 'ANSWERED', 'answer' => $label, 'comment' => $comment] + QuestionsContext::SHOWN,
            ],
            'totalCount' => 4,
            'nextCursor' => 'cursor-2',
        ]));
    }

    #[Then('the automations service was asked for the first 20 questions')]
    public function askedForFirst(): void
    {
        Assert::eq($this->gateway->calls, [['ListQuestions', ['first' => 20]]]);
    }

    #[Then('the automations service was asked for the first :count open questions after :cursor')]
    public function askedForMore(int $count, string $cursor): void
    {
        Assert::eq(
            $this->gateway->calls,
            [['ListQuestions', ['status' => 'OPEN', 'first' => $count, 'after' => $cursor]]],
        );
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListQuestions::class, new Input($input));
    }
}
