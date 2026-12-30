<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MergeSpots\MergeSpots;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class MergeSpotsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the explore service merges spots')]
    public function merges(): void
    {
        $this->gateway->answers['MergeSpots'] = new Reply(['mergeSpots' => [
            'spot' => SpotReplies::spot(), 'userErrors' => [],
        ]]);
    }

    #[When('/^the agent merges (nothing|"[^"]*") into (nothing|"[^"]*")$/')]
    public function agentMerges(string $merge, string $keep): void
    {
        $this->run(['keep' => self::id($keep), 'merge' => self::id($merge)]);
    }

    #[Then('the merged spot is given with where to see it')]
    public function isGiven(): void
    {
        Assert::eq($this->last->value, new Reply(['spot' => SpotReplies::SHOWN]));
    }

    #[Then('the explore service was told to keep :keep and to merge :merge into it')]
    public function wasTold(string $keep, string $merge): void
    {
        Assert::same($this->gateway->calls, [['MergeSpots', ['keep' => $keep, 'merge' => $merge]]]);
    }

    private static function id(string $quoted): ?string
    {
        return $quoted === 'nothing' ? null : trim($quoted, '"');
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(MergeSpots::class, new Input($input));
    }
}
