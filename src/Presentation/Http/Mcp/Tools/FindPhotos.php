<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindPhotos\FindPhotos as FindPhotosUseCase;
use App\Application\Shared\Photos\PhotoInput;
use App\Presentation\Http\Mcp\Tool;

final class FindPhotos implements Tool
{
    public function name(): string
    {
        return 'find_photos';
    }

    public function description(): string
    {
        return 'Find the owner\'s photos and videos in Google Photos by when, where, who is on them or words, the '
            . 'latest taken first, a page at a time. Everything given has to hold. link opens the photo in Google '
            . 'Photos: give it to the owner. get_photo shows the picture. text looks only in the caption and the '
            . 'file\'s name, not at what is on the picture; people are the names Google recognized. For the photos '
            . 'of an activity or a trip, give its start and end. New photos arrive about once a month.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => PhotoSchema::moment('Taken then or later: a day (it starts at midnight UTC) or a moment.'),
                'to' => PhotoSchema::moment('Taken before then: for a whole day give the next one.'),
                'near' => PhotoSchema::near(),
                'person' => InventorySchema::text('A name, or a part of it.'),
                'text' => InventorySchema::text('A part of the caption or the file\'s name.'),
                'kind' => InventorySchema::oneOf(PhotoInput::KINDS),
                'first' => InventorySchema::between(1, PhotoInput::MAX_PAGE) + ['default' => 20],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'photos' => InventorySchema::listOf(InventorySchema::record(PhotoSchema::fields())),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
        ]);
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
        return 'FindPhotos';
    }

    public function useCase(): string
    {
        return FindPhotosUseCase::class;
    }
}
