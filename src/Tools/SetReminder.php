<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class SetReminder extends ReminderTool implements Tool
{
    public function name(): string { return 'set_reminder'; }
    public function description(): string { return 'Create a reminder for a local date and time in the configured owner time zone. Reuse key to make a retry safe.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'title' => ['type' => 'string', 'minLength' => 1], 'date' => ['type' => 'string', 'format' => 'date'],
            'time' => ['type' => 'string', 'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$'],
            'type' => ['type' => 'string', 'enum' => ['at', 'event', 'deadline']], 'repeat' => ['type' => 'string'],
            'link' => ['type' => 'string'], 'sticky' => ['type' => 'boolean'], 'key' => ['type' => 'string', 'minLength' => 1],
        ], 'required' => ['title', 'date', 'key'], 'additionalProperties' => false];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['reminder' => ['type' => 'object']], 'required' => ['reminder']];
    }
    public function readOnly(): bool { return false; }
    public function operation(): string { return 'SetReminder'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        $title = trim($this->requiredString($arguments, 'title'));
        $date = $this->date($arguments['date'] ?? null, 'date');
        $key = $this->requiredString($arguments, 'key');
        if (isset($arguments['time']) && (!is_string($arguments['time']) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $arguments['time']))) {
            throw new ToolError('invalid_input', 'time must use 24-hour HH:MM format.');
        }
        if (isset($arguments['type']) && !in_array($arguments['type'], ['at', 'event', 'deadline'], true)) throw new ToolError('invalid_input', 'type must be at, event or deadline.');
        $definition = ['title' => $title, 'date' => $date, 'zone' => $this->zone];
        foreach (['time', 'type', 'repeat', 'link', 'sticky'] as $field) if (array_key_exists($field, $arguments)) $definition[$field] = $arguments[$field];
        return $this->reminderResult($gateway, $this->operation(), ['definition' => $definition, 'key' => $key], 'createAutomationReminder');
    }
}
