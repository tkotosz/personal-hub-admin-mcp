<?php

declare(strict_types=1);

namespace App\Application\WithdrawQuestion\Component;

use App\Application\Shared\Questions\QuestionAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class TakeBack
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $taken = QuestionAnswer::questions()->changed(
            $this->gateway->execute('WithdrawQuestion', ['id' => $input->data['questionId']]),
            'withdrawAutomationDecision',
            'decision',
        );

        return $taken instanceof Problem ? $taken : new Reply(['question' => QuestionAnswer::row($taken)]);
    }
}
