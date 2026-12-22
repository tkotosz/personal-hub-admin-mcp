<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\LoadMind\LoadMind;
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

final readonly class LoadMindContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has a rule in force and a skill in force')]
    public function inForce(): void
    {
        $this->mind([self::rule(false, true)], [self::skill(false, true)]);
    }

    #[Given('Brain has a rule and a skill that wait for their first approval')]
    public function waiting(): void
    {
        $this->mind([self::rule(true, false)], [self::skill(true, false)]);
    }

    #[Given('Brain has a skill in force with a newer version that waits')]
    public function newerWaits(): void
    {
        $this->mind([], [self::skill(true, true)]);
    }

    #[Given('Brain has two memories in the core, one of them cut short')]
    public function core(): void
    {
        $this->mind([], [], [
            ['memoryId' => 'owner/m-1', 'kind' => 'TOPIC', 'title' => 'The bicycle', 'appliesWhen' => null,
                'text' => 'Its wheels are 28 inch.', 'isCut' => false],
            ['memoryId' => 'claude/m-2', 'kind' => 'NOTE', 'title' => 'The garden', 'appliesWhen' => 'in spring',
                'text' => 'Beans go by the…', 'isCut' => true],
        ]);
    }

    #[Given('Brain has no guidance')]
    public function nothing(): void
    {
        $this->mind([], []);
    }

    #[Given('/^Brain gives (no \w+|\w+ that are odd|a \w+ that is odd) for the mind$/')]
    public function odd(string $answer): void
    {
        match ($answer) {
            'no answer' => $this->gateway->answers['LoadMind'] = new Problem('unavailable', 'Down.'),
            'skills that are odd' => $this->gateway->answers['LoadMind'] = new Reply([
                'rules' => [], 'skills' => 'x', 'brainCore' => ['memories' => []],
            ]),
            'no core' => $this->gateway->answers['LoadMind'] = new Reply(['rules' => [], 'skills' => []]),
            'a core that is odd' => $this->gateway->answers['LoadMind'] = new Reply([
                'rules' => [], 'skills' => [], 'brainCore' => ['memories' => 'x'],
            ]),
            'a row that is odd' => $this->mind([['memoryId' => 'm', 'inForce' => null]], []),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('I load the mind')]
    public function load(): void
    {
        $this->lastResult->value = $this->pipelines->run(LoadMind::class, new Input([]));
    }

    #[Then('I get the rule in full and the skill with when it is used')]
    public function given(): void
    {
        $reply = $this->reply();
        Assert::same($reply->data['rules'], [[
            'memoryId' => 'claude/c-1', 'name' => 'Tea, not coffee', 'appliesWhen' => null, 'why' => 'taste',
            'text' => 'Offer tea.', 'newerVersionWaits' => false,
        ]]);
        Assert::same($reply->data['skills'], [[
            'memoryId' => 'claude/s-1', 'name' => 'tea', 'appliesWhen' => 'making tea', 'newerVersionWaits' => false,
        ]]);
    }

    #[Then('I get both as knowledge, the most useful first')]
    public function knowledge(): void
    {
        Assert::same($this->reply()->data['knowledge'], [
            ['memoryId' => 'owner/m-1', 'kind' => 'TOPIC', 'title' => 'The bicycle', 'appliesWhen' => null,
                'text' => 'Its wheels are 28 inch.', 'isCut' => false],
            ['memoryId' => 'claude/m-2', 'kind' => 'NOTE', 'title' => 'The garden', 'appliesWhen' => 'in spring',
                'text' => 'Beans go by the…', 'isCut' => true],
        ]);
    }

    #[Then('I get no knowledge')]
    public function noKnowledge(): void
    {
        Assert::same($this->reply()->data['knowledge'], []);
    }

    #[Then('I get no rule and no skill')]
    public function none(): void
    {
        Assert::same($this->reply()->data['rules'], []);
        Assert::same($this->reply()->data['skills'], []);
    }

    #[Then('the skill is listed as approved, with a newer version waiting')]
    public function newer(): void
    {
        Assert::same($this->reply()->data['skills'], [[
            'memoryId' => 'claude/s-1', 'name' => 'tea', 'appliesWhen' => 'making tea', 'newerVersionWaits' => true,
        ]]);
    }

    #[Then('/^(nothing|\d+) waits? for the owner$/')]
    public function waits(string $count): void
    {
        Assert::same($this->reply()->data['waitingForApproval'], $count === 'nothing' ? 0 : (int)$count);
        Assert::same($this->reply()->data['adminPath'], '/mind');
    }

    #[Then('the mind is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    private function reply(): Reply
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rules
     * @param list<array<string, mixed>> $skills
     * @param list<array<string, mixed>> $core
     */
    private function mind(array $rules, array $skills, array $core = []): void
    {
        $this->gateway->answers['LoadMind'] = new Reply([
            'rules' => $rules, 'skills' => $skills, 'brainCore' => ['memories' => $core],
        ]);
    }

    /** @return array<string, mixed> */
    private static function rule(bool $waits, bool $inForce): array
    {
        return ['memoryId' => 'claude/c-1', 'waits' => $waits, 'inForce' => $inForce ? [
            'name' => 'Tea, not coffee', 'appliesWhen' => null, 'why' => 'taste', 'text' => 'Offer tea.',
        ] : null];
    }

    /** @return array<string, mixed> */
    private static function skill(bool $waits, bool $inForce): array
    {
        return ['memoryId' => 'claude/s-1', 'waits' => $waits, 'inForce' => $inForce ? [
            'name' => 'tea', 'appliesWhen' => 'making tea',
        ] : null];
    }
}
