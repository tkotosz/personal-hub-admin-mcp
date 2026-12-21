<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\CompleteReminder\CompleteReminder as CompleteReminderUseCase;
use App\Presentation\Http\Mcp\Tool;

final class CompleteReminder implements Tool
{
    public function name(): string
    {
        return 'complete_reminder';
    }

    public function description(): string
    {
        return 'Complete only the current reminder occurrence. Read the reminder first and pass its '
            . 'latest occurrence token.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string', 'minLength' => 1],
                'occurrence' => ['type' => 'string', 'minLength' => 1],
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
        return 'CompleteReminder';
    }

    public function useCase(): string
    {
        return CompleteReminderUseCase::class;
    }
}
