<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Questions\QuestionInput;

/** The schema the question tools share. */
final class QuestionSchema
{
    /** @return array<string, mixed> */
    public static function question(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'id' => $text,
            'question' => $text,
            'status' => InventorySchema::oneOf(QuestionInput::STATUSES),
            'choices' => InventorySchema::listOf($text),
            'answer' => $text,
            'comment' => $text,
            'error' => $text,
            'runId' => $text,
            'askedAt' => $text,
            'expiresAt' => $text,
            'endedAt' => $text,
            'adminPath' => $text,
        ]);
    }
}
