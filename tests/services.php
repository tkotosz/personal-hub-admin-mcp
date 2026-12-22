<?php

declare(strict_types=1);

use App\Domain\Agent;
use App\Domain\Caller;
use App\Domain\Gateway;
use App\Infrastructure\Auth\Guard;
use App\Infrastructure\InMemoryGateway;
use App\Infrastructure\Operations;
use App\Presentation\Http\Mcp\Login;
use App\Tests\Application\CurrentExample;
use App\Tests\Support\TestClock;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Tkotosz\Container\Container;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// The test container: what differs from config/services.php, laid over it. tests/TestContainer.php
// boots the application with these (the application tests and the port tests run on it), and so
// can `vendor/bin/turnout shell --services tests/services.php`.

// TURNOUT_EXAMPLES: unset, no runs kept; 1, the example runs kept in var/examples/; any other
// value, kept in that folder, relative to the project unless absolute
$examples = getenv('TURNOUT_EXAMPLES');
$folder = match ($examples) {
    false, '' => null,
    '1' => dirname(__DIR__) . '/var/examples',
    default => str_starts_with($examples, '/') ? $examples : dirname(__DIR__) . "/$examples",
};

return [
    DateTimeZone::class => new DateTimeZone("Europe/Budapest"),
    Login::class => new Login(
        static fn(): Guard => new Guard(
            "https://issuer.example.test",
            "https://admin.example.test/mcp",
            "owner@example.test",
            new MockHttpClient(),
            sys_get_temp_dir() . '/admin-mcp-test-issuer-keys.json',
            ['claude'],
        ),
    ),
    Operations::class => new Operations(__DIR__ . "/fixtures/manifest.json"),
    Gateway::class => InMemoryGateway::class,
    // Claude is signed in, until a test signs in another agent
    Caller::class => static fn(): Caller => new Caller(Agent::Claude),
    // the day a scenario says it is; the real time until it does
    ClockInterface::class => TestClock::class,

    // no runs kept, unless TURNOUT_EXAMPLES asks for the example runs: every run of a use case
    // the scenarios run, with its values (test data), labeled with the scenario running
    // (`Search › Repeated matches appear once`: ExampleContext writes it in CurrentExample). The folder is
    // emptied before the suite, so `most` only has to be more than one suite's runs
    Traces::class => $folder === null ? null : static fn (Container $c): Traces => new Traces(
        $folder,
        Keep::Every,
        values: true,
        most: 10_000,
        root: dirname(__DIR__),
        label: static fn (): ?string => $c->get(CurrentExample::class)->label,
    ),
];
