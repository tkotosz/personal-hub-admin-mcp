<?php

declare(strict_types=1);

namespace App\Application\GetSpending\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadSpending
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('GetSpending', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $spending = $answer->data['itemSpending'] ?? null;
        if (!is_array($spending)) {
            return new Problem('unavailable', 'Spending totals are unavailable. Try again shortly.');
        }
        return new Reply([
            'filters' => [
                'groupBy' => $input->data['groupBy'],
                'from' => $input->data['from'] ?? null,
                'to' => $input->data['to'] ?? null,
            ],
            'currencyPolicy' => 'separate; no conversion; item prices less refunds; shipping excluded',
            'itemSpending' => $spending,
        ]);
    }
}
