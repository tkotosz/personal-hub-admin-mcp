<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SpotsNear\SpotsNear;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class SpotsNearContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service has a spot near a ride')]
    public function hasASpotNear(): void
    {
        $this->answers(SpotReplies::ride(), [[
            'spot' => SpotReplies::spot(), 'meters' => 1200.5, 'alongMeters' => 30000.0, 'alongSpotMeters' => null,
            'rank' => 1,
        ]]);
    }

    #[Given('the explore service has nothing near a ride')]
    public function hasNothingNear(): void
    {
        $this->answers(SpotReplies::ride(), []);
    }

    #[Given('the explore service does not know the spot')]
    public function doesNotKnow(): void
    {
        $this->answers(null, []);
    }

    #[Given('the explore service answers without those near')]
    public function answersWithout(): void
    {
        $this->answers(SpotReplies::ride(), null);
    }

    #[When('the owner asks what is near :spot')]
    public function asks(string $spot): void
    {
        $this->run(['spotId' => $spot]);
    }

    #[When('/^the owner asks what is within (-?[0-9.]+) meters of "([^"]*)"$/')]
    public function asksWithin(string $meters, string $spot): void
    {
        $this->run(['spotId' => $spot, 'withinMeters' => (float) $meters]);
    }

    #[When('/^the owner asks what is near with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no spot' => [],
            'a distance in words' => ['spotId' => 'spot-2', 'withinMeters' => 'an hour'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the ride is given, and the spot near it with how far it is and where along the ride')]
    public function isGiven(): void
    {
        Assert::eq($this->last->value, new Reply([
            'spot' => SpotReplies::RIDE_SHOWN,
            'near' => [[
                'spot' => SpotReplies::SHOWN, 'meters' => 1200.5, 'alongMeters' => 30000.0, 'alongSpotMeters' => null,
            ]],
        ]));
    }

    #[Then('the ride is given, with nothing near it')]
    public function nothingIsNear(): void
    {
        Assert::eq($this->last->value, new Reply(['spot' => SpotReplies::RIDE_SHOWN, 'near' => []]));
    }

    #[Then('the explore service was asked what is within :meters meters of :spot')]
    public function wasAsked(string $meters, string $spot): void
    {
        Assert::eq($this->gateway->calls, [['SpotsNear', ['id' => $spot, 'withinMeters' => (float) $meters]]]);
    }

    /**
     * @param array<string, mixed>|null $spot
     * @param list<array<string, mixed>>|null $near
     */
    private function answers(?array $spot, ?array $near): void
    {
        $this->gateway->answers['SpotsNear'] = new Reply(['spot' => $spot, 'spotsNear' => $near]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SpotsNear::class, new Input($input));
    }
}
