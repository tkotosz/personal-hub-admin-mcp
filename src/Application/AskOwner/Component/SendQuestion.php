<?php

declare(strict_types=1);

namespace App\Application\AskOwner\Component;

use App\Application\Shared\Questions\QuestionAnswer;
use App\Application\Shared\Rules\RuleAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SendQuestion
{
    private const string FIELD = 'askAutomationDecision';

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('AskOwner', ['input' => $input->data]);
        $payload = $result instanceof Reply ? $result->data[self::FIELD] ?? null : null;
        $asked = RuleAnswer::wrongInDocument(is_array($payload) ? $payload['userErrors'] ?? null : null, 'question')
            ?? QuestionAnswer::questions()->changed($result, self::FIELD, 'decision');
        if ($asked instanceof Problem) {
            return $asked;
        }
        // the service gives back what was asked with this key before, whatever it was
        return ($asked['question'] ?? null) === ($input->data['question'] ?? null)
            ? new Reply(['question' => QuestionAnswer::row($asked)])
            : new Problem('conflict', 'This key already names another question. Look at list_questions first.');
    }
}
