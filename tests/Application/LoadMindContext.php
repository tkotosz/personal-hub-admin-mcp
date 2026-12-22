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

    #[Given('Brain has a core memory in force and a skill in force')]
    public function inForce(): void
    {
        $this->mind([self::core(false, true)], [self::skill(false, true)]);
    }

    #[Given('Brain has a core memory and a skill that wait for their first approval')]
    public function waiting(): void
    {
        $this->mind([self::core(true, false)], [self::skill(true, false)]);
    }

    #[Given('Brain has a skill in force with a newer version that waits')]
    public function newerWaits(): void
    {
        $this->mind([], [self::skill(true, true)]);
    }

    #[Given('Brain has no guidance')]
    public function nothing(): void
    {
        $this->mind([], []);
    }

    #[Given('/^Brain gives (no answer|skills that are odd|a row that is odd) for the mind$/')]
    public function odd(string $answer): void
    {
        match ($answer) {
            'no answer' => $this->gateway->answers['LoadMind'] = new Problem('unavailable', 'Down.'),
            'skills that are odd' => $this->gateway->answers['LoadMind'] = new Reply(['core' => [], 'skills' => 'x']),
            'a row that is odd' => $this->mind([['memoryId' => 'm', 'inForce' => null]], []),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('I load the mind')]
    public function load(): void
    {
        $this->lastResult->value = $this->pipelines->run(LoadMind::class, new Input([]));
    }

    #[Then('I get the core memory in full and the skill with when it is used')]
    public function given(): void
    {
        $reply = $this->reply();
        Assert::same($reply->data['core'], [[
            'memoryId' => 'claude/c-1', 'name' => 'Tea, not coffee', 'appliesWhen' => null, 'why' => 'taste',
            'text' => 'Offer tea.', 'newerVersionWaits' => false,
        ]]);
        Assert::same($reply->data['skills'], [[
            'memoryId' => 'claude/s-1', 'name' => 'tea', 'appliesWhen' => 'making tea', 'newerVersionWaits' => false,
        ]]);
    }

    #[Then('I get no core memory and no skill')]
    public function none(): void
    {
        Assert::same($this->reply()->data['core'], []);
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
     * @param list<array<string, mixed>> $core
     * @param list<array<string, mixed>> $skills
     */
    private function mind(array $core, array $skills): void
    {
        $this->gateway->answers['LoadMind'] = new Reply(['core' => $core, 'skills' => $skills]);
    }

    /** @return array<string, mixed> */
    private static function core(bool $waits, bool $inForce): array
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
