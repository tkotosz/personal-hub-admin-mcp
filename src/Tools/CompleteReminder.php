<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;

final class CompleteReminder extends ReminderTool implements Tool
{
    public function name(): string { return 'complete_reminder'; }
    public function description(): string { return 'Complete only the current reminder occurrence. Read the reminder first and pass its latest occurrence token.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['id' => ['type' => 'string', 'minLength' => 1], 'occurrence' => ['type' => 'string', 'minLength' => 1]], 'required' => ['id', 'occurrence'], 'additionalProperties' => false];
    }
    public function outputSchema(): array { return ['type' => 'object', 'properties' => ['reminder' => ['type' => 'object']], 'required' => ['reminder']]; }
    public function readOnly(): bool { return false; }
    public function operation(): string { return 'CompleteReminder'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        $id = $this->requiredString($arguments, 'id');
        $occurrence = $this->requiredString($arguments, 'occurrence');
        return $this->reminderResult($gateway, $this->operation(), ['id' => $id, 'occurrence' => $occurrence], 'doneAutomationReminder');
    }
}
