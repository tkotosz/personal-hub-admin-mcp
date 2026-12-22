<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetPhoto\GetPhoto as GetPhotoUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetPhoto implements Tool
{
    public function name(): string
    {
        return 'get_photo';
    }

    public function description(): string
    {
        return 'See one of the owner\'s photos: a small picture of it (of a video, one frame) and everything known '
            . 'of it. pictureShown false: there is no small picture. The full size is only in Google Photos, at link.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['photoId' => InventorySchema::text('From find_photos.')],
            'required' => ['photoId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['photo' => InventorySchema::record(PhotoSchema::allFields())]);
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
        return 'GetPhoto';
    }

    public function useCase(): string
    {
        return GetPhotoUseCase::class;
    }
}
