<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class GetAgenda extends ReminderTool implements Tool
{
    public function name(): string { return 'get_agenda'; }
    public function description(): string { return 'List reminders due in local dates, including open overdue items. Give the date range and zone explicitly.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['from' => ['type' => 'string', 'format' => 'date'], 'to' => ['type' => 'string', 'format' => 'date'], 'first' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100], 'after' => ['type' => 'string']], 'required' => ['from', 'to'], 'additionalProperties' => false];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['nodes' => ['type' => 'array', 'items' => ['type' => 'object']], 'totalCount' => ['type' => 'integer'], 'pageInfo' => ['type' => 'object']], 'required' => ['nodes', 'totalCount', 'pageInfo']];
    }
    public function readOnly(): bool { return true; }
    public function operation(): string { return 'GetAgenda'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        $from = $this->date($arguments['from'] ?? null, 'from');
        $to = $this->date($arguments['to'] ?? null, 'to');
        $start = new \DateTimeImmutable($from, new \DateTimeZone($this->zone));
        $end = new \DateTimeImmutable($to, new \DateTimeZone($this->zone));
        $days = (int) $start->diff($end)->format('%r%a');
        if ($days < 0 || $days > 366) throw new ToolError('invalid_input', 'to must be on or after from, no more than 366 days later.');
        if (isset($arguments['first']) && (!is_int($arguments['first']) || $arguments['first'] < 1 || $arguments['first'] > 100)) throw new ToolError('invalid_input', 'first must be between 1 and 100.');
        $data = $gateway->execute($this->operation(), ['from' => $from, 'to' => $to, 'first' => $arguments['first'] ?? null, 'after' => $arguments['after'] ?? null]);
        $agenda = $data['automationAgenda'] ?? null;
        if (!is_array($agenda)) throw new ToolError('unavailable', 'The agenda is unavailable. Try again shortly.');
        if (($agenda['userErrors'] ?? []) !== []) throw new ToolError('invalid_input', 'The agenda request was refused. Check the date range.');
        return array_intersect_key($agenda, array_flip(['nodes', 'totalCount', 'pageInfo']));
    }
}
