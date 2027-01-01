<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** The steps the trip tools share. */
final readonly class TripsContext implements Context
{
    public function __construct(private LastResult $last, private InMemoryGateway $gateway)
    {
    }

    #[Given('the trips service refuses to :request with :code')]
    public function refuses(string $request, string $code): void
    {
        [$operation, $field] = PlanReplies::REQUESTS[$request];
        $this->gateway->answers[$operation] = new Reply([$field => [
            'plan' => null, 'trip' => null, 'lake' => null,
            'userErrors' => [['path' => ['input', 'here'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('the trips service does not confirm to :request')]
    public function doesNotConfirm(string $request): void
    {
        $this->gateway->answers[PlanReplies::REQUESTS[$request][0]] = new Problem('uncertain', 'No answer came.');
    }

    #[Given('the trips service answers to :request without a plan')]
    public function answersWithout(string $request): void
    {
        $this->gateway->answers[PlanReplies::REQUESTS[$request][0]] = PlanReplies::done($request, [
            'plan' => ['trip' => null, 'head' => null, 'days' => null], 'trip' => ['id' => null],
        ]);
    }

    #[Given('the trips service answers to :request without a lake')]
    public function answersWithoutLake(string $request): void
    {
        $this->gateway->answers[PlanReplies::REQUESTS[$request][0]] = PlanReplies::done($request, ['lake' => null]);
    }

    #[Given('the trips service is down')]
    public function isDown(): void
    {
        foreach (['ListTripYear', 'ListTrails', 'ReadTripPlan', 'ListLakes'] as $read) {
            $this->gateway->answers[$read] = new Problem('unavailable', 'Hub could not complete this read.');
        }
    }

    #[Then('the trips service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the trips service was asked once')]
    public function wasAskedOnce(): void
    {
        Assert::count($this->gateway->calls, 1);
    }

    #[Then('/^(no one is told|it is said) that calendar entries and reminders may no longer fit$/')]
    public function notice(string $which): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['notice'], $which === 'it is said' ? PlanReplies::NOTICE : null);
    }
}
