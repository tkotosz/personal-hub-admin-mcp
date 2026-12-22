<?php

declare(strict_types=1);

use App\Domain\Caller;
use App\Domain\Gateway;
use App\Infrastructure\Auth\Guard;
use App\Infrastructure\Correlation;
use App\Infrastructure\Events\FromTheRequest;
use App\Infrastructure\Events\SentAtOnce;
use App\Infrastructure\Events\ToolCalls;
use App\Infrastructure\Metrics;
use App\Infrastructure\Operations;
use App\Infrastructure\RegisteredGateway;
use App\Presentation\Http\Api;
use App\Presentation\Http\Mcp\Login;
use Mcp\Server\NativeClock;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Tkotosz\CloudEventsOutbox\Amqp\AmqpPublisher;
use Tkotosz\CloudEventsOutbox\Amqp\AmqpUrl;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\Container\Container;
use Turnout\Application;
use Turnout\Environment;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

return [
    Application::class => Api::class,
    ClockInterface::class => NativeClock::class,
    DateTimeZone::class => static fn(Container $c): DateTimeZone =>
        new DateTimeZone($c->get(Environment::class)->variable('OWNER_ZONE') ?: 'UTC'),
    HttpClientInterface::class => static fn(): HttpClientInterface =>
        HttpClient::create(['timeout' => 2, 'max_duration' => 3, 'max_redirects' => 0]),
    Metrics::class => static fn(): Metrics => new Metrics(dirname(__DIR__) . '/var/metrics.json'),
    Operations::class => static fn(Container $c): Operations =>
        new Operations(
            $c->get(Environment::class)->variable('MCP_MANIFEST') ?: dirname(__DIR__) . '/var/manifest.json'
        ),
    Gateway::class => RegisteredGateway::class,
    RegisteredGateway::class => static function (Container $c): RegisteredGateway {
        $env = $c->get(Environment::class);
        return new RegisteredGateway(
            $c->get(HttpClientInterface::class),
            (string)$env->variable('GATEWAY_URL'),
            (string)$env->variable('GATEWAY_SECRET'),
            $c->get(Correlation::class),
            $c->get(Operations::class),
            $c->get(Caller::class),
        );
    },
    // Every tool call told to the hub (`admin-mcp.tool.called`) when it has a message broker. The
    // answer waits for the broker to take the event: a few milliseconds, nothing when the broker is
    // stopped, a second when nothing answers at its address, and 12 when it is frozen (the login's own
    // limit in the extension's library, which no setting changes).
    ToolCalls::class => static function (Container $c): ToolCalls {
        $url = (string)$c->get(Environment::class)->variable('MESSAGE_BROKER_URL');
        $correlation = $c->get(Correlation::class);
        return new ToolCalls($url === '' ? null : new EventRecorder(
            new SentAtOnce(static function () use ($url): AmqpPublisher {
                $connection = new AMQPConnection([
                    ...AmqpUrl::credentials($url),
                    'connect_timeout' => 1, 'read_timeout' => 1, 'write_timeout' => 1, 'rpc_timeout' => 1,
                ]);
                $connection->connect();
                return new AmqpPublisher(new AMQPChannel($connection));
            }),
            'admin-mcp',
            [new FromTheRequest($correlation, $c->get(Caller::class))],
        ), $correlation);
    },
    // Resolve login settings only on protected routes. Health and the CLI map work before setup.
    Login::class => static function (Container $c): Login {
        $env = $c->get(Environment::class);
        // a comma-separated setting, empty entries left out
        $list = static fn(string $name): array => array_values(array_filter(
            explode(',', (string)$env->variable($name)),
            static fn(string $entry): bool => $entry !== '',
        ));
        return new Login(static fn(): Guard => new Guard(
            (string)$env->variable('IDENTITY_ISSUER'),
            (string)$env->variable('MCP_RESOURCE'),
            (string)$env->variable('ADMIN_EMAIL'),
            $c->get(HttpClientInterface::class),
            dirname(__DIR__) . '/var/issuer-keys.json',
            $list('MCP_CLIENTS'),
            $list('MCP_ORIGINS'),
            $env->variable('IDENTITY_JWKS_URL') ?: null,
        ));
    },
    Traces::class => static fn(): Traces =>
        new Traces(dirname(__DIR__) . '/var/traces', Keep::Failures, values: false, root: dirname(__DIR__)),
];
