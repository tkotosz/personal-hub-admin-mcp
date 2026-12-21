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

    /** @param array<string,mixed> $arguments */
    public static function occurrence(array $arguments, ?string $until): self|Problem
    {
        foreach (['id', 'occurrence'] as $name) {
            if (!is_string($arguments[$name] ?? null) || trim($arguments[$name]) === '') {
                return new Problem('invalid_input', "$name is required.");
            }
        }
        $target = ['id' => $arguments['id'], 'occurrence' => $arguments['occurrence']];
        return $until === null
            ? new self('CompleteReminder', 'doneAutomationReminder', $target)
            : new self('SnoozeReminder', 'snoozeAutomationReminder', $target + ['until' => $until]);
    }
}
