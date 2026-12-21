<?php

declare(strict_types=1);

use App\Domain\Gateway;
use App\Infrastructure\Auth\Guard;
use App\Infrastructure\Correlation;
use App\Infrastructure\Metrics;
use App\Infrastructure\Operations;
use App\Infrastructure\RegisteredGateway;
use App\Presentation\Http\Api;
use App\Presentation\Http\Mcp\Login;
use Mcp\Server\NativeClock;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;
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
        );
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
