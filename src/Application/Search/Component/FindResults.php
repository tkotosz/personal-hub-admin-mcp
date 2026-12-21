<?php

declare(strict_types=1);

namespace App\Application\Search\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class FindResults
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        return $this->gateway->execute('Search', $input->data);
    }
}
