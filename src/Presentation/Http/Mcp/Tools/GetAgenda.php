<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetAgenda\GetAgenda as GetAgendaUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetAgenda implements Tool
{
    public function name(): string
    {
        return 'get_agenda';
    }

    public function description(): string
    {
        return 'List reminders due in local dates, including open overdue items. Use the owner’s '
            . 'local date range.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => ['type' => 'string', 'format' => 'date'],
                'to' => ['type' => 'string', 'format' => 'date'],
                'first' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100],
                'after' => ['type' => 'string'],
            ],
            'required' => ['from', 'to'],
            'additionalProperties' => false,
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => ['type' => 'string'],
                'to' => ['type' => 'string'],
                'zone' => ['type' => 'string'],
                'nodes' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'status' => ['type' => 'string'],
                            'occurrence' => ['type' => 'string'],
                            'date' => ['type' => 'string'],
                            'dueAt' => ['type' => 'string'],
                            'source' => ['type' => 'string'],
                            'revision' => ['type' => 'integer'],
                            'snoozedUntil' => ['type' => ['string', 'null']],
                            'nextAlert' => ['type' => ['string', 'null']],
                            'overdue' => ['type' => 'boolean'],
                        ],
                        'required' => [
                            'id',
                            'title',
                            'status',
                            'occurrence',
                            'date',
                            'dueAt',
                            'source',
                            'revision',
                            'snoozedUntil',
                            'nextAlert',
                            'overdue',
                        ],
                    ],
                ],
                'totalCount' => ['type' => 'integer'],
                'pageInfo' => [
                    'type' => 'object',
                    'properties' => [
                        'hasNextPage' => ['type' => 'boolean'],
                        'endCursor' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['hasNextPage', 'endCursor'],
                ],
            ],
            'required' => ['from', 'to', 'zone', 'nodes', 'totalCount', 'pageInfo'],
        ];
    }

    public function readOnly(): bool
    {
        return true;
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
        return 'GetAgenda';
    }

    public function useCase(): string
    {
        return GetAgendaUseCase::class;
    }
}
