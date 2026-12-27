<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

/** What the tools for public links answer. */
final class LinkSchema
{
    /**
     * @param array<string, array<string, mixed>> $more
     * @return array<string, mixed>
     */
    public static function link(array $more): array
    {
        $link = [
            'shareId' => ['type' => 'string'],
            'url' => ['type' => 'string'],
            'fileName' => ['type' => 'string'],
            ...$more,
            'adminPath' => ['type' => 'string', 'description' => 'Where the owner sees every link.'],
        ];

        return [
            'type' => 'object',
            'properties' => [
                'receipt' => ['type' => 'string'],
                'link' => ['type' => 'object', 'properties' => $link, 'required' => array_keys($link)],
            ],
            'required' => ['receipt', 'link'],
        ];
    }
}
