<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class ActivityStatistics implements Tool
{
    public function name(): string { return 'activity_statistics'; }
    public function description(): string { return 'Get activity totals grouped by period or sport; distances and climbing are meters, durations are seconds, and periods use UTC.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'groupBy' => ['type' => 'string', 'enum' => ['YEAR', 'MONTH', 'WEEK', 'SPORT', 'ALL']],
            'from' => ['type' => 'string', 'format' => 'date-time'],
            'to' => ['type' => 'string', 'format' => 'date-time'],
            'sport' => ['type' => 'string'],
        ], 'required' => ['groupBy'], 'additionalProperties' => false];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['activityTotals' => ['type' => 'array', 'items' => ['type' => 'object']]], 'required' => ['activityTotals']];
    }
    public function readOnly(): bool { return true; }
    public function operation(): string { return 'ActivityStatistics'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        if (!in_array($arguments['groupBy'] ?? null, ['YEAR', 'MONTH', 'WEEK', 'SPORT', 'ALL'], true)) {
            throw new ToolError('invalid_input', 'groupBy must be YEAR, MONTH, WEEK, SPORT or ALL.');
        }
        $data = $gateway->execute($this->operation(), $arguments);
        if (!isset($data['activityTotals']) || !is_array($data['activityTotals'])) {
            throw new ToolError('unavailable', 'Activity totals are unavailable. Try again shortly.');
        }
        return ['activityTotals' => $data['activityTotals']];
    }
}
