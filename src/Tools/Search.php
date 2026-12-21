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
            'nodes' => ['type' => 'array', 'items' => ['type' => 'object']],
            'pageInfo' => ['type' => 'object'], 'totalCount' => ['type' => 'integer'],
        ], 'required' => ['nodes', 'pageInfo', 'totalCount']];
    }
    public function readOnly(): bool { return true; }
    public function operation(): string { return 'Search'; }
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
        return $data['search'];
    }
}
