<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class Search implements Tool
{
    public function name(): string { return 'search'; }
    public function description(): string { return 'Find matching records across Hub services. Use filters to narrow results and page with the returned cursor.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'query' => ['type' => 'string', 'minLength' => 1],
            'services' => ['type' => 'array', 'items' => ['type' => 'string']],
            'types' => ['type' => 'array', 'items' => ['type' => 'string']],
            'first' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
            'after' => ['type' => 'string'],
        ], 'required' => ['query'], 'additionalProperties' => false];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'nodes' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'service' => ['type' => 'string'], 'type' => ['type' => 'string'], 'documentId' => ['type' => 'string'],
                'title' => ['type' => 'string'], 'titleParts' => ['type' => 'array', 'items' => self::textPartSchema()],
                'snippet' => ['type' => 'array', 'items' => self::textPartSchema()],
                'link' => ['type' => ['string', 'null']], 'date' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            ], 'required' => ['service', 'type', 'documentId', 'title', 'titleParts', 'snippet', 'link', 'date'], 'additionalProperties' => false]],
            'pageInfo' => ['type' => 'object', 'properties' => ['hasNextPage' => ['type' => 'boolean'], 'endCursor' => ['type' => ['string', 'null']]], 'required' => ['hasNextPage', 'endCursor'], 'additionalProperties' => false],
            'totalCount' => ['type' => 'integer'],
        ], 'required' => ['nodes', 'pageInfo', 'totalCount']];
    }
    private static function textPartSchema(): array
    {
        return ['type' => 'object', 'properties' => ['text' => ['type' => 'string'], 'match' => ['type' => 'boolean']], 'required' => ['text', 'match'], 'additionalProperties' => false];
    }

    public function readOnly(): bool { return true; }
    public function operation(): string { return 'Search'; }
    private function safeAdminLink(mixed $link): ?string
    {
        if (!is_string($link) || !str_starts_with($link, '/') || str_starts_with($link, '//')
            || str_contains($link, '\\') || preg_match('/[\x00-\x1F\x7F]/', $link) === 1) return null;
        return $link;
    }

    public function run(Gateway $gateway, array $arguments): array
    {
        $query = $arguments['query'] ?? null;
        if (!is_string($query) || trim($query) === '') {
            throw new ToolError('invalid_input', 'query must contain at least one non-space character.');
        }
        if (isset($arguments['first']) && (!is_int($arguments['first']) || $arguments['first'] < 1 || $arguments['first'] > 50)) {
            throw new ToolError('invalid_input', 'first must be between 1 and 50.');
        }
        $data = $gateway->execute($this->operation(), $arguments);
        if (!isset($data['search']) || !is_array($data['search'])) {
            throw new ToolError('unavailable', 'Search did not return results. Try again shortly.');
        }
        $result = $data['search'];
        if (!is_array($result['nodes'] ?? null) || !is_array($result['pageInfo'] ?? null) || !is_int($result['totalCount'] ?? null)) {
            throw new ToolError('unavailable', 'Search returned an incomplete result. Try again shortly.');
        }
        $unique = [];
        foreach ($result['nodes'] as $node) {
            if (!is_array($node) || !is_string($node['service'] ?? null) || !is_string($node['type'] ?? null) || !is_string($node['documentId'] ?? null)) continue;
            $identity = $node['service'] . "\0" . $node['type'] . "\0" . $node['documentId'];
            if (isset($unique[$identity])) continue;
            $node['link'] = $this->safeAdminLink($node['link'] ?? null);
            $unique[$identity] = $node;
        }
        return ['nodes' => array_values($unique), 'pageInfo' => $result['pageInfo'], 'totalCount' => $result['totalCount']];
    }
}
