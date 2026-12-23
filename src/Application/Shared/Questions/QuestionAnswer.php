<?php

declare(strict_types=1);

namespace App\Application\Shared\Questions;

use App\Application\Shared\Fields;
use App\Application\Shared\ServiceAnswer;

/** What the automations service answers about the questions an agent asked. */
final readonly class QuestionAnswer
{
    public static function questions(): ServiceAnswer
    {
        return new ServiceAnswer('automations', 'Look at list_questions before trying again.', [
            'NOT_FOUND' => ['not_found', 'list_questions has the ones you asked.'],
            'NOT_OPEN' => ['conflict', 'list_questions says how it ended.'],
        ]);
    }

    /**
     * A question as the tools give it: the answer is the label of the choice the owner made.
     *
     * @param array<mixed> $decision
     * @return array<string, mixed>
     */
    public static function row(array $decision): array
    {
        $labels = [];
        foreach (is_array($decision['choices'] ?? null) ? $decision['choices'] : [] as $choice) {
            if (is_array($choice) && is_int($choice['index'] ?? null)) {
                $labels[$choice['index']] = $choice['label'] ?? null;
            }
        }
        $chosen = $decision['choice'] ?? null;
        $id = $decision['id'] ?? null;

        return Fields::only($decision, ['id', 'question', 'status']) + [
            'choices' => array_values($labels),
            'answer' => is_int($chosen) ? $labels[$chosen] ?? null : null,
        ] + Fields::only($decision, ['comment', 'error', 'runId', 'askedAt', 'expiresAt', 'endedAt'])
            + ['adminPath' => is_string($id) ? '/decisions/' . rawurlencode($id) : null];
    }
}
