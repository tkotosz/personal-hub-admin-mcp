<?php

declare(strict_types=1);

namespace App\Application\ListQuestions\Component;

use App\Application\Shared\Questions\QuestionAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadQuestions
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = QuestionAnswer::questions()->page(
            $this->gateway->execute('ListQuestions', $input->data),
            'automationDecisions',
        );

        return $page instanceof Problem ? $page : new Reply([
            'questions' => array_map(QuestionAnswer::row(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
