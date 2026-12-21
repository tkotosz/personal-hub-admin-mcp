<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AnswerReview\AnswerReview as AnswerReviewUseCase;
use App\Presentation\Http\Mcp\Tool;

final class AnswerReview implements Tool
{
    public function name(): string
    {
        return 'answer_review';
    }

    public function description(): string
    {
        return 'Answer one held proposal of the review pile with one of its choices (by index). The proposal is '
            . 'decided and carried'
            . ' out: kept as a memory, forgotten, or used to update one. For a mail, remember SENDER or DOMAIN also '
            . 'saves the'
            . ' answer as a filter rule (subject narrows it to mails whose subject holds that text), which decides '
            . 'the other'
            . ' held mail it covers: the reply says how many. Only answer what the owner asked for or the choices make'
            . ' plain. A repeat is refused, the proposal being decided.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'proposalId' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                'choice' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100, 'description' => 'The index of '
                    . 'one of its choices.'],
                'remember' => ['type' => 'string', 'enum' => ['SENDER', 'DOMAIN']],
                'subject' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'description' => 'With '
                    . 'remember only.'],
            ],
            'required' => ['proposalId', 'choice'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'proposal' => BrainSchema::proposal(),
                'rule' => ['anyOf' => [BrainSchema::rule(), ['type' => 'null']]],
                'settled' => ['type' => 'integer', 'description' => 'Other held proposals the remembered rule '
                    . 'decided.'],
            ],
            'required' => ['proposal', 'rule', 'settled'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'AnswerReview';
    }

    public function useCase(): string
    {
        return AnswerReviewUseCase::class;
    }
}
