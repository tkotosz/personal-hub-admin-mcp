<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** The steps the anime tools share. */
final readonly class AnimeContext implements Context
{
    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the anime service refuses to :request with :code')]
    public function refuses(string $request, string $code): void
    {
        [$operation, $field, $list] = AnimeReplies::REQUESTS[$request];
        $this->gateway->answers[$operation] = new Reply([$field => [
            $list => [],
            'userErrors' => [['path' => [], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Then('the anime service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }
}
