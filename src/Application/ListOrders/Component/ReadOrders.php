<?php

declare(strict_types=1);

namespace App\Application\ListOrders\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\OrderRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The open orders as the owner sees them, all of them; or a page of the closed ones, the latest closed first. */
final readonly class ReadOrders
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListOrders', $input->data);

        return ($input->data['closed'] ?? null) === true ? self::closed($result) : self::pending($result);
    }

    private static function pending(Reply|Problem $result): Reply|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $pending = $result->data['pendingOrders'] ?? null;
        $orders = is_array($pending) ? InventoryAnswer::rows($pending['orders'] ?? null) : null;
        $waiting = is_array($pending) ? $pending['mailsWaiting'] ?? null : null;

        return $orders === null || !is_int($waiting) ? InventoryAnswer::unavailable() : new Reply([
            'orders' => array_map(OrderRows::order(...), $orders),
            'totalCount' => count($orders),
            'nextCursor' => null,
            'mailsWaiting' => $waiting,
        ]);
    }

    private static function closed(Reply|Problem $result): Reply|Problem
    {
        $page = InventoryAnswer::page($result, 'closedOrders');

        return $page instanceof Problem ? $page : new Reply([
            'orders' => array_map(OrderRows::order(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
            'mailsWaiting' => null,
        ]);
    }
}
