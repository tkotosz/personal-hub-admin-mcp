<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Problem;

final readonly class ReminderChange
{
    /** @param array<string,mixed> $variables */
    private function __construct(
        public string $operation,
        public string $field,
        public array $variables,
    ) {
    }

    /** @param array<string,mixed> $definition */
    public static function create(array $definition, string $key): self
    {
        return new self('SetReminder', 'createAutomationReminder', ['definition' => $definition, 'key' => $key]);
    }

    /** @param array<string,mixed> $definition all of it: what is left out is gone */
    public static function update(string $id, string $occurrence, array $definition): self
    {
        return new self(
            'UpdateReminder',
            'updateAutomationReminder',
            ['id' => $id, 'occurrence' => $occurrence, 'definition' => $definition],
        );
    }

    /** @param array<string,mixed> $arguments */
    public static function cancel(array $arguments): self|Problem
    {
        $target = self::target($arguments);
        return $target instanceof Problem
            ? $target
            : new self('CancelReminder', 'cancelAutomationReminder', $target);
    }

    /** @param array<string,mixed> $arguments */
    public static function occurrence(array $arguments, ?string $until): self|Problem
    {
        $target = self::target($arguments);
        if ($target instanceof Problem) {
            return $target;
        }
        return $until === null
            ? new self('CompleteReminder', 'doneAutomationReminder', $target)
            : new self('SnoozeReminder', 'snoozeAutomationReminder', $target + ['until' => $until]);
    }

    /**
     * @param array<string,mixed> $arguments
     * @return array<string,mixed>|Problem
     */
    private static function target(array $arguments): array|Problem
    {
        foreach (['id', 'occurrence'] as $name) {
            if (!is_string($arguments[$name] ?? null) || trim($arguments[$name]) === '') {
                return new Problem('invalid_input', "$name is required.");
            }
        }
        return ['id' => $arguments['id'], 'occurrence' => $arguments['occurrence']];
    }
}
