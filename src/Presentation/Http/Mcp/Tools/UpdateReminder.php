<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\UpdateReminder\UpdateReminder as UpdateReminderUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class UpdateReminder implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'update_reminder';
    }

    public function description(): string
    {
        return 'Correct an open reminder of the owner: its title, day, time, repeat, whether it stays until '
            . 'answered (sticky) or ends with its day (closesItself). What is left out stays as it is. To be '
            . 'reminded later just this once, use snooze_reminder. In a series, a new repeat counts from the '
            . 'time after the current one: give date too to move the current one. The answer says when it '
            . 'alerts next (nextAlert).';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string', 'minLength' => 1],
                'occurrence' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'description' => 'The token of its current occurrence: the earliest open one in get_agenda.',
                ],
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                'date' => ['type' => 'string', 'format' => 'date'],
                'time' => [
                    'type' => ['string', 'null'],
                    'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
                    'description' => 'null: no time of day.',
                ],
                'repeat' => [
                    'type' => ['string', 'null'],
                    'minLength' => 1,
                    'description' => 'Cron day, month and weekday, for example * * 1-5; null: once only.',
                ],
                'sticky' => ['type' => 'boolean'],
                'closesItself' => [
                    'type' => 'boolean',
                    'description' => 'It ends by itself when its day is over instead of staying open as '
                        . 'overdue: for what can no longer be done after its day, such as a birthday or a name '
                        . 'day, never for a payment or a task.',
                ],
            ],
            'required' => ['id', 'occurrence'],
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
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'UpdateReminder';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['ReadReminder'];
    }

    public function useCase(): string
    {
        return UpdateReminderUseCase::class;
    }
}
