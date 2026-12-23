<?php

declare(strict_types=1);

namespace App\Application\GetFoodDays\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;
use Safe\DateTimeImmutable;

/** From which day through which: one day when only that is given. */
final readonly class CheckFoodDays
{
    public const int MOST_DAYS = 100;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'from' => InventoryInput::day(...),
            'through' => InventoryInput::day(...),
        ], ['from']);
        if ($given instanceof Problem) {
            return $given;
        }
        $given += ['through' => $given['from']];
        ['from' => $from, 'through' => $through] = $given;
        if (!is_string($from) || !is_string($through) || $through < $from) {
            return new Problem('invalid_input', 'through must not be before from.');
        }
        $days = new DateTimeImmutable($from)->diff(new DateTimeImmutable($through))->days;

        return $days < self::MOST_DAYS
            ? new Input($given)
            : new Problem('invalid_input', 'At most ' . self::MOST_DAYS . ' days at once.');
    }
}
