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

/** The steps the tools for places to visit share. */
final readonly class SpotsContext implements Context
{
    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the explore service refuses to :request with :code')]
    public function refuses(string $request, string $code): void
    {
        [$operation, $field, $record] = SpotReplies::REQUESTS[$request];
        $this->gateway->answers[$operation] = new Reply([$field => [
            $record => [],
            'userErrors' => [['path' => [], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('the explore service does not confirm to :request')]
    public function doesNotConfirm(string $request): void
    {
        $operation = SpotReplies::REQUESTS[$request][0];
        $this->gateway->answers[$operation] = new Problem('uncertain', 'No answer came.');
    }

    #[Then('the explore service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the explore service was asked once')]
    public function wasAskedOnce(): void
    {
        Assert::count($this->gateway->calls, 1);
    }
}
