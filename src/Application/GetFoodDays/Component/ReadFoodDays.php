<?php

declare(strict_types=1);

namespace App\Application\GetFoodDays\Component;

use App\Application\Shared\Food\FoodAnswer;
use App\Application\Shared\Food\FoodRows;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** Each day with its meals and, where there is one, its order. */
final readonly class ReadFoodDays
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('GetFoodDays', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $days = InventoryAnswer::rows($answer->data['foodDays'] ?? null);
        $orderedDays = InventoryAnswer::rows($answer->data['foodOrderedDays'] ?? null);
        if ($days === null || $orderedDays === null) {
            return FoodAnswer::ofMeals()->unavailable();
        }
        $ordered = array_column($orderedDays, null, 'day');

        return new Reply(['days' => array_map(static function (array $day) use ($ordered): array {
            $name = $day['day'] ?? null;
            $order = is_string($name) ? $ordered[$name] ?? null : null;

            return [
                ...FoodRows::day($day),
                'orderedLunch' => is_array($order) ? FoodRows::ordered($order) : null,
            ];
        }, $days)]);
    }
}
