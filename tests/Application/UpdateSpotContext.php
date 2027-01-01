<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\UpdateSpot\UpdateSpot;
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

final readonly class UpdateSpotContext implements Context
{
    private const array CHANGES = [
        'they were there' => ['been' => true],
        'they were not there after all' => ['been' => false],
        'they really dream of it' => ['isStarred' => true],
        'it is no dream any more' => ['isStarred' => false],
        'another name and kind' => ['name' => 'Upper Heron Falls', 'kind' => 'VIEWPOINT'],
        'another position' => ['latitude' => 0, 'longitude' => -34.5],
        'a new note' => ['note' => 'Closed in winter.'],
        'no note any more' => ['note' => null],
        'two links taken away' => ['removeReferences' => ['reference-1', 'reference-2']],
        'nothing' => [],
        'only a latitude' => ['latitude' => 12.5],
        'only a longitude' => ['longitude' => 12.5],
        'a latitude of 91' => ['latitude' => 91, 'longitude' => 0],
        'a longitude of -181' => ['latitude' => 0, 'longitude' => -181],
        'a kind nobody knows' => ['kind' => 'VOLCANO'],
        'a word for been' => ['been' => 'yes'],
        'a word for the star' => ['isStarred' => 'yes'],
        'no links to take away' => ['removeReferences' => []],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service changes spots')]
    public function changesSpots(): void
    {
        $this->gateway->answers['UpdateSpot'] = new Reply(['changeSpot' => [
            'spot' => SpotReplies::spot(), 'userErrors' => [],
        ]]);
    }

    #[When('/^the owner changes "([^"]*)": (.+)$/')]
    public function changes(string $spot, string $change): void
    {
        $this->run(['id' => $spot] + match ($change) {
            'a name of 201 characters' => ['name' => str_repeat('é', 201)],
            'a note of 2001 characters' => ['note' => str_repeat('é', 2001)],
            '21 links to take away' => ['removeReferences' => array_fill(0, 21, 'reference-1')],
            default => self::CHANGES[$change] ?? throw new RuntimeException("Unknown change $change"),
        });
    }

    #[Then('the changed spot is given with where to see it')]
    public function isGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['spot' => SpotReplies::SHOWN]));
    }

    #[Then('/^the explore service was given for "([^"]+)" only (.+)$/')]
    public function wasGiven(string $spot, string $change): void
    {
        $given = $change === 'no note any more' ? ['note' => ''] : self::CHANGES[$change] ?? [];
        Assert::same($this->gateway->calls, [['UpdateSpot', ['input' => ['id' => $spot] + $given]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(UpdateSpot::class, new Input($input));
    }
}
