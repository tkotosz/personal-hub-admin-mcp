<?php

declare(strict_types=1);

namespace App\Application\TickTripTodo\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Trips\PlanAnswer;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The to-do as it is now, and those of the trip that are still open. */
final readonly class TickTodo
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $plan = PlanAnswer::trips()->changed(
            $this->gateway->execute('TickTripTodo', $input->data),
            'tickTripTodo',
            'plan',
        );
        if ($plan instanceof Problem) {
            return $plan;
        }
        $head = is_array($plan['head'] ?? null) ? $plan['head'] : [];
        $todos = array_map(PlanRows::known(...), InventoryAnswer::rows($head['todos'] ?? null) ?? []);
        $todo = array_find(
            $todos,
            static fn(array $todo): bool => ($todo['id'] ?? null) === $input->data['todoId'],
        );

        return $todo === null || !is_array($plan['trip'] ?? null) ? PlanAnswer::trips()->uncertain() : new Reply([
            'trip' => PlanRows::trip($plan['trip']),
            'todo' => $todo,
            'stillOpen' => array_values(array_filter(
                $todos,
                static fn(array $todo): bool => ($todo['isDone'] ?? null) !== true,
            )),
        ]);
    }
}
