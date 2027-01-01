<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MoveFile\MoveFile as MoveFileUseCase;
use App\Application\Shared\Files\FileInput;
use App\Presentation\Http\Mcp\Tool;

final class MoveFile implements Tool
{
    public function name(): string
    {
        return 'move_file';
    }

    public function description(): string
    {
        return 'Put a file where it belongs, or rename it: from inbox/ after an upload, or from anywhere. It '
            . 'keeps its id, and missing folders are made. A path that is taken is refused; nothing is ever '
            . 'overwritten. Where files go: inventory/<item id>/<name> for an item, '
            . 'inventory/purchases/<purchase id>/<name> for the papers of an order, brain/<kind>/<memory uuid>/<name> '
            . 'for a memory (then attach_file), bills/import/<name> for the PDF of a bill, which the bills service '
            . 'then reads in by itself, bills/photos/<name> for the photo of a bill on paper (then add_bill), '
            . 'trips/<trip id>/<name>.gpx for the way of a planned day (then draw_trip_plan_day), '
            . 'trips/lakes/<name>.gpx for the shape of a lake (then save_lake), '
            . 'documents/<year>/<name> for other papers. Find a file\'s id with search (services: files): it is '
            . 'the documentId.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'fileId' => InventorySchema::text('From the upload\'s answer, or from search.'),
                'to' => InventorySchema::text(
                    'The full new path with its name: documents/2026/invoice.pdf.',
                    FileInput::MAX_PATH,
                ),
            ],
            'required' => ['fileId', 'to'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'file' => FileSchema::file(),
        ]);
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
        return 'MoveFile';
    }

    public function useCase(): string
    {
        return MoveFileUseCase::class;
    }
}
