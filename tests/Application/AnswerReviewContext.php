<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AnswerReview\AnswerReview;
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

final readonly class AnswerReviewContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    /** @param array<string, mixed>|null $rule */
    private function answered(?array $rule, int $settled): void
    {
        $this->gateway->answers['AnswerReview'] = new Reply(['answerBrainProposal' => [
            'proposal' => ['proposalId' => 'p-1', 'status' => 'DECIDED', 'outcome' => 'FORGET',
            'reasons' => ['you said so'], 'memoryId' => null],
            'rule' => $rule,
            'settled' => $settled,
            'userErrors' => [],
        ]]);
    }

    #[Given('Brain accepts the answer and the rule it remembers')]
    public function withRule(): void
    {
        $this->answered(['id' => 'r-1', 'service' => 'gmail', 'kind' => 'MAIL', 'sender' => '@shop.example.test',
            'subject' => 'invoice', 'keep' => false, 'reason' => 'answered'], 3);
    }

    #[Given('Brain accepts the answer without a rule')]
    public function withoutRule(): void
    {
        $this->answered(null, 0);
    }

    #[Given('Brain refuses the answer because the proposal is decided')]
    public function decided(): void
    {
        $this->gateway->answers['AnswerReview'] = BrainReplies::refused('answerBrainProposal', 'NOT_HELD', 'The '
            . 'proposal is decided.');
    }

    #[Given('Brain could not confirm the answer')]
    public function unconfirmed(): void
    {
        $this->gateway->answers['AnswerReview'] = new Problem('uncertain', 'Check the target before retrying.');
    }

    #[When('I answer the proposal with choice :choice and remember the domain for the subject :subject')]
    public function answerWithRule(string $choice, string $subject): void
    {
        $this->run(['proposalId' => 'p-1', 'choice' => (int)$choice, 'remember' => 'DOMAIN', 'subject' => $subject]);
    }

    #[When('I answer the proposal with choice :choice')]
    public function answer(string $choice): void
    {
        $this->run(['proposalId' => 'p-1', 'choice' => (int)$choice]);
    }

    #[When('I answer with :problem')]
    public function invalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no proposal' => ['choice' => 0],
            'a negative choice' => ['proposalId' => 'p-1', 'choice' => -1],
            'a choice that is no number' => ['proposalId' => 'p-1', 'choice' => 'first'],
            'a remembering nobody knows' => ['proposalId' => 'p-1', 'choice' => 0, 'remember' => 'EVERYONE'],
            'a subject without remembering' => ['proposalId' => 'p-1', 'choice' => 0, 'subject' => 'invoice'],
            'an empty subject' => ['proposalId' => 'p-1', 'choice' => 0, 'remember' => 'SENDER', 'subject' => ' '],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I see the proposal decided, the rule and that :count other proposals were settled')]
    public function seeRule(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['settled'], (int)$count);
        Assert::same(BrainReplies::at($result, 'proposal', 'status'), 'DECIDED');
        Assert::same(BrainReplies::at($result, 'rule', 'id'), 'r-1');
    }

    #[Then('I see the proposal decided, no rule and that :count other proposals were settled')]
    public function seeNoRule(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['settled'], (int)$count);
        Assert::same(BrainReplies::at($result, 'proposal', 'outcome'), 'FORGET');
        Assert::null($result->data['rule']);
    }

    #[Then('Brain was given the answer with its rule')]
    public function givenRule(): void
    {
        Assert::same($this->gateway->variables, ['input' => ['proposalId' => 'p-1', 'choice' => 1,
            'remember' => 'DOMAIN', 'subject' => 'invoice']]);
    }

    #[Then('the answer is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no answer')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(AnswerReview::class, new Input($input));
    }
}
