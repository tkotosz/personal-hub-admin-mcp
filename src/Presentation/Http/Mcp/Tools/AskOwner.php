<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AskOwner\AskOwner as AskOwnerUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Questions\QuestionInput;
use App\Presentation\Http\Mcp\Tool;

final class AskOwner implements Tool
{
    public function name(): string
    {
        return 'ask_owner';
    }

    public function description(): string
    {
        return 'Put a question on the owner\'s page To decide, with a notification: for a decision that '
            . 'need not be made in this conversation, or for something only the owner may do. When they '
            . 'are here, ask them here. Each choice carries what it does: once the owner picks it, its '
            . 'steps run at once, without you. do is a list of steps as in save_rule (call an action '
            . 'from list_rule_parts with inputs, reminder, notify, delay, wait, check, stop); left out, '
            . 'the answer is only kept. The owner sees every action with its inputs, so an ownerOnly '
            . 'action is allowed here, with allowDestructive: true on its step. Values are fixed now; a '
            . 'step may only refer to earlier steps of its own choice, {{ steps.<id>.… }}. With one or '
            . 'two short choices the notification has buttons. Reuse key to make a retry safe. '
            . 'list_questions has the answer.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'question' => InventorySchema::text(
                    'Short and complete, in the owner\'s words.',
                    QuestionInput::MAX_QUESTION,
                ),
                'text' => InventorySchema::text('What to know to decide.', QuestionInput::MAX_TEXT),
                'link' => [
                    'type' => 'string',
                    'pattern' => QuestionInput::LINK_PATTERN,
                    'description' => 'Where to read more: an adminPath.',
                ],
                'choices' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => QuestionInput::MAX_CHOICES,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'label' => InventorySchema::text('What the button says.', QuestionInput::MAX_LABEL),
                            'do' => [
                                'type' => 'array',
                                'maxItems' => QuestionInput::MAX_STEPS,
                                'items' => ['type' => 'object'],
                            ],
                        ],
                        'required' => ['label'],
                        'additionalProperties' => false,
                    ],
                ],
                'expiresIn' => [
                    'type' => 'string',
                    'pattern' => QuestionInput::DURATION_PATTERN,
                    'description' => '12h, 14d: after that it no longer matters. Left out: it waits.',
                ],
                'urgency' => InventorySchema::oneOf(QuestionInput::URGENCIES) + ['default' => 'normal'],
                'key' => InventorySchema::text('What it is about, the same for a retry.', InventoryInput::MAX_TEXT),
            ],
            'required' => ['question', 'choices', 'key'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['question' => QuestionSchema::question()]);
    }

    public function readOnly(): bool
    {
        return false;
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
        return 'AskOwner';
    }

    public function useCase(): string
    {
        return AskOwnerUseCase::class;
    }
}
