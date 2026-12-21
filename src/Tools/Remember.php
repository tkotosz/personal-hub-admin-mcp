<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;
use Throwable;

final class Remember implements Tool
{
    private const int MAX_NOTE_LENGTH = 4000;

    public function name(): string { return 'remember'; }

    public function description(): string
    {
        return 'Save a note on a known owner Brain memory when the owner explicitly asks to remember it. Supply the selected memory ID and the intended note text.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => self::MAX_NOTE_LENGTH],
            ],
            'required' => ['memoryId', 'text'],
            'additionalProperties' => false,
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                'actionId' => ['type' => 'string'],
            ],
            'required' => ['memoryId', 'actionId'],
        ];
    }

    public function readOnly(): bool { return false; }
    public function operation(): string { return 'Remember'; }

    public function run(Gateway $gateway, array $arguments): array
    {
        $id = BrainMemoryId::requireOwner($arguments['memoryId'] ?? null);
        $text = $arguments['text'] ?? null;
        if (!is_string($text) || preg_match('/\S/u', $text) !== 1 || mb_strlen($text, 'UTF-8') > self::MAX_NOTE_LENGTH) {
            throw new ToolError('invalid_input', 'Note text must contain between 1 and 4000 characters including non-space text.');
        }

        try {
            $data = $gateway->execute($this->operation(), [
                'input' => ['memoryId' => $id, 'text' => $text, 'context' => 'Admin MCP'],
            ]);
        } catch (Throwable) {
            throw self::uncertain();
        }

        $payload = $data['addBrainNote'] ?? null;
        $errors = $payload['userErrors'] ?? null;
        if (!is_array($payload) || !is_array($errors)) {
            throw self::uncertain();
        }
        if ($errors !== []) {
            if (($payload['actionId'] ?? null) !== null) {
                throw self::uncertain();
            }
            throw match ($errors[0]['code'] ?? null) {
                'NOT_FOUND', 'MEMORY_DELETED' => new ToolError('not_found', 'The owner memory is missing or deleted. Verify the memory ID in Brain.'),
                'CHANGED_MEANWHILE' => new ToolError('conflict', 'The memory changed while the note was being added. Review the current memory in Brain.'),
                'INVALID_VALUE' => new ToolError('invalid_input', 'Brain rejected the note. Verify the target and text.'),
                default => self::uncertain(),
            };
        }

        $action = $payload['actionId'] ?? null;
        if (!is_string($action) || trim($action) === '') {
            throw self::uncertain();
        }
        return ['memoryId' => $id, 'actionId' => $action];
    }

    private static function uncertain(): ToolError
    {
        return new ToolError('uncertain', 'The note may already be saved. Check the target memory in Brain before retrying.');
    }
}
