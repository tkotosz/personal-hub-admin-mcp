<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;

final class SnoozeReminder extends ReminderTool implements Tool
{
    public function name(): string { return 'snooze_reminder'; }
    public function description(): string { return 'Snooze the current reminder occurrence to an ISO 8601 instant with an explicit offset. Read the reminder first.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['id' => ['type' => 'string', 'minLength' => 1], 'occurrence' => ['type' => 'string', 'minLength' => 1], 'until' => ['type' => 'string', 'format' => 'date-time']], 'required' => ['id', 'occurrence', 'until'], 'additionalProperties' => false];
    }
    public function outputSchema(): array { return ['type' => 'object', 'properties' => ['reminder' => ['type' => 'object']], 'required' => ['reminder']]; }
    public function readOnly(): bool { return false; }
    public function operation(): string { return 'SnoozeReminder'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        $id = $this->requiredString($arguments, 'id');
        $occurrence = $this->requiredString($arguments, 'occurrence');
        $until = $this->instantWithOffset($arguments['until'] ?? null);
        return $this->reminderResult($gateway, $this->operation(), ['id' => $id, 'occurrence' => $occurrence, 'until' => $until], 'snoozeAutomationReminder');
    }
}
