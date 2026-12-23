<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveRule\SaveRule;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SaveRuleContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner has the rule :name made')]
    public function makes(string $name): void
    {
        $this->run(['name' => $name, 'document' => RulesContext::DOCUMENT]);
    }

    #[When('the owner has the rule :rule replaced, without a word when it fails')]
    public function replaces(string $rule): void
    {
        $this->run([
            'ruleId' => $rule, 'name' => 'New ferries', 'document' => RulesContext::DOCUMENT,
            'notifyOnFailure' => false,
        ]);
    }

    #[When('the owner has a rule made that sends mail in its second step')]
    public function makesMail(): void
    {
        $this->run(['name' => 'Mail me', 'document' => [
            'trigger' => ['manual' => []],
            'steps' => [['delay' => '1h'], ['call' => 'mail_send', 'allowDestructive' => true]],
        ]]);
    }

    #[When('/^the owner has a rule made with (.+)$/')]
    public function makesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => ['name' => null],
            'a name of 201 characters' => ['name' => str_repeat('é', 201)],
            'no document' => ['document' => null],
            'no trigger' => ['document' => ['steps' => RulesContext::DOCUMENT['steps']]],
            'no steps' => ['document' => ['steps' => []] + RulesContext::DOCUMENT],
            'steps by name' => ['document' => ['steps' => ['one' => ['stop' => true]]] + RulesContext::DOCUMENT],
            'a text about failures' => ['notifyOnFailure' => 'yes'],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['name' => 'New ferries', 'document' => RulesContext::DOCUMENT]);
    }

    #[Then('a new rule was sent with its name and document, and nothing else')]
    public function sentNew(): void
    {
        Assert::eq($this->gateway->calls, [['SaveRule', ['input' => [
            'name' => 'Tell me about new ferries', 'document' => RulesContext::DOCUMENT,
        ]]]]);
    }

    #[Then('the change of the rule :rule was sent')]
    public function sentChange(string $rule): void
    {
        Assert::eq($this->gateway->calls, [['ChangeRule', ['input' => [
            'id' => $rule, 'name' => 'New ferries', 'document' => RulesContext::DOCUMENT, 'notifyOnFailure' => false,
        ]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveRule::class, new Input($input));
    }
}
