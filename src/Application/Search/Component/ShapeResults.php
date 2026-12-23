<?php

declare(strict_types=1);

namespace App\Application\Search\Component;

use App\Domain\Problem;
use App\Domain\Reply;

use function Safe\preg_match;

final readonly class ShapeResults
{
    /** A memory's page in Admin: its ID follows. */
    private const string MEMORY_PAGE = '/brain/memories/';

    public function __invoke(Reply $reply): Reply|Problem
    {
        $result = $reply->data['search'] ?? null;
        if (!is_array($result)) {
            return new Problem('unavailable', 'Search did not return results. Try again shortly.');
        }
        if (
            !is_array($result['nodes'] ?? null)
            || !is_array($result['pageInfo'] ?? null)
            || !is_int($result['totalCount'] ?? null)
            || !is_bool($result['meaningSkipped'] ?? null)
        ) {
            return new Problem('unavailable', 'Search returned an incomplete result. Try again shortly.');
        }
        $unique = [];
        foreach ($result['nodes'] as $node) {
            if (
                !is_array($node)
                || !is_string($node['service'] ?? null)
                || !is_string($node['type'] ?? null)
                || !is_string($node['documentId'] ?? null)
            ) {
                continue;
            }
            $identity = $node['service'] . "\0" . $node['type'] . "\0" . $node['documentId'];
            if (isset($unique[$identity])) {
                continue;
            }
            $node['link'] = $this->safeLink($node['link'] ?? null);
            $node['memoryId'] = self::memoryOf($node);
            unset($node['memoryLink']);
            $unique[$identity] = $node;
        }
        return new Reply([
            'nodes' => array_values($unique),
            'pageInfo' => $result['pageInfo'],
            'totalCount' => $result['totalCount'],
            'meaningSkipped' => $result['meaningSkipped'],
            'ownMemories' => $reply->data['ownMemories'] ?? null,
        ]);
    }

    /**
     * The memory to read for more: the hit itself when it is one, else the one about it.
     *
     * @param array<mixed> $node
     */
    private static function memoryOf(array $node): ?string
    {
        if ($node['service'] === 'brain') {
            return is_string($node['documentId']) ? $node['documentId'] : null;
        }
        $link = $node['memoryLink'] ?? null;

        return is_string($link) && str_starts_with($link, self::MEMORY_PAGE)
            ? substr($link, strlen(self::MEMORY_PAGE))
            : null;
    }

    private function safeLink(mixed $link): ?string
    {
        if (
            !is_string($link) || !str_starts_with($link, '/') || str_starts_with($link, '//')
            || str_contains($link, '\\') || preg_match('/[\x00-\x1F\x7F]/', $link) === 1
        ) {
            return null;
        }
        return $link;
    }
}
