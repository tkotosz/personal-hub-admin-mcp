<?php

declare(strict_types=1);

namespace App\Application\Shared\Links;

use App\Domain\Gateway;
use App\Domain\Problem;

/** The links that work now. One is named by its address, which the owner has, or by its ID. */
final readonly class WorkingLinks
{
    public function __construct(private Gateway $gateway)
    {
    }

    /** @return array<mixed>|Problem the link as the shares service gives it */
    public function find(string $link): array|Problem
    {
        $after = null;
        do {
            $page = LinkAnswer::shares()->page($this->gateway->execute('WorkingShares', ['after' => $after]), 'shares');
            if ($page instanceof Problem) {
                return $page;
            }
            foreach ($page['nodes'] as $share) {
                if (in_array($link, [$share['url'] ?? null, $share['id'] ?? null], true)) {
                    return $share;
                }
            }
            $after = $page['nextCursor'];
        } while ($after !== null);

        return new Problem('not_found', 'No link that works has this address or ID. Nothing was changed. The owner '
            . 'sees every link in Admin at ' . LinkAnswer::ADMIN_PATH . '.');
    }
}
