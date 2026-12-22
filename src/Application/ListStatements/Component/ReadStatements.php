<?php

declare(strict_types=1);

namespace App\Application\ListStatements\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The page of statements, the latest month first. */
final readonly class ReadStatements
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = BillAnswer::page($this->gateway->execute('ListStatements', $input->data), 'statements');

        return $page instanceof Problem ? $page : new Reply([
            'statements' => array_map(BillRows::statement(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
