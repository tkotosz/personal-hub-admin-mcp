<?php

declare(strict_types=1);

namespace App\Application\AnswerReview\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\Intake;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class AnswerProposal
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = BrainPayload::read(
            $this->gateway->execute('AnswerReview', ['input' => $input->data]),
            'answerBrainProposal',
            true,
        );
        if ($answer instanceof Problem) {
            return $answer;
        }
        $proposal = Intake::optional($answer['proposal'] ?? null, true);
        if ($proposal === null || !is_int($answer['settled'] ?? null)) {
            return BrainPayload::unconfirmed(true);
        }

        return new Reply([
            'proposal' => $proposal,
            'rule' => Intake::optional($answer['rule'] ?? null, false),
            'settled' => $answer['settled'],
        ]);
    }
}
