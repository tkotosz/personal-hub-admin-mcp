<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Gateway;
use App\Domain\Problem;

/**
 * Runs memory steps one after the other, and stops at the first one that is refused or cannot be
 * confirmed. The problem then says what was done before it, with the action of each (to undo it
 * by), and how many steps were not tried.
 */
final readonly class RunSteps
{
    public const string CONTEXT = 'Admin MCP';

    public function __construct(private Gateway $gateway)
    {
    }

    public function once(MemoryStep $step): Applied|Problem
    {
        $payload = BrainPayload::read(
            $this->gateway->execute($step->operation, ['input' => $step->input + ['context' => self::CONTEXT]]),
            $step->field,
            true,
        );
        if ($payload instanceof Problem) {
            return $payload;
        }
        $action = $payload['actionId'] ?? null;

        return new Applied($step->what, is_string($action) && trim($action) !== '' ? $action : null, $payload);
    }

    /**
     * @param list<MemoryStep> $steps
     * @param list<Applied> $done what was done before these steps
     */
    public function all(array $steps, array $done = []): Done|Problem
    {
        foreach ($steps as $index => $step) {
            $applied = $this->once($step);
            if ($applied instanceof Problem) {
                return self::stopped($applied, $step, $done, count($steps) - $index - 1);
            }
            $done[] = $applied;
        }

        return new Done($done);
    }

    /** @param list<Applied> $done */
    public static function stopped(Problem $problem, MemoryStep $step, array $done, int $notTried): Problem
    {
        $before = array_map(
            static fn(Applied $applied): string => $applied->what
                . ($applied->actionId === null ? '' : " (action {$applied->actionId})"),
            $done,
        );

        return new Problem($problem->kind, $problem->message . " Stopped at: {$step->what}."
            . ($before === [] ? ' Nothing was done before it.' : ' Done before it: ' . implode('; ', $before) . '.')
            . ($notTried === 0 ? '' : " $notTried further step(s) were not tried."));
    }
}
