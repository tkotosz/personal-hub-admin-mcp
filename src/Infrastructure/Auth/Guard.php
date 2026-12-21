<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

use function Safe\parse_url;
use function Safe\preg_match;

/** Validates a bearer token against the configured issuer, resource and owner. */
final class Guard
{
    /** @var array<string,Key>|null */
    private ?array $keys = null;

    /** @param list<string> $allowedOrigins */
    public function __construct(
        private readonly string $issuer,
        private readonly string $resource,
        private readonly string $owner,
        private readonly HttpClientInterface $httpClient,
        private readonly array $allowedOrigins = [],
    ) {
        foreach ([$issuer, $resource] as $url) {
            $parts = parse_url($url);
            $loopback = in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true);
            if (
                filter_var($url, FILTER_VALIDATE_URL) === false
                || (($parts['scheme'] ?? null) !== 'https' && !(($parts['scheme'] ?? null) === 'http' && $loopback))
            ) {
                throw new InvalidArgumentException('Issuer and resource must use HTTPS, except on loopback.');
            }
        }
        if (parse_url($resource, PHP_URL_PATH) !== '/mcp') {
            throw new InvalidArgumentException('Resource must identify /mcp.');
        }
        if ($owner === '') {
            throw new InvalidArgumentException('Owner must not be empty.');
        }
    }

    /** Validate every protected request. Origin is required when the client sends it. */
    public function authenticate(string $authorization, ?string $origin = null): AuthenticatedPrincipal
    {
        if ($origin !== null && ($origin === '' || !in_array($origin, $this->allowedOrigins, true))) {
            throw new AuthenticationFailed('Untrusted origin.');
        }
        if (preg_match('/^Bearer ([A-Za-z0-9._~-]+)$/i', trim($authorization), $match) !== 1 || !isset($match[1])) {
            throw new AuthenticationFailed('Bearer token required.');
        }
        try {
            $claims = (array) JWT::decode($match[1], $this->keys());
        } catch (Throwable $e) {
            throw new AuthenticationFailed('Invalid access token.', 0, $e);
        }
        if (($claims['iss'] ?? null) !== $this->issuer) {
            throw new AuthenticationFailed('Wrong token issuer.');
        }
        if (!$this->hasAudience($claims['aud'] ?? null, $this->resource)) {
            throw new AuthenticationFailed('Wrong token resource.');
        }
        $tokenOwner = $claims['email'] ?? null;
        if (
            ($claims['email_verified'] ?? false) !== true
            || !is_string($tokenOwner) || !hash_equals($this->owner, $tokenOwner)
        ) {
            throw new AuthenticationFailed('Wrong or unverified token owner.');
        }
        if (
            !isset($claims['exp'], $claims['iat']) || !is_int($claims['exp'])
            || !is_int($claims['iat']) || $claims['iat'] > time() || $claims['exp'] <= time()
        ) {
            throw new AuthenticationFailed('Token lifetime claims required.');
        }
        $subject = $claims['sub'] ?? null;
        if (!is_string($subject) || $subject === '') {
            throw new AuthenticationFailed('Missing token subject.');
        }
        return new AuthenticatedPrincipal($subject, $tokenOwner);
    }

    /** @return array<string,string|list<string>> OAuth protected-resource metadata (RFC 9728). */
    public function protectedResourceMetadata(): array
    {
        return [
            'resource' => $this->resource,
            'authorization_servers' => [$this->issuer],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => ['openid', 'email', 'offline_access'],
        ];
    }

    public function challenge(): string
    {
        $metadata = $this->origin($this->resource) . '/.well-known/oauth-protected-resource/mcp';
        return 'Bearer resource_metadata="' . $metadata . '", scope="openid email offline_access"';
    }

    /** @return array<string,Key> */
    private function keys(): array
    {
        if ($this->keys !== null) {
            return $this->keys;
        }
        try {
            $discovery = $this->httpClient->request(
                'GET',
                rtrim($this->issuer, '/') . '/.well-known/openid-configuration'
            );
            if ($discovery->getStatusCode() !== 200) {
                throw new RuntimeException('Issuer discovery unavailable.');
            }
            $configuration = $discovery->toArray(false);
            if (
                ($configuration['issuer'] ?? null) !== $this->issuer
                || !is_string($configuration['jwks_uri'] ?? null)
            ) {
                throw new RuntimeException('Invalid issuer discovery.');
            }
            if ($this->origin($configuration['jwks_uri']) !== $this->origin($this->issuer)) {
                throw new RuntimeException('JWKS URI is outside issuer origin.');
            }
            $response = $this->httpClient->request('GET', $configuration['jwks_uri']);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException('JWKS unavailable.');
            }
            $document = $response->toArray(false);
            if (!isset($document['keys']) || !is_array($document['keys'])) {
                throw new RuntimeException('Invalid JWKS.');
            }
            $keys = array_filter($document['keys'], static fn(mixed $key) =>
                is_array($key) &&
                ($key['kty'] ?? null) === 'RSA' && ($key['alg'] ?? null) === 'RS256'
                && ($key['use'] ?? 'sig') === 'sig');
            return $this->keys = JWK::parseKeySet(['keys' => array_values($keys)]);
        } catch (Throwable $e) {
            throw new AuthenticationFailed('Issuer key discovery failed.', 0, $e);
        }
    }

    private function hasAudience(mixed $audience, string $resource): bool
    {
        return is_string($audience) ? hash_equals($resource, $audience)
            : (is_array($audience) && count($audience) === 1 && isset($audience[0])
                && is_string($audience[0]) && hash_equals($resource, $audience[0]));
    }

    private function origin(string $url): string
    {
        $parts = parse_url($url);
        if (!isset($parts['scheme'], $parts['host'])) {
            throw new RuntimeException('Invalid URL.');
        }
        return strtolower(
            $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
        );
    }
}
