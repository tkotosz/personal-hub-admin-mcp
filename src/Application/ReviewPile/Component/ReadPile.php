<?php

declare(strict_types=1);

namespace App\Application\ReviewPile\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\Intake;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadPile
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $pile = BrainPayload::query($this->gateway->execute('ReviewPile', $input->data), 'brainReviewPile');
        if ($pile instanceof Problem) {
            return $pile;
        }
        $page = $pile['pageInfo'] ?? null;
        if (!is_array($pile['nodes'] ?? null) || !is_array($page) || !is_int($pile['totalCount'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        $nodes = [];
        foreach ($pile['nodes'] as $node) {
            if (is_array($node) && is_string($node['proposalId'] ?? null)) {
                $nodes[] = Intake::proposal($node);
            }
        }

        return new Reply([
            'nodes' => $nodes,
            'pageInfo' => ['hasNextPage' => ($page['hasNextPage'] ?? null) === true,
            'endCursor' => $page['endCursor'] ?? null],
            'totalCount' => $pile['totalCount'],
        ]);
    }
}
