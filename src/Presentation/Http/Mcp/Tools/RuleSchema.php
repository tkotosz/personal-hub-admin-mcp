<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

/** The schemas the rule tools share. */
final class RuleSchema
{
    /** @return array<string, mixed> a rule in a list */
    public static function rule(): array
    {
        return InventorySchema::record(self::ruleFields());
    }

    /** @return array<string, mixed> a rule with what it does */
    public static function wholeRule(): array
    {
        return InventorySchema::record([
            ...self::ruleFields(),
            'notifyOnFailure' => ['type' => 'boolean'],
            'document' => ['type' => 'object'],
        ]);
    }

    /** @return array<string, mixed> a run in a list */
    public static function run(): array
    {
        return InventorySchema::record(self::runFields());
    }

    /** @return array<string, mixed> a run with its steps */
    public static function wholeRun(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            ...self::runFields(),
            'resumeAt' => $text,
            'waitingFor' => self::anything('The events it waits for.'),
            'trigger' => self::anything('What started it: an event with its data, a schedule, or by hand.'),
            'steps' => InventorySchema::listOf(InventorySchema::record([
                'stepId' => $text,
                'kind' => $text,
                'status' => $text,
                'inputs' => self::anything('What it was given.'),
                'result' => self::anything('What it gave.'),
                'error' => $text,
                'attempts' => ['type' => 'integer'],
                'startedAt' => $text,
                'finishedAt' => $text,
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    public static function document(string $description): array
    {
        return ['type' => 'object', 'required' => ['trigger', 'steps'], 'description' => $description];
    }

    /** @return array<string, mixed> any value */
    public static function anything(string $description): array
    {
        return ['description' => $description];
    }

    /** @return array<string, array<string, mixed>> */
    private static function ruleFields(): array
    {
        $text = InventorySchema::textOrNull();

        return [
            'id' => $text,
            'name' => $text,
            'enabled' => ['type' => 'boolean'],
            'pausedReason' => $text,
            'triggerKind' => $text,
            'triggerEvent' => $text,
            'nextStart' => $text,
            'scheduleWarning' => $text,
            'updatedAt' => $text,
            'adminPath' => $text,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function runFields(): array
    {
        $text = InventorySchema::textOrNull();

        return [
            'id' => $text,
            'ruleId' => $text,
            'ruleName' => $text,
            'status' => $text,
            'startedAt' => $text,
            'finishedAt' => $text,
            'error' => $text,
            'adminPath' => $text,
        ];
    }
}
