<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetUploadUrl\GetUploadUrl as GetUploadUrlUseCase;
use App\Application\Shared\Files\FileInput;
use App\Presentation\Http\Mcp\Tool;

final class GetUploadUrl implements Tool
{
    public function name(): string
    {
        return 'get_upload_url';
    }

    public function description(): string
    {
        return 'Put a file into the hub: one the owner attached to the chat, or one on the computer you work '
            . 'on. Gives a one-use address (url), valid for 15 minutes, and the path the file will have in inbox/. '
            . 'Then send the file yourself, with your shell or code tool: '
            . 'curl -sS -w \'\n%{http_code}\n\' -T \'<file>\' -H \'Content-Type: <mediaType>\' \'<url>\'. 201 means it '
            . 'is in the hub; that answer has its id, for move_file, which puts it where it belongs. Whoever has the '
            . 'address can use it: never repeat it to the owner or write it down. One file and one try per address: '
            . 'after a failure ask for a new one. A 403 or a failed connection that is not the hub\'s own JSON comes '
            . 'from the proxy of your sandbox: the owner can allow the address\'s host (in claude.ai: Settings, '
            . 'Capabilities, Allowed websites) or upload the file in Admin at /browse?path=inbox&upload. In '
            . 'claude.ai attached files are in /mnt/user-data/uploads/, with a random prefix before their name '
            . '(7ec794c3-invoice.pdf).';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => InventorySchema::text(
                    'The file\'s own name, without such a prefix. A pasted picture has none: say in a few words what '
                        . 'it shows, with the day (boiler-label-2026-12-14.png), never image.png.',
                    FileInput::MAX_NAME,
                ),
                'mediaType' => InventorySchema::text('Such as application/pdf.', FileInput::MAX_NAME),
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'url' => ['type' => 'string'],
            'path' => ['type' => 'string'],
            'expiresAt' => ['type' => 'string'],
        ]);
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'GetUploadUrl';
    }

    public function useCase(): string
    {
        return GetUploadUrlUseCase::class;
    }
}
