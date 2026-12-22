<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\MemoryFields;
use App\Application\Shared\MemoryFilters;
use App\Domain\BrainMemoryId;

/** The schemas the brain tools share. */
final class BrainSchema
{
    /** @return array<string, mixed> */
    public static function memoryId(): array
    {
        return ['type' => 'string', 'pattern' => BrainMemoryId::ANY_PATTERN];
    }

    /** @return array<string, mixed> */
    public static function moment(string $description, bool $nullable = false): array
    {
        return [
            'type' => $nullable ? ['string', 'null'] : 'string',
            'pattern' => MemoryFields::MOMENT_PATTERN,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    public static function aliases(string $description): array
    {
        return [
            'type' => 'array',
            'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_ALIAS],
            'maxItems' => MemoryFields::MAX_ITEMS,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    public static function links(string $description): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'memoryId' => self::memoryId(),
                    'type' => ['type' => 'string', 'enum' => MemoryFields::LINK_TYPES],
                ],
                'required' => ['memoryId', 'type'],
                'additionalProperties' => false,
            ],
            'maxItems' => MemoryFields::MAX_ITEMS,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> texts to add, each at most so long */
    public static function texts(string $description, int $max): array
    {
        return [
            'type' => 'array',
            'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => $max],
            'maxItems' => MemoryFields::MAX_ITEMS,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    public static function kind(): array
    {
        return ['type' => 'string', 'enum' => MemoryFilters::KINDS];
    }

    /** @return array<string, mixed> */
    public static function first(): array
    {
        return ['type' => 'integer', 'minimum' => 1, 'maximum' => MemoryFilters::MAX_FIRST, 'default' => 20];
    }

    /** @return array<string, mixed> */
    public static function after(): array
    {
        return [
            'type' => 'string',
            'maxLength' => MemoryFilters::MAX_CURSOR,
            'description' => 'The endCursor of the previous page.',
        ];
    }

    /**
     * A memory as another answer names it, with what is said beside it.
     *
     * @param array<string, mixed> $more
     * @return array<string, mixed>
     */
    public static function memory(array $more = []): array
    {
        return [
            'type' => 'object',
            'properties' => $more + [
                'memoryId' => self::memoryId(),
                'kind' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'happenedFrom' => ['type' => ['string', 'null']],
                'happenedTo' => ['type' => ['string', 'null']],
                'deleted' => ['type' => 'boolean'],
            ],
            'required' => ['memoryId', 'kind', 'title', ...array_keys($more)],
        ];
    }

    /**
     * @param array<string, mixed> $properties all of them always given
     * @return array<string, mixed>
     */
    public static function listOf(array $properties): array
    {
        return [
            'type' => 'array',
            'items' => ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties)],
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    public static function page(string $name, array $item): array
    {
        return [
            'type' => 'object',
            'properties' => [
                $name => ['type' => 'array', 'items' => $item],
                'pageInfo' => [
                    'type' => 'object',
                    'properties' => [
                        'hasNextPage' => ['type' => 'boolean'],
                        'endCursor' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['hasNextPage', 'endCursor'],
                ],
                'totalCount' => ['type' => 'integer'],
            ],
            'required' => [$name, 'pageInfo', 'totalCount'],
        ];
    }

    /** @return array<string, mixed> what a memory change answers: the memory, where to see it, every action,
        each step */
    public static function receipt(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => self::memoryId(),
                'adminPath' => ['type' => 'string'],
                'actionIds' => ['type' => 'array', 'items' => ['type' => 'string']],
                'steps' => self::steps(),
            ],
            'required' => ['memoryId', 'adminPath', 'actionIds', 'steps'],
        ];
    }

    /** @return array<string, mixed> each thing done, with the action to undo it by */
    public static function steps(): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => ['what' => ['type' => 'string'], 'actionId' => ['type' => ['string', 'null']]],
                'required' => ['what', 'actionId'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function choice(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'index' => ['type' => 'integer'],
                'outcome' => ['type' => 'string'],
                'memoryId' => ['type' => ['string', 'null']],
                'reasons' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
        ];
    }

    /** @return array<string, mixed> a proposal as the intake tools give it */
    public static function proposal(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'proposalId' => ['type' => 'string'],
                'service' => ['type' => 'string'],
                'recordId' => ['type' => 'string'],
                'kind' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'sender' => ['type' => ['string', 'null']],
                'status' => ['type' => 'string'],
                'outcome' => ['type' => ['string', 'null']],
                'reasons' => ['type' => 'array', 'items' => ['type' => 'string']],
                'memoryId' => ['type' => ['string', 'null']],
                'choices' => ['type' => 'array', 'items' => self::choice()],
                'arrivedAt' => ['type' => 'string'],
                'decidedAt' => ['type' => ['string', 'null']],
                'error' => ['type' => ['string', 'null']],
            ],
            'required' => ['proposalId'],
        ];
    }

    /**
     * A text of guidance, with what a tool gives beside it.
     *
     * @param array<string, mixed> $more
     * @return array<string, mixed>
     */
    public static function guidanceText(array $more = []): array
    {
        return [
            'type' => 'object',
            'properties' => $more + [
                'name' => ['type' => 'string'],
                'appliesWhen' => ['type' => ['string', 'null']],
                'why' => ['type' => ['string', 'null']],
                'text' => ['type' => ['string', 'null']],
            ],
            'required' => ['name', ...array_keys($more)],
        ];
    }

    /** @return array<string, mixed> a filter rule */
    public static function rule(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string'],
                'service' => ['type' => 'string'],
                'kind' => ['type' => 'string'],
                'sender' => ['type' => ['string', 'null']],
                'subject' => ['type' => ['string', 'null']],
                'keep' => ['type' => 'boolean'],
                'reason' => ['type' => 'string'],
                'madeBy' => ['type' => 'string'],
                'madeAt' => ['type' => 'string'],
            ],
            'required' => ['id'],
        ];
    }

    /** @return array<string, mixed> */
    public static function service(): array
    {
        return ['type' => 'string', 'pattern' => '^[a-z0-9-]{1,50}$'];
    }
}
