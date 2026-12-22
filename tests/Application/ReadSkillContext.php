<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReadSkill\ReadSkill;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ReadSkillContext implements Context
{
    private const array APPROVED = [
        'name' => 'tea', 'appliesWhen' => 'making tea', 'why' => null, 'text' => 'Warm the pot.',
    ];
    private const array WAITING = [
        'name' => 'tea', 'appliesWhen' => 'making tea', 'why' => null, 'text' => 'Use cold water.',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has the skill "tea" in force')]
    public function inForce(): void
    {
        $this->rows(self::row('claude/s-1', false, self::APPROVED, self::APPROVED));
    }

    #[Given('Brain has the skill "tea" in force with a newer version that waits')]
    public function newerWaits(): void
    {
        $this->rows(self::row('claude/s-1', true, self::APPROVED, self::WAITING));
    }

    #[Given('Brain has the skill "tea" waiting for its first approval')]
    public function waiting(): void
    {
        $this->rows(self::row('claude/s-1', true, null, self::WAITING));
    }

    #[Given('Brain has the skill "tea" in force, and another that waits to be called "tea"')]
    public function twoOfThem(): void
    {
        $this->rows(
            self::row('claude/s-2', true, null, self::WAITING),
            self::row('claude/s-1', false, self::APPROVED, self::APPROVED),
        );
    }

    #[Given('Brain has no such skill')]
    public function noSkill(): void
    {
        $this->rows();
    }

    #[Given('Brain gives a skill that is odd')]
    public function odd(): void
    {
        $this->rows(['current' => null] + self::row('claude/s-1', false, self::APPROVED, self::APPROVED));
    }

    #[When('I read the skill :name')]
    public function read(string $name): void
    {
        $this->lastResult->value = $this->pipelines->run(ReadSkill::class, new Input(['name' => $name]));
    }

    #[Then('I get its approved text, and nothing that waits')]
    public function approvedOnly(): void
    {
        $this->given(self::APPROVED, null);
    }

    #[Then('I get its approved text, and the waiting text apart')]
    public function both(): void
    {
        $this->given(self::APPROVED, self::WAITING);
    }

    #[Then('I get no text to follow, and the waiting text apart')]
    public function waitingOnly(): void
    {
        $this->given(null, self::WAITING);
    }

    #[Then('Brain was asked for the skill :name')]
    public function asked(string $name): void
    {
        Assert::same($this->gateway->calls, [['ReadSkill', ['name' => $name]]]);
    }

    #[Then('Brain was asked for no skill')]
    public function notAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the skill is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    /**
     * @param array<string, mixed>|null $skill
     * @param array<string, mixed>|null $waiting
     */
    private function given(?array $skill, ?array $waiting): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, [
            'memoryId' => 'claude/s-1',
            'approvedAt' => $skill === null ? null : '2026-12-20T10:00:00.000Z',
            'skill' => $skill,
            'notApproved' => $waiting,
        ]);
    }

    /** @param array<string, mixed> ...$rows */
    private function rows(array ...$rows): void
    {
        $this->gateway->answers['ReadSkill'] = new Reply(['brainGuidance' => array_values($rows)]);
    }

    /**
     * @param array<string, mixed>|null $inForce
     * @param array<string, mixed> $current
     * @return array<string, mixed>
     */
    private static function row(string $id, bool $waits, ?array $inForce, array $current): array
    {
        return [
            'memoryId' => $id,
            'waits' => $waits,
            'approvedAt' => $inForce === null ? null : '2026-12-20T10:00:00.000Z',
            'inForce' => $inForce,
            'current' => $current,
        ];
    }
}
