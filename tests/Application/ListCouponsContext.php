<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListCoupons\ListCoupons;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class ListCouponsContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $lastResult,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has these coupons not over yet:')]
    public function brainHas(TableNode $coupons): void
    {
        $rows = [];
        foreach ($coupons->getColumnsHash() as $number => $coupon) {
            $rows[] = [
                'id' => "owner/cccccccc-0000-0000-0000-00000000000$number",
                'title' => $coupon['title'],
                'happenedFrom' => "{$coupon['from']}T00:00:00+01:00",
                'happenedTo' => "{$coupon['to']}T23:59:59+01:00",
                'properties' => $coupon['used'] === '' ? [] : ['used_on' => $coupon['used']],
            ];
        }
        $this->gateway->answers['ListCoupons'] = new Reply(['brainMemories' => ['nodes' => $rows]]);
    }

    #[Given('Brain has no coupons')]
    public function brainHasNone(): void
    {
        $this->gateway->answers['ListCoupons'] = new Reply(['brainMemories' => ['nodes' => []]]);
    }

    #[When('I list the coupons')]
    public function iList(): void
    {
        $this->lastResult->value = $this->pipelines->run(ListCoupons::class, new Input([]));
    }

    #[Then('the coupons are:')]
    public function theCouponsAre(TableNode $expected): void
    {
        $rows = [];
        foreach ($this->coupons() as $coupon) {
            $rows[] = [
                'title' => $coupon['title'],
                'from' => $coupon['validFrom'],
                'to' => $coupon['validTo'],
                'valid today' => $coupon['validToday'] === true ? 'yes' : 'no',
            ];
        }
        Assert::same($rows, $expected->getColumnsHash());
    }

    #[Then('Brain was asked for those not over at :moment')]
    public function wasAskedFrom(string $moment): void
    {
        Assert::same($this->gateway->calls, [['ListCoupons', ['from' => $moment, 'to' => null]]]);
    }

    #[Then('the first coupon shows its barcode, its minimum, that only paper is accepted and its page')]
    public function showsAll(): void
    {
        Assert::same($this->coupons(), [[
            'couponId' => CouponsContext::COUPON,
            'title' => 'Example store: 500 Ft off from 5000 Ft',
            'validFrom' => '2026-01-08',
            'validTo' => '2026-01-20',
            'validToday' => false,
            'barcode' => '0012345678905',
            'minimumSpend' => 5000,
            'paperOnly' => true,
            'adminPath' => CouponsContext::PAGE,
        ]]);
    }

    #[Then('there are no coupons to use')]
    public function thereAreNone(): void
    {
        Assert::eq($this->lastResult->value, new Reply(['today' => '2026-01-07', 'coupons' => []]));
    }

    /** @return list<array<mixed>> */
    private function coupons(): array
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class, print_r($this->lastResult->value, true));
        $coupons = $this->lastResult->value->data['coupons'];
        Assert::isList($coupons);
        Assert::allIsArray($coupons);

        return $coupons;
    }
}
