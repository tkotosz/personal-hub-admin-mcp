<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\SharePage\Component\CheckPage;
use App\Application\SharePage\SharePage as SharePageUseCase;
use App\Presentation\Http\Mcp\AsksEveryTime;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class SharePage implements Tool, MoreOperations, AsksEveryTime
{
    public function name(): string
    {
        return 'share_page';
    }

    public function description(): string
    {
        return 'Publish an HTML file of the hub as a page: anyone with the link sees it, on a phone too, without a '
            . 'login. Only when the owner asked for this page to be shared, and after telling them what a reader will '
            . 'see. The page is one file with its styles, scripts and pictures inside; maps embedded from other sites '
            . 'work, requests and forms do not. Upload it first (get_upload_url with text/html, then move_file). '
            . 'A new link needs expiresInDays: propose a day that fits, such as a week after a trip ends. A new '
            . 'version is a new file: give the page\'s link in replaces, then its address and its end stay. Give the '
            . 'owner the url; it is sent to nobody.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'fileId' => InventorySchema::text('The HTML file: from the upload\'s answer, or from search.'),
                'expiresInDays' => [
                    'type' => ['integer', 'null'],
                    'minimum' => 1,
                    'maximum' => CheckPage::MAX_DAYS,
                    'description' => 'For a new link: the days until it ends. null: never, only when the owner '
                        . 'said so.',
                ],
                'replaces' => InventorySchema::text(
                    'The address (or shareId) of the page\'s link that shows this file from now on.',
                    InventoryInput::MAX_ADDRESS,
                ),
            ],
            'required' => ['fileId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return LinkSchema::link([
            'expiresAt' => ['type' => ['string', 'null'], 'description' => 'null: it never ends.'],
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
        return false;
    }

    public function operation(): string
    {
        return 'SharePage';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['MoveShare', 'WorkingShares'];
    }

    public function useCase(): string
    {
        return SharePageUseCase::class;
    }
}
