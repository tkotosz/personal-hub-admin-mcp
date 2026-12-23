<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use RuntimeException;

final readonly class QuestionsContext implements Context
{
    /** A question as the automations service keeps it. */
    public const array DECISION = [
        'id' => 'question-1', 'question' => 'Delete the older bookmark?', 'status' => 'OPEN',
        'choices' => [['index' => 0, 'label' => 'Delete it'], ['index' => 1, 'label' => 'Leave it']],
        'choice' => null, 'comment' => null, 'error' => null, 'runId' => null,
        'askedAt' => '2026-12-20T10:00:00.000Z', 'expiresAt' => null, 'endedAt' => null,
    ];
    /** The same as the tools give it. */
    public const array SHOWN = [
        'id' => 'question-1', 'question' => 'Delete the older bookmark?', 'status' => 'OPEN',
        'choices' => ['Delete it', 'Leave it'], 'answer' => null, 'comment' => null, 'error' => null, 'runId' => null,
        'askedAt' => '2026-12-20T10:00:00.000Z', 'expiresAt' => null, 'endedAt' => null,
        'adminPath' => '/decisions/question-1',
    ];

    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the automations service keeps the question :question')]
    public function keeps(string $question): void
    {
        $decision = ['question' => $question] + self::DECISION;
        $this->answers(
            ['decision' => $decision, 'userErrors' => []],
            ['decision' => ['status' => 'WITHDRAWN'] + $decision, 'userErrors' => []],
        );
    }

    #[Given('the owner answered the question :question with :label, saying :comment')]
    public function answered(string $question, string $label, string $comment): void
    {
        $choice = array_search($label, self::SHOWN['choices'], true);
        $this->gateway->answers['ListQuestions'] = new Reply(['automationDecisions' => [
            'nodes' => [
                ['question' => $question, 'status' => 'ANSWERED', 'choice' => $choice, 'comment' => $comment]
                + self::DECISION,
            ],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'],
            'totalCount' => 4,
        ]]);
    }

    #[Given('the automations service finds 2 things wrong in the question')]
    public function findsProblems(): void
    {
        $this->gateway->answers['AskOwner'] = new Reply(['askAutomationDecision' => [
            'decision' => null,
            'userErrors' => [
                ['path' => ['choices', '0', 'do', '0'], 'code' => 'INVALID_QUESTION', 'message' => 'No such action.'],
                ['path' => ['link'], 'code' => 'INVALID_QUESTION', 'message' => 'Not a path.'],
            ],
        ]]);
    }

    #[Given('the automations service refuses to take the question back as :code')]
    public function refuses(string $code): void
    {
        $this->gateway->answers['WithdrawQuestion'] = new Reply(['withdrawAutomationDecision' => [
            'decision' => null, 'userErrors' => [['path' => ['id'], 'code' => $code, 'message' => 'It is over.']],
        ]]);
    }

    #[Given('/^the automations service (confirms nothing|gives no usable answer|is down) about the question$/')]
    public function fails(string $problem): void
    {
        if ($problem === 'is down') {
            foreach (['AskOwner', 'ListQuestions', 'WithdrawQuestion'] as $operation) {
                $this->gateway->answers[$operation] = new Problem('unavailable', 'Hub could not complete this.');
            }
            return;
        }
        $payload = match ($problem) {
            'confirms nothing' => ['decision' => null, 'userErrors' => []],
            'gives no usable answer' => null,
            default => throw new RuntimeException("Unknown problem $problem"),
        };
        $this->answers($payload, $payload);
        $this->gateway->answers['ListQuestions'] = new Reply(['automationDecisions' => null]);
    }

    /**
     * @param array<string, mixed>|null $asked
     * @param array<string, mixed>|null $withdrawn
     */
    private function answers(?array $asked, ?array $withdrawn): void
    {
        $this->gateway->answers['AskOwner'] = new Reply(['askAutomationDecision' => $asked]);
        $this->gateway->answers['WithdrawQuestion'] = new Reply(['withdrawAutomationDecision' => $withdrawn]);
    }
}
