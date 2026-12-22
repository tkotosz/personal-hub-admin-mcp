<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveGuidance\SaveGuidance;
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

final readonly class SaveGuidanceContext implements Context
{
    private const string MEMORY = 'claude/aaaaaaaa-0000-0000-0000-000000000001';
    private const array SKILL = [
        'role' => 'SKILL', 'name' => 'tea', 'appliesWhen' => 'making tea', 'why' => 'guests',
        'text' => 'Warm the pot.', 'origin' => 'the owner said so',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain saves the guidance')]
    public function saves(): void
    {
        $this->savedBy('a-1');
    }

    #[Given('Brain saves the guidance and nothing had to change')]
    public function savesWithoutAChange(): void
    {
        $this->savedBy(null);
    }

    #[Given('Brain refuses the guidance with :code')]
    public function refuses(string $code): void
    {
        $this->gateway->answers['SaveGuidance'] = BrainReplies::refused('saveBrainGuidance', $code);
    }

    #[Given('/^Brain gives (no confirmation|a payload without its row) after saving$/')]
    public function odd(string $answer): void
    {
        $this->gateway->answers['SaveGuidance'] = $answer === 'no confirmation'
            ? new Problem('uncertain', 'Check first.')
            : BrainReplies::done('saveBrainGuidance', 'a-1', ['guidance' => null]);
    }

    #[When('I save a new skill')]
    public function saveSkill(): void
    {
        $this->save(self::SKILL);
    }

    #[When('I change only the text of a skill')]
    public function changeText(): void
    {
        $this->save(['role' => 'SKILL', 'memoryId' => self::MEMORY, 'text' => 'Use cold water.']);
    }

    #[When('I save an existing memory as a core memory')]
    public function saveExisting(): void
    {
        $this->save(['role' => 'CORE', 'memoryId' => self::MEMORY]);
    }

    #[When('I save guidance with :problem')]
    public function saveInvalid(string $problem): void
    {
        $this->save(match ($problem) {
            'no role' => array_diff_key(self::SKILL, ['role' => 1]),
            'a role nobody knows' => ['role' => 'LAW'] + self::SKILL,
            'no name and no memory' => array_diff_key(self::SKILL, ['name' => 1]),
            'a memory that is odd' => ['memoryId' => 'tea'] + self::SKILL,
            'a name that is too long' => ['name' => str_repeat('é', 101)] + self::SKILL,
            'a text that is no text' => ['text' => ['x']] + self::SKILL,
            'an empty when' => ['appliesWhen' => ' '] + self::SKILL,
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I am told that it waits for the owner, and where it is approved')]
    public function told(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'memoryId' => self::MEMORY,
            'role' => 'SKILL',
            'name' => 'tea',
            'waitsForApproval' => true,
            'anEarlierVersionIsInForce' => false,
            'adminPath' => '/mind',
            'actionId' => 'a-1',
        ]);
    }

    #[Then('I am told that it waits for the owner, with no action to undo')]
    public function toldWithoutAction(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::true($result->data['waitsForApproval']);
        Assert::null($result->data['actionId']);
    }

    #[Then('Brain was asked to save all of it as a skill')]
    public function askedAll(): void
    {
        Assert::same($this->gateway->calls, [['SaveGuidance', ['input' => self::SKILL]]]);
    }

    #[Then('Brain was asked to change only its text')]
    public function askedText(): void
    {
        Assert::same($this->gateway->calls, [['SaveGuidance', ['input' => [
            'role' => 'SKILL', 'memoryId' => self::MEMORY, 'text' => 'Use cold water.',
        ]]]]);
    }

    #[Then('Brain was asked to save nothing')]
    public function notAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the guidance is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    private function savedBy(?string $action): void
    {
        $this->gateway->answers['SaveGuidance'] = BrainReplies::done('saveBrainGuidance', $action, ['guidance' => [
            'memoryId' => self::MEMORY, 'role' => 'SKILL', 'waits' => true, 'current' => ['name' => 'tea'],
            'inForce' => null,
        ]]);
    }

    /** @param array<string, mixed> $input */
    private function save(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(SaveGuidance::class, new Input($input));
    }
}
