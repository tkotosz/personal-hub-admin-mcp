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

/**
 * Each day with its meals, what was burned and is to be eaten, and its order where there is one. Without the calories
 * burned, which are the health service's, the meals are given all the same.
 */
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
        $burned = $this->burned($input);

        return new Reply(['days' => array_map(static function (array $day) use ($ordered, $burned): array {
            $name = $day['day'] ?? null;
            $order = is_string($name) ? $ordered[$name] ?? null : null;

            return [
                ...FoodRows::day($day),
                ...FoodRows::energy($day, is_string($name) ? $burned[$name] ?? [] : []),
                'orderedLunch' => is_array($order) ? FoodRows::ordered($order) : null,
            ];
        }, $days)]);
    }

    /** @return array<string, array<mixed>> by day; empty when they are not known */
    private function burned(Input $input): array
    {
        $answer = $this->gateway->execute('GetBurnedDays', $input->data);
        $days = $answer instanceof Problem ? null : InventoryAnswer::rows($answer->data['burnedDays'] ?? null);
        $burned = [];
        foreach ($days ?? [] as $day) {
            if (is_string($day['day'] ?? null)) {
                $burned[$day['day']] = $day;
            }
        }

        return $burned;
    }
}
