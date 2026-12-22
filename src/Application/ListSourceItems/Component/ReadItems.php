<?php

declare(strict_types=1);

namespace App\Application\ListSourceItems\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\ServiceAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadItems
{
    private const array ITEM = [
        'id', 'source', 'sourceItemId', 'title', 'url', 'publishedAt', 'firstSeenAt', 'fields',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = new ServiceAnswer('sync', '', [])
            ->page($this->gateway->execute('ListSourceItems', $input->data), 'syncItems');

        return $page instanceof Problem ? $page : new Reply([
            'items' => array_map(static fn(array $item): array => Fields::only($item, self::ITEM), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
