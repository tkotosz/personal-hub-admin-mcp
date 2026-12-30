<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SetReminder\SetReminder as SetReminderUseCase;
use App\Presentation\Http\Mcp\Tool;

final class SetReminder implements Tool
{
    public function name(): string
    {
        return 'set_reminder';
    }

    public function description(): string
    {
        return 'Create a reminder for a local date and time in the configured owner time zone. Reuse '
            . 'key to make a retry safe.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                'date' => ['type' => 'string', 'format' => 'date'],
                'time' => [
                    'type' => 'string',
                    'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
                ],
                'type' => ['type' => 'string', 'enum' => ['at', 'event', 'deadline']],
                'repeat' => [
                    'type' => 'string',
                    'description' => 'Cron day, month and weekday, for example * * 1-5',
                ],
                'context' => [
                    'type' => 'string',
                    'description' => 'Optional explicit subject reference',
                ],
                'sticky' => ['type' => 'boolean'],
                'closesItself' => [
                    'type' => 'boolean',
                    'description' => 'It ends by itself when its day is over instead of staying open as '
                        . 'overdue: for what can no longer be done after its day, such as a birthday or a name '
                        . 'day, never for a payment or a task.',
                ],
                'key' => ['type' => 'string', 'minLength' => 1],
            ],
            'required' => ['title', 'date', 'key'],
            'additionalProperties' => false,
        ];
    }

    public function outputSchema(): array
    {
        return ReminderSchema::receipt();
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'SetReminder';
    }

    public function useCase(): string
    {
        return SetReminderUseCase::class;
    }
}
