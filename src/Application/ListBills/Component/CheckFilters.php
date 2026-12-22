<?php

declare(strict_types=1);

namespace App\Application\ListBills\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The filters given and the page asked for. */
final readonly class CheckFilters
{
    public function __invoke(Input $input): Input|Problem
    {
        $filter = BillInput::given($input->data, [
            'propertyId' => BillInput::text(...),
            'personal' => BillInput::flag(...),
            'state' => BillInput::state(...),
            'type' => BillInput::type(...),
            'provider' => BillInput::text(...),
            'periodFrom' => BillInput::day(...),
            'periodTo' => BillInput::day(...),
            'inStatement' => BillInput::flag(...),
        ]);
        if ($filter instanceof Problem) {
            return $filter;
        }
        $page = BillInput::given($input->data, [
            'first' => BillInput::pageSize(...),
            'after' => BillInput::text(...),
        ]);

        return $page instanceof Problem
            ? $page
            : new Input(['filter' => $filter ?: null, ...$page + ['first' => 20, 'after' => null]]);
    }
}
