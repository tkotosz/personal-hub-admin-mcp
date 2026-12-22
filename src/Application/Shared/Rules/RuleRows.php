<?php

declare(strict_types=1);

namespace App\Application\Shared\Rules;

use App\Application\Shared\Fields;

/** Rules and their runs, as the tools give them. */
final readonly class RuleRows
{
    private const array RULE = [
        'id', 'name', 'enabled', 'pausedReason', 'triggerKind', 'triggerEvent', 'nextStart', 'scheduleWarning',
        'updatedAt',
    ];
    private const array RUN = ['id', 'ruleId', 'ruleName', 'status', 'startedAt', 'finishedAt', 'error'];

    /**
     * @param array<mixed> $rule
     * @return array<string, mixed>
     */
    public static function rule(array $rule): array
    {
        return Fields::only($rule, self::RULE) + ['adminPath' => self::adminPath('rule', $rule)];
    }

    /**
     * @param array<mixed> $run
     * @return array<string, mixed>
     */
    public static function run(array $run): array
    {
        return Fields::only($run, self::RUN) + ['adminPath' => self::adminPath('run', $run)];
    }

    /**
     * The runs of a page, or none when it can't be read.
     *
     * @return list<array<string, mixed>>
     */
    public static function runs(mixed $page): array
    {
        $nodes = is_array($page) && is_array($page['nodes'] ?? null) ? $page['nodes'] : [];

        return array_map(self::run(...), array_values(array_filter($nodes, is_array(...))));
    }

    /** @param array<mixed> $row */
    private static function adminPath(string $what, array $row): ?string
    {
        $id = $row['id'] ?? null;

        return is_string($id) ? "/automations?$what=" . rawurlencode($id) : null;
    }
}
