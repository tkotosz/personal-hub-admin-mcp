<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListQuestions\Component\CheckPage;
use App\Application\ListQuestions\ListQuestions as ListQuestionsUseCase;
use App\Application\Shared\Questions\QuestionInput;
use App\Presentation\Http\Mcp\Tool;

final class ListQuestions implements Tool
{
    public function name(): string
    {
        return 'list_questions';
    }

    public function description(): string
    {
        return 'The questions you put to the owner with ask_owner, newest first, with what became of '
            . 'each: OPEN (error says why it is open again: what the answer started did not work), '
            . 'ANSWERED (answer is the label of the choice, comment what the owner added; its steps '
            . 'have run, or are running), EXPIRED or WITHDRAWN. One that is over is kept for 90 days.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'status' => InventorySchema::oneOf(QuestionInput::STATUSES)
                    + ['description' => 'Left out: every one.'],
                'first' => InventorySchema::between(1, QuestionInput::MAX_PAGE)
                    + ['default' => CheckPage::USUAL_PAGE],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'questions' => InventorySchema::listOf(QuestionSchema::question()),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
        ]);
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'ListQuestions';
    }

    public function useCase(): string
    {
        return ListQuestionsUseCase::class;
    }
}
