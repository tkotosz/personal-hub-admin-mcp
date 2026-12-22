<?php

declare(strict_types=1);

namespace App\Application\ListRules\Component;

use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadRules
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = RuleAnswer::rules()->page($this->gateway->execute('ListRules', $input->data), 'automationRules');

        return $page instanceof Problem ? $page : new Reply([
            'rules' => array_map(RuleRows::rule(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
