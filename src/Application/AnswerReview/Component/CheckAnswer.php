<?php

declare(strict_types=1);

namespace App\Application\AnswerReview\Component;

use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckAnswer
{
    public function __invoke(Input $input): Input|Problem
    {
        $data = $input->data;
        $proposal = MemoryFields::text($data['proposalId'] ?? null, 'proposalId', 200);
        if ($proposal instanceof Problem) {
            return $proposal;
        }
        $choice = $data['choice'] ?? null;
        if (!is_int($choice) || $choice < 0 || $choice > 100) {
            return new Problem('invalid_input', 'choice must be the index of one of the proposal\'s choices.');
        }
        $answer = ['proposalId' => $proposal, 'choice' => $choice];
        $remember = $data['remember'] ?? null;
        if ($remember !== null) {
            if (!in_array($remember, ['SENDER', 'DOMAIN'], true)) {
                return new Problem('invalid_input', 'remember must be SENDER or DOMAIN.');
            }
            $answer['remember'] = $remember;
        }
        if (($data['subject'] ?? null) !== null) {
            $subject = MemoryFields::text($data['subject'], 'subject', 200);
            if ($subject instanceof Problem || $remember === null) {
                return $subject instanceof Problem
                    ? $subject
                    : new Problem('invalid_input', 'subject only narrows a remembered rule: give remember too.');
            }
            $answer['subject'] = $subject;
        }

        return new Input($answer);
    }
}
