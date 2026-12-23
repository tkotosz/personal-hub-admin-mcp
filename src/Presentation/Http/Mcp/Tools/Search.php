<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Search\Search as SearchUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class Search implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'search';
    }
    public function description(): string
    {
        return 'Find anything in the hub, by words and by meaning: a question finds what answers it, in another '
            . 'language too. Best first: the owner\'s memories, things, bills, activities, files, media and more. '
            . 'memoryId is the memory to read with read_memory (the hit itself, or the one about it). ownMemories are '
            . 'the best few of your own mind; null when they were not looked for (a later page, or a filter that '
            . 'leaves memories out) or could not be. Narrow with services (brain, inventory, bills…) or types '
            . '(memory, item, bill…), page with the returned cursor. meaningSkipped true: only words were used, so '
            . 'try again a little later when nothing fits.';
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
    /**
     * Extra fields are not forbidden: a conversation keeps the schema it started with, and would refuse
     * the answers of a later version that gives more.
     *
     * @return array<string, mixed>
     */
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
                            'foundBy' => [
                                'type' => 'array',
                                'items' => ['type' => 'string', 'enum' => ['WORDS', 'MEANING']],
                            ],
                            'memoryId' => ['type' => ['string', 'null']],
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
                            'foundBy',
                            'memoryId',
                        ],
                    ],
                ],
                'pageInfo' => [
                    'type' => 'object',
                    'properties' => [
                        'hasNextPage' => ['type' => 'boolean'],
                        'endCursor' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['hasNextPage', 'endCursor'],
                ],
                'totalCount' => ['type' => 'integer'],
                'meaningSkipped' => ['type' => 'boolean'],
                'ownMemories' => [
                    'type' => ['array', 'null'],
                    'items' => BrainSchema::memory([
                        'matchedIn' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ]),
                ],
            ],
            'required' => ['nodes', 'pageInfo', 'totalCount', 'meaningSkipped', 'ownMemories'],
        ];
    }
    /** @return array<string, mixed> */
    private static function part(): array
    {
        return [
            'type' => 'object',
            'properties' => ['text' => ['type' => 'string'], 'match' => ['type' => 'boolean']],
            'required' => ['text', 'match'],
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

    public function moreOperations(): array
    {
        return ['SearchOwnMind'];
    }

    public function useCase(): string
    {
        return SearchUseCase::class;
    }
}
