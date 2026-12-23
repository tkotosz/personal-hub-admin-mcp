<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\WithdrawQuestion\WithdrawQuestion as WithdrawQuestionUseCase;
use App\Presentation\Http\Mcp\Tool;

final class WithdrawQuestion implements Tool
{
    public function name(): string
    {
        return 'withdraw_question';
    }

    public function description(): string
    {
        return 'Take back an open question of yours, when it no longer matters or was settled in another '
            . 'way: it leaves the owner\'s page and devices. To ask it differently, ask a new one with '
            . 'another key.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'questionId' => InventorySchema::text('From list_questions or ask_owner.'),
            ],
            'required' => ['questionId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['question' => QuestionSchema::question()]);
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
        return 'WithdrawQuestion';
    }

    public function useCase(): string
    {
        return WithdrawQuestionUseCase::class;
    }
}
