<?php

declare(strict_types=1);

namespace App\Application\Remember\Component;

use App\Application\Remember\Data\AuthoredNote;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveNote
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(AuthoredNote $note): Reply|Problem
    {
        $id = $note->memoryId->asString();
        $result = $this->gateway->execute('Remember', [
            'input' => ['memoryId' => $id, 'text' => $note->text, 'context' => 'Admin MCP'],
        ]);
        if ($result instanceof Problem) {
            return self::uncertain();
        }

        $payload = $result->data['addBrainNote'] ?? null;
        if (!is_array($payload) || !is_array($payload['userErrors'] ?? null)) {
            return self::uncertain();
        }
        $errors = $payload['userErrors'];
        $action = $payload['actionId'] ?? null;
        if ($errors !== []) {
            return $action === null ? self::refused($errors[0] ?? null) : self::uncertain();
        }
        if (!is_string($action) || trim($action) === '') {
            return self::uncertain();
        }

        return new Reply(['memoryId' => $id, 'actionId' => $action]);
    }

    private static function refused(mixed $error): Problem
    {
        return match (is_array($error) ? $error['code'] ?? null : null) {
            'NOT_FOUND', 'MEMORY_DELETED' => new Problem(
                'not_found',
                'The owner memory is missing or deleted. Verify the memory ID in Brain.',
            ),
            'CHANGED_MEANWHILE' => new Problem(
                'conflict',
                'The memory changed while the note was being added. Review the current memory in Brain.',
            ),
            'INVALID_VALUE' => new Problem('invalid_input', 'Brain rejected the note. Verify the target and text.'),
            default => self::uncertain(),
        };
    }

    private static function uncertain(): Problem
    {
        return new Problem(
            'uncertain',
            'The note may already be saved. Check the target memory in Brain before retrying.',
        );
    }
}
