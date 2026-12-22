<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddCoupon\AddCoupon;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class AddCouponContext implements Context
{
    private const string STORE = 'owner/dddddddd-0000-0000-0000-000000000001';
    private const string OTHER_STORE = 'owner/dddddddd-0000-0000-0000-000000000002';
    private const string NEW_STORE = 'owner/dddddddd-0000-0000-0000-000000000003';
    private const array WHOLE = [
        'store' => 'Example store',
        'gives' => '500 Ft off from 5000 Ft',
        'validFrom' => '2026-01-08',
        'validTo' => '2026-01-20',
        'barcode' => '0012345678905',
        'barcodeFormat' => 'ean13',
        'minimumSpend' => 5000,
        'paperOnly' => true,
        'conditions' => 'Once, not for gift cards.',
    ];

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $lastResult,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[Given('Brain has the store :name')]
    public function brainHasTheStore(string $name): void
    {
        $this->stores([
            // a search finds memories that only mention the store as well
            ['id' => self::OTHER_STORE, 'title' => "$name car park"],
            ['id' => self::STORE, 'title' => $name],
        ]);
        $this->gateway->answers['MakeStore'] = BrainReplies::done(
            'createBrainMemory',
            'a-store',
            ['memory' => ['id' => self::NEW_STORE]],
        );
    }

    #[Given('Brain has another place called :name')]
    public function brainHasAnother(string $name): void
    {
        $this->stores([['id' => self::STORE, 'title' => $name], ['id' => self::OTHER_STORE, 'title' => $name]]);
    }

    #[Given('/^((?:mak|link|not|sett)ing (?:the \w+|it)|a coupon without id) fails$/')]
    public function fails(string $step): void
    {
        $operation = match ($step) {
            'making the coupon', 'a coupon without id' => 'AddCoupon',
            'making the store' => 'MakeStore',
            'linking the store' => 'LinkMemories',
            'noting it' => 'AddCouponNote',
            'setting the reminder' => 'SetCouponReminder',
            default => throw new RuntimeException("Unknown step $step"),
        };
        $this->gateway->answers[$operation] = $step === 'a coupon without id'
            ? BrainReplies::done('createBrainMemory', 'a-coupon', ['memory' => null])
            : new Problem('uncertain', 'No answer.');
    }

    #[Given('/^((?!the list).+) cannot be read$/')]
    public function cannotBeRead(string $what): void
    {
        $row = [
            'id' => CouponsContext::COUPON,
            'title' => 'Example store: 500 Ft off from 5000 Ft',
            'happenedFrom' => '2026-01-07T23:00:00.000Z',
            'happenedTo' => '2026-01-20T22:59:59.000Z',
            'properties' => CouponsContext::PROPERTIES,
        ];
        [$operation, $answer] = match ($what) {
            'the coupons\' answer' => ['FindCoupons', new Reply(['brainMemories' => []])],
            'a coupon of the list' => ['FindCoupons', new Reply(['brainMemories' => ['nodes' => [['title' => 'x']]]])],
            'the search for the store' => ['FindStores', new Problem('unavailable', 'down')],
            'the stores\' answer' => ['FindStores', new Reply(['brainSearch' => []])],
            'a store of the answer' => ['FindStores', new Reply(['brainSearch' => ['hits' => [
                ['memory' => ['id' => 'x', 'title' => 'Example store']],
            ]]])],
            'the coupon found' => ['ReadCoupon', new Problem('unavailable', 'down')],
            'the coupon\'s links' => ['ReadCoupon', new Reply(['brainMemory' => ['notes' => []]])],
            default => throw new RuntimeException("Unknown answer $what"),
        };
        if ($operation === 'ReadCoupon') {
            $this->gateway->answers['FindCoupons'] = new Reply(['brainMemories' => ['nodes' => [$row]]]);
        }
        $this->gateway->answers[$operation] = $answer;
    }

    #[When('I add the coupon :gives of :store valid from :from to :to with everything it says')]
    public function addWhole(string $gives, string $store, string $from, string $to): void
    {
        $this->add(['store' => $store, 'gives' => $gives, 'validFrom' => $from, 'validTo' => $to] + self::WHOLE);
    }

    #[When('I add the coupon :gives of :store valid from :from to :to')]
    public function addForDays(string $gives, string $store, string $from, string $to): void
    {
        $this->add(['store' => $store, 'gives' => $gives, 'validFrom' => $from, 'validTo' => $to]);
    }

    #[When('I add the coupon :gives of :store valid to :to')]
    public function addUntil(string $gives, string $store, string $to): void
    {
        $this->add(['store' => $store, 'gives' => $gives, 'validTo' => $to]);
    }

    #[When('I add a coupon where paper only is :paperOnly')]
    public function addPaperOnly(string $paperOnly): void
    {
        $this->add(['store' => 'Example store', 'gives' => '500 Ft off', 'validTo' => '2026-01-20']
            + ($paperOnly === 'not known' ? [] : ['paperOnly' => $paperOnly === 'true']));
    }

    #[When('I add a coupon that gives a text of :count letters')]
    public function addLong(int $count): void
    {
        $this->add(['store' => 'Example store', 'gives' => str_repeat('x', $count), 'validTo' => '2026-01-20']);
    }

    #[When('I add the same coupon again')]
    public function addAgain(): void
    {
        $this->add(self::WHOLE);
    }

    #[When('I add the same coupon again without its barcode')]
    public function addAgainWithoutBarcode(): void
    {
        $this->add(array_diff_key(self::WHOLE, ['barcode' => 1, 'barcodeFormat' => 1]));
    }

    #[When('I add the same coupon again with another barcode')]
    public function addAgainWithAnotherBarcode(): void
    {
        $this->add(['barcode' => '4006381333931'] + self::WHOLE);
    }

    #[When('/^I add a coupon with (.+)$/')]
    public function addWrong(string $problem): void
    {
        $this->add(match ($problem) {
            'no store' => array_diff_key(self::WHOLE, ['store' => 1]),
            'nothing it gives' => ['gives' => ' '] + self::WHOLE,
            'no last day' => array_diff_key(self::WHOLE, ['validTo' => 1]),
            'a first day that does not exist' => ['validFrom' => '2026-02-30'] + self::WHOLE,
            'an end before its start' => ['validFrom' => '2026-01-09', 'validTo' => '2026-01-08'] + self::WHOLE,
            'a last day that is over' => ['validFrom' => '2026-01-01', 'validTo' => '2026-01-06'] + self::WHOLE,
            'a format without a barcode' => array_diff_key(self::WHOLE, ['barcode' => 1]),
            'a barcode without a format' => array_diff_key(self::WHOLE, ['barcodeFormat' => 1]),
            'a format nobody knows' => ['barcodeFormat' => 'upc'] + self::WHOLE,
            'an EAN-13 number that is short' => ['barcode' => '012345678905'] + self::WHOLE,
            'an EAN-13 number read wrong' => ['barcode' => '0012345678906'] + self::WHOLE,
            'a negative minimum' => ['minimumSpend' => -1] + self::WHOLE,
            'a minimum with a fraction' => ['minimumSpend' => 99.5] + self::WHOLE,
            'paper only as text' => ['paperOnly' => 'yes'] + self::WHOLE,
            'empty conditions' => ['conditions' => ''] + self::WHOLE,
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the coupon :title is kept for :from to :to with its barcode')]
    public function isKept(string $title, string $from, string $to): void
    {
        Assert::same($this->asked('AddCoupon'), ['input' => [
            'kind' => 'COUPON',
            'title' => $title,
            'origin' => 'a coupon the owner has',
            'happenedFrom' => $from,
            'happenedTo' => $to,
            'properties' => CouponsContext::PROPERTIES,
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('the coupon is kept without properties')]
    public function isKeptWithoutProperties(): void
    {
        $input = $this->asked('AddCoupon')['input'] ?? null;
        Assert::isArray($input);
        Assert::keyNotExists($input, 'properties');
    }

    #[Then('it is linked with :store')]
    public function isLinked(string $store): void
    {
        Assert::same($this->asked('LinkMemories'), ['input' => [
            'fromId' => CouponsContext::COUPON,
            'toId' => $store === 'New store' ? self::NEW_STORE : self::STORE,
            'type' => 'WITH',
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('its conditions are noted')]
    public function isNoted(): void
    {
        Assert::same($this->asked('AddCouponNote'), ['input' => [
            'memoryId' => CouponsContext::COUPON,
            'text' => 'Once, not for gift cards.',
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('nothing is noted')]
    public function nothingNoted(): void
    {
        Assert::null($this->asked('AddCouponNote'));
    }

    #[Then('it has one reminder on :day that closes by itself and opens the coupon')]
    public function hasOneReminder(string $day): void
    {
        $asked = $this->asked('SetCouponReminder');
        Assert::same($asked['key'] ?? null, 'coupon:' . CouponsContext::COUPON);
        $definition = $this->definition();
        unset($definition['steps'], $definition['title']);
        Assert::same($definition, [
            'date' => $day,
            'zone' => 'Europe/Budapest',
            'type' => 'event',
            'closesItself' => true,
            'context' => 'brain:' . CouponsContext::COUPON,
            'link' => CouponsContext::PAGE,
        ]);
    }

    #[Then('the reminder alerts on :days')]
    public function alertsOn(string $days): void
    {
        $result = $this->reply();
        Assert::same($result->data['alertDays'], explode(', ', $days));
        $steps = $this->definition()['steps'];
        Assert::isArray($steps);
        Assert::count($steps, count(explode(', ', $days)));
        foreach ($steps as $step) {
            Assert::isArray($step);
            Assert::same($step['at'], '09:00');
        }
        Assert::same(BrainReplies::at($result, 'validTo'), $this->definition()['date']);
        Assert::same($steps[array_key_last($steps)]['days'] ?? null, 0);
    }

    #[Then('the reminder alerts :count times, the first on :day')]
    public function alertsTimes(int $count, string $day): void
    {
        $days = $this->reply()->data['alertDays'];
        Assert::isArray($days);
        Assert::count($days, $count);
        Assert::same($days[0], $day);
    }

    #[Then('the reminder is called :title')]
    public function isCalled(string $title): void
    {
        Assert::same($this->definition()['title'], $title);
    }

    #[Then('the reminder\'s title is :count characters and ends with :ending')]
    public function titleIsCut(int $count, string $ending): void
    {
        $title = $this->definition()['title'];
        Assert::string($title);
        Assert::same(mb_strlen($title, 'UTF-8'), $count);
        Assert::endsWith($title, $ending);
        Assert::startsWith($title, 'Coupon: Example store: xxx');
    }

    #[Then('the store :name is made')]
    public function storeIsMade(string $name): void
    {
        Assert::same($this->asked('MakeStore'), ['input' => [
            'kind' => 'PLACE',
            'title' => $name,
            'origin' => 'a coupon the owner has',
            'properties' => ['type' => 'shop'],
            'context' => 'Admin MCP',
        ]]);
    }

    #[Then('no store is made')]
    public function noStoreIsMade(): void
    {
        Assert::null($this->asked('MakeStore'));
    }

    #[Then('no coupon is made')]
    public function noCouponIsMade(): void
    {
        Assert::null($this->asked('AddCoupon'));
        Assert::notNull($this->asked('SetCouponReminder'));
    }

    #[Then('a coupon is made')]
    public function aCouponIsMade(): void
    {
        Assert::notNull($this->asked('AddCoupon'));
    }

    #[Then('Brain was asked only to :asked')]
    public function askedOnly(string $asked): void
    {
        $changes = array_intersect(
            BrainReplies::operations($this->gateway),
            ['AddCoupon', 'MakeStore', 'LinkMemories', 'AddCouponNote'],
        );
        Assert::same(implode(', ', array_map(static fn(string $operation): string => match ($operation) {
            'LinkMemories' => 'link',
            'AddCouponNote' => 'note',
            default => $operation,
        }, $changes)), $asked);
    }

    #[Then('the coupon receipt says it was there already')]
    public function saysThereAlready(): void
    {
        Assert::true($this->reply()->data['alreadyThere']);
        Assert::same($this->reply()->data['title'], 'Example store: 500 Ft off from 5000 Ft');
    }

    #[Then('the coupon receipt says it is new, with :count steps')]
    public function receipt(int $count): void
    {
        $data = $this->reply()->data;
        $steps = $data['steps'];
        unset($data['steps'], $data['alertDays']);
        Assert::same($data, [
            'couponId' => CouponsContext::COUPON,
            'title' => 'Example store: 500 Ft off from 5000 Ft',
            'validFrom' => '2026-01-08',
            'validTo' => '2026-01-20',
            'alreadyThere' => false,
            'adminPath' => CouponsContext::PAGE,
            'reminder' => ['id' => 'r-1', 'status' => 'OPEN', 'nextAlert' => '2026-01-08T08:00:00Z'],
        ]);
        Assert::isArray($steps);
        Assert::count($steps, $count);
        Assert::same($steps[0], ['what' => 'made the coupon', 'actionId' => 'a-coupon']);
        Assert::same(BrainReplies::operations($this->gateway), [
            'FindCoupons', 'FindStores', 'AddCoupon', 'LinkMemories', 'AddCouponNote', 'SetCouponReminder',
        ]);
        Assert::same($this->asked('FindCoupons'), [
            'from' => '2026-01-08T00:00:00+01:00', 'to' => '2026-01-20T23:59:59+01:00',
        ]);
        Assert::same($this->asked('FindStores'), ['store' => 'Example store']);
    }

    #[Then('the refusal says that adding it again is safe')]
    public function againIsSafe(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::endsWith(
            $this->lastResult->value->message,
            ' Adding the same coupon again is safe: it does only what is missing.',
        );
    }

    /** @param array<string, mixed> $input */
    private function add(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(AddCoupon::class, new Input($input));
    }

    private function reply(): Reply
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class, print_r($this->lastResult->value, true));

        return $this->lastResult->value;
    }

    /** @return array<string, mixed>|null the variables an operation was called with; null when it was not */
    private function asked(string $operation): ?array
    {
        return array_find($this->gateway->calls, static fn(array $call): bool => $call[0] === $operation)[1] ?? null;
    }

    /** @return array<mixed> */
    private function definition(): array
    {
        $definition = $this->asked('SetCouponReminder')['definition'] ?? null;
        Assert::isArray($definition);

        return $definition;
    }

    /** @param list<array{id: string, title: string}> $places */
    private function stores(array $places): void
    {
        $this->gateway->answers['FindStores'] = new Reply(['brainSearch' => ['hits' => array_map(
            static fn(array $place): array => ['memory' => $place],
            $places,
        )]]);
    }
}
