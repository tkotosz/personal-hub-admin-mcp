<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\CancelReminder\CancelReminder as CancelReminderUseCase;
use App\Presentation\Http\Mcp\Tool;

final class CancelReminder implements Tool
{
    public function name(): string
    {
        return 'cancel_reminder';
    }

    public function description(): string
    {
        return 'End a reminder for good, with every later time of a series: for what is no longer needed. '
            . 'What was done is completed with complete_reminder instead, which lets a series go on. It '
            . 'can\'t be taken back, only set anew.';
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
        return 'CancelReminder';
    }

    public function useCase(): string
    {
        return CancelReminderUseCase::class;
    }
}
