<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AskOwner\AskOwner;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class AskOwnerContext implements Context
{
    private const array DELETE = [
        'label' => 'Delete it',
        'do' => [['call' => 'delete_memory', 'inputs' => ['id' => 'owner/1'], 'allowDestructive' => true]],
    ];
    private const array QUESTION = [
        'question' => 'Delete the older bookmark?',
        'choices' => [self::DELETE, ['label' => 'Leave it']],
        'key' => 'bookmarks-1',
    ];
    private const array SENT = [
        'question' => 'Delete the older bookmark?',
        'choices' => [self::DELETE, ['label' => 'Leave it', 'do' => []]],
        'key' => 'bookmarks-1',
    ];
    private const array MORE = [
        'text' => 'Both open the same page.', 'link' => '/brain/memories', 'expiresIn' => '14d', 'urgency' => 'low',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the agent asks :question, with the choice to delete it or to leave it')]
    public function asks(string $question): void
    {
        $this->run(['question' => $question] + self::QUESTION);
    }

    #[When('the agent asks :question with a text, a link, an end and an urgency')]
    public function asksInFull(string $question): void
    {
        $this->run(['question' => $question] + self::QUESTION + self::MORE);
    }

    #[When('/^the agent asks with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $leave = ['label' => 'Leave it'];
        $choice = static fn(mixed $steps): array => ['choices' => [['label' => 'Delete it', 'do' => $steps]]];
        $this->run(match ($problem) {
            'no question' => ['question' => null],
            'a question of 201 characters' => ['question' => str_repeat('é', 201)],
            'a text of 2001 characters' => ['text' => str_repeat('é', 2001)],
            'no choices' => ['choices' => null],
            'an empty list of choices' => ['choices' => []],
            'choices by name' => ['choices' => ['leave' => $leave]],
            '6 choices' => ['choices' => array_fill(0, 6, $leave)],
            'a word as second choice' => ['choices' => [$leave, 'Delete it']],
            'no label' => ['choices' => [$leave, ['do' => []]]],
            'a label of 61 characters' => ['choices' => [['label' => str_repeat('é', 61)]]],
            'steps by name' => $choice(['first' => ['stop' => true]]),
            'a word as steps' => $choice('stop'),
            '11 steps' => $choice(array_fill(0, 11, ['stop' => true])),
            'a link to another site' => ['link' => '//example.com'],
            'a link without a slash' => ['link' => 'brain/memories'],
            'a number as link' => ['link' => 7],
            'an end that is a day' => ['expiresIn' => '2027-01-15'],
            'a number as end' => ['expiresIn' => 14],
            'an unknown urgency' => ['urgency' => 'now'],
            'no key' => ['key' => null],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::QUESTION);
    }

    #[Then('the question is shown, open, with where the owner sees it')]
    public function shown(): void
    {
        Assert::eq($this->last->value, new Reply(['question' => QuestionsContext::SHOWN]));
    }

    #[Then('the question was sent with the steps of each choice')]
    public function sent(): void
    {
        Assert::same($this->gateway->calls, [['AskOwner', ['input' => self::SENT]]]);
    }

    #[Then('the question was sent with all of them')]
    public function sentInFull(): void
    {
        Assert::eq($this->gateway->calls, [['AskOwner', ['input' => self::SENT + self::MORE]]]);
    }

    #[Then('the question is refused, naming both places')]
    public function namesBoth(): void
    {
        Assert::eq($this->last->value, new Problem('invalid_input', "The question is not valid, nothing was changed:\n"
            . "- choices.0.do.0: No such action.\n- link: Not a path."));
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AskOwner::class, new Input($input));
    }
}
