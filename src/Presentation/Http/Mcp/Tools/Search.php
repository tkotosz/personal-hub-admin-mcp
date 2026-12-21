<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Search\Search as SearchUseCase;
use App\Presentation\Http\Mcp\Tool;

final class Search implements Tool
{
    public function name(): string
    {
        return 'search';
    }
    public function description(): string
    {
        return 'Find matching records across Hub services. Use filters to narrow results and page '
            . 'with the returned cursor.';
    }
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'minLength' => 1],
                'services' => ['type' => 'array', 'items' => ['type' => 'string']],
                'types' => ['type' => 'array', 'items' => ['type' => 'string']],
                'first' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
                'after' => ['type' => 'string'],
            ],
            'required' => ['query'],
            'additionalProperties' => false,
        ];
    }
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'nodes' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'service' => ['type' => 'string'],
                            'type' => ['type' => 'string'],
                            'documentId' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'titleParts' => ['type' => 'array', 'items' => self::part()],
                            'snippet' => ['type' => 'array', 'items' => self::part()],
                            'link' => ['type' => ['string', 'null']],
                            'date' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                        ],
                        'required' => [
                            'service',
                            'type',
                            'documentId',
                            'title',
                            'titleParts',
                            'snippet',
                            'link',
                            'date',
                        ],
                        'additionalProperties' => false,
                    ],
                ],
                'pageInfo' => [
                    'type' => 'object',
                    'properties' => [
                        'hasNextPage' => ['type' => 'boolean'],
                        'endCursor' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['hasNextPage', 'endCursor'],
                    'additionalProperties' => false,
                ],
                'totalCount' => ['type' => 'integer'],
            ],
            'required' => ['nodes', 'pageInfo', 'totalCount'],
        ];
    }
    /** @return array<string, mixed> */
    private static function part(): array
    {
        return [
            'type' => 'object',
            'properties' => ['text' => ['type' => 'string'], 'match' => ['type' => 'boolean']],
            'required' => ['text', 'match'],
            'additionalProperties' => false,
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
        return 'Search';
    }

    public function useCase(): string
    {
        return SearchUseCase::class;
    }
}
