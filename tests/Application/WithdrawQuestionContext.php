<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\WithdrawQuestion\WithdrawQuestion;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class WithdrawQuestionContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the agent takes the question :id back')]
    public function takesBack(string $id): void
    {
        $this->run(['questionId' => $id]);
    }

    #[When('the agent takes a question back without naming it')]
    public function takesNoneBack(): void
    {
        $this->run([]);
    }

    #[Then('the question is shown, taken back')]
    public function shown(): void
    {
        Assert::eq(
            $this->last->value,
            new Reply(['question' => ['status' => 'WITHDRAWN'] + QuestionsContext::SHOWN]),
        );
    }

    #[Then('the automations service was asked to take back :id, and nothing else')]
    public function asked(string $id): void
    {
        Assert::eq($this->gateway->calls, [['WithdrawQuestion', ['id' => $id]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(WithdrawQuestion::class, new Input($input));
    }
}
