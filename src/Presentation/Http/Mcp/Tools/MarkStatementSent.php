<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MarkStatementSent\MarkStatementSent as MarkStatementSentUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class MarkStatementSent implements Tool
{
    public function name(): string
    {
        return 'mark_statement_sent';
    }

    public function description(): string
    {
        return 'Record that the owner sends a draft statement, only after they approved its message and '
            . 'total. Its contents are fixed from then on. This makes no link and sends nothing to anyone: '
            . 'share_statement makes the link, the owner sends the message. Refused when the total is no '
            . 'longer the approved one.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'statementId' => BillsSchema::text(),
                'approvedTotal' => BillsSchema::amount('The total the owner approved.'),
                'message' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => BillInput::MAX_MESSAGE,
                    'description' => 'The text as the owner sends it.',
                ],
            ],
            'required' => ['statementId', 'approvedTotal', 'message'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'receipt' => ['type' => 'string'],
                'statement' => BillsSchema::statement(),
            ],
            'required' => ['receipt', 'statement'],
        ];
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
        return 'MarkStatementSent';
    }

    public function useCase(): string
    {
        return MarkStatementSentUseCase::class;
    }
}
