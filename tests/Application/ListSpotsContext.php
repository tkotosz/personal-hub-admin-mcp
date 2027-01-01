<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListSpots\ListSpots;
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

final readonly class ListSpotsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service has a spot')]
    public function hasASpot(): void
    {
        $this->gateway->answers['ListSpots'] = new Reply(['spots' => [SpotReplies::spot()]]);
    }

    #[Given('the explore service has a ride')]
    public function hasARide(): void
    {
        $this->gateway->answers['ListSpots'] = new Reply(['spots' => [SpotReplies::ride()]]);
    }

    #[Given('the explore service is down')]
    public function isDown(): void
    {
        $this->gateway->answers['ListSpots'] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[Given('the explore service answers without the spots')]
    public function answersWithout(): void
    {
        $this->gateway->answers['ListSpots'] = new Reply(['spots' => null]);
    }

    #[When('/^the owner asks for (their places to visit|the places they were at|(?:not )?all places.*)$/')]
    public function asksFor(string $which): void
    {
        $this->run(match ($which) {
            'their places to visit' => [],
            'the places they were at' => ['been' => true],
            'all places' => ['all' => true],
            'all places, and those still to visit' => ['all' => true, 'been' => false],
            'not all places' => ['all' => false],
            default => throw new RuntimeException("Unknown places $which"),
        });
    }

    #[When('/^the owner asks for those (with|without) a star$/')]
    public function asksForStars(string $how): void
    {
        $this->run(['starred' => $how === 'with']);
    }

    #[When('the owner asks for the waterfalls in :country with :text')]
    public function asksForSome(string $country, string $text): void
    {
        $this->run(['countryCode' => $country, 'kind' => 'WATERFALL', 'text' => $text]);
    }

    #[When('/^the owner asks for places with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'a word for been' => ['been' => 'no'],
            'a word for the star' => ['starred' => 'yes'],
            'a word for all' => ['all' => 'yes'],
            'a country by its name' => ['countryCode' => 'Norland'],
            'a kind nobody knows' => ['kind' => 'VOLCANO'],
            'only spaces as text' => ['text' => ' '],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the spot is listed with its links and where to see it')]
    public function isListed(): void
    {
        Assert::eq($this->last->value, new Reply(['spots' => [SpotReplies::SHOWN]]));
    }

    #[Then('the ride is listed with how long it is, and without the line')]
    public function rideIsListed(): void
    {
        Assert::eq($this->last->value, new Reply(['spots' => [SpotReplies::RIDE_SHOWN]]));
    }

    #[Then('/^the explore service was asked for (those still to visit.*|those the owner was at|all of them)$/')]
    public function wasAskedFor(string $which): void
    {
        Assert::same($this->gateway->calls, [['ListSpots', match ($which) {
            'those still to visit' => ['been' => false],
            'those still to visit, with a star' => ['starred' => true, 'been' => false],
            'those still to visit, without a star' => ['starred' => false, 'been' => false],
            'those the owner was at' => ['been' => true],
            default => [],
        }]]);
    }

    #[Then('the explore service was asked for the waterfalls in :country with :text, still to visit')]
    public function wasAskedForSome(string $country, string $text): void
    {
        Assert::same($this->gateway->calls, [['ListSpots', [
            'countryCode' => $country, 'kind' => 'WATERFALL', 'text' => $text, 'been' => false,
        ]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListSpots::class, new Input($input));
    }
}
