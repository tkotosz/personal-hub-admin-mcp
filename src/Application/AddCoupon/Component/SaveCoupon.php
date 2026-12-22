<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use App\Application\AddCoupon\Data\Coupon;
use App\Application\AddCoupon\Data\CouponAtStore;
use App\Application\AddCoupon\Data\SavedCoupon;
use App\Application\Shared\Applied;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;
use DateTimeZone;

/**
 * The coupon made, its store too when Brain has no such place, the two linked and the conditions
 * noted: only what is missing. The first refusal stops the rest; trying again goes on from there.
 */
final readonly class SaveCoupon
{
    public const string AGAIN = ' Adding the same coupon again is safe: it does only what is missing.';
    private const string ORIGIN = 'a coupon the owner has';

    public function __construct(private RunSteps $steps, private DateTimeZone $zone)
    {
    }

    public function __invoke(CouponAtStore $at): SavedCoupon|Problem
    {
        $coupon = $at->found->coupon;
        $kept = $at->found->kept;
        $done = [];
        $id = $kept?->id;
        if ($id === null) {
            $made = $this->make($this->couponStep($coupon), $done);
            if ($made instanceof Problem) {
                return $made;
            }
            [$id, $done] = $made;
        }
        if ($at->found->needsStore) {
            $store = $at->store;
            if ($store === null) {
                $made = $this->make(self::storeStep($coupon->store), $done);
                if ($made instanceof Problem) {
                    return $made;
                }
                [$store, $done] = $made;
            }
            $done = $this->run(self::linkStep($id, $store), $done);
        }
        if (!$done instanceof Problem && $at->found->needsNote) {
            $done = $this->run(self::noteStep($id, $coupon->conditions), $done);
        }
        if ($done instanceof Problem) {
            return $done;
        }

        return new SavedCoupon(
            $id,
            $kept->title ?? $coupon->title,
            $coupon->validFrom,
            $coupon->validTo,
            $kept->properties ?? $coupon->properties,
            $kept !== null,
            $done,
        );
    }

    private function couponStep(Coupon $coupon): MemoryStep
    {
        return new MemoryStep('AddCoupon', 'createBrainMemory', [
            'kind' => 'COUPON',
            'title' => $coupon->title,
            'origin' => self::ORIGIN,
            'happenedFrom' => ValidDays::start($coupon->validFrom, $this->zone),
            'happenedTo' => ValidDays::end($coupon->validTo, $this->zone),
        ] + ($coupon->properties === [] ? [] : ['properties' => $coupon->properties]), 'made the coupon');
    }

    private static function storeStep(string $store): MemoryStep
    {
        return new MemoryStep('MakeStore', 'createBrainMemory', [
            'kind' => 'PLACE',
            'title' => $store,
            'origin' => self::ORIGIN,
            'properties' => ['type' => 'shop'],
        ], "made the store \"$store\"");
    }

    private static function linkStep(BrainMemoryId $coupon, BrainMemoryId $store): MemoryStep
    {
        return new MemoryStep(
            'LinkMemories',
            'linkBrainMemories',
            ['fromId' => $coupon->asString(), 'toId' => $store->asString(), 'type' => 'WITH'],
            "linked it with its store {$store->asString()}",
        );
    }

    private static function noteStep(BrainMemoryId $coupon, ?string $conditions): MemoryStep
    {
        return new MemoryStep(
            'AddCouponNote',
            'addBrainNote',
            ['memoryId' => $coupon->asString(), 'text' => $conditions],
            'noted its conditions',
        );
    }

    /**
     * A memory made by a step, and everything done so far.
     *
     * @param list<Applied> $done
     * @return array{BrainMemoryId, list<Applied>}|Problem
     */
    private function make(MemoryStep $step, array $done): array|Problem
    {
        $after = $this->run($step, $done);
        if ($after instanceof Problem) {
            return $after;
        }
        $memory = $after[array_key_last($after)]->payload['memory'] ?? null;
        $id = BrainMemoryId::from(is_array($memory) ? $memory['id'] ?? null : null);

        return $id instanceof Problem ? self::again(BrainPayload::unconfirmed(true)) : [$id, $after];
    }

    /**
     * @param list<Applied> $done
     * @return non-empty-list<Applied>|Problem
     */
    private function run(MemoryStep $step, array $done): array|Problem
    {
        $applied = $this->steps->once($step);

        return $applied instanceof Problem
            ? self::again(RunSteps::stopped($applied, $step, $done, 0))
            : [...$done, $applied];
    }

    private static function again(Problem $problem): Problem
    {
        return new Problem($problem->kind, $problem->message . self::AGAIN);
    }
}
