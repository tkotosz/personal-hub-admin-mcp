<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use App\Application\AddCoupon\Data\CouponAtStore;
use App\Application\AddCoupon\Data\FoundCoupon;
use App\Application\Shared\BrainPayload;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;

/** The place of the store's name; two of that name are the owner's to tell apart. */
final readonly class FindStore
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(FoundCoupon $found): CouponAtStore|Problem
    {
        if (!$found->needsStore) {
            return new CouponAtStore($found, null);
        }
        $name = $found->coupon->store;
        $result = BrainPayload::query($this->gateway->execute('FindStores', ['store' => $name]), 'brainSearch');
        if ($result instanceof Problem) {
            return $result;
        }
        if (!is_array($result['hits'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        $stores = [];
        foreach ($result['hits'] as $hit) {
            $memory = is_array($hit) ? $hit['memory'] ?? null : null;
            $title = is_array($memory) ? $memory['title'] ?? null : null;
            if (is_string($title) && mb_strtolower($title, 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                $id = BrainMemoryId::from($memory['id'] ?? null);
                if ($id instanceof Problem) {
                    return BrainPayload::unconfirmed(false);
                }
                $stores[] = $id;
            }
        }
        if (count($stores) > 1) {
            return new Problem('conflict', "Brain has several places called \"$name\": " . implode(', ', array_map(
                static fn(BrainMemoryId $store): string => $store->asString(),
                $stores,
            )) . '. Ask the owner which one is the store. Nothing was changed.');
        }

        return new CouponAtStore($found, $stores[0] ?? null);
    }
}
