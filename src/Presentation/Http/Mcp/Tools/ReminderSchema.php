<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

final class ReminderSchema
{
    /** @return array<string,mixed> */
    public static function receipt(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'reminder' => [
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
                    ],
                ],
            ],
            'required' => ['reminder'],
        ];
    }
}
