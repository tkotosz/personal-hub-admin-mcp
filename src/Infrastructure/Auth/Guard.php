<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Domain\Agent;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

use function Safe\file_get_contents;
use function Safe\file_put_contents;
use function Safe\json_decode;
use function Safe\json_encode;
use function Safe\parse_url;
use function Safe\preg_match;
use function Safe\rename;
use function Safe\tempnam;

/**
 * Validates a bearer token against the configured issuer, accepted clients and owner.
 *
 * The issuer's signing keys are kept in the $keyCache file, shared by every worker, for KEYS_FRESH
 * seconds, so a request does not ask the issuer each time. A token the kept keys do not verify
 * makes it ask once more (a key the issuer rotated in since), at most once every REFETCH_AFTER
 * seconds.
 */
final class Guard
{
    private const int KEYS_FRESH = 900;
    private const int REFETCH_AFTER = 60;

    /** @var array<string,Key>|null */
    private ?array $keys = null;

    /** When the keys in use were fetched from the issuer (Unix time). */
    private ?int $fetchedAt = null;

    private const string SCOPES = 'openid email profile offline_access';

    /**
     * @param list<string> $clients the identity provider's clients whose tokens are accepted: it names the
     *     client in the token's audience, not this server (no resource binding). Each is an agent's: that is how
     *     the server knows which one is calling
     * @param list<string> $allowedOrigins
     * @param string|null $keysUrl where the issuer's keys are fetched, without its discovery document: its
     *     address on the internal network, as the hub's gateways use (null: discovered from the issuer)
     */
    public function __construct(
        private readonly string $issuer,
        private readonly string $resource,
        private readonly string $owner,
        private readonly HttpClientInterface $httpClient,
        private readonly string $keyCache,
        private readonly array $clients,
        private readonly array $allowedOrigins = [],
        private readonly ?string $keysUrl = null,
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
        if ($clients === [] || in_array('', $clients, true)) {
            throw new InvalidArgumentException('Name the clients whose tokens are accepted.');
        }
        foreach ($clients as $client) {
            if (Agent::tryFrom($client) === null) {
                throw new InvalidArgumentException("No agent has the client $client.");
            }
        }
    }

    /** Validate every protected request. Origin is required when the client sends it. */
    public function authenticate(string $authorization, ?string $origin = null): AuthenticatedPrincipal
    {
        if ($origin !== null && ($origin === '' || !in_array($origin, $this->allowedOrigins, true))) {
            throw new AuthenticationFailed('Untrusted origin.');
        }
        preg_match('/^Bearer ([A-Za-z0-9._~-]+)$/i', trim($authorization), $match);
        $token = $match[1] ?? null;
        if ($token === null) {
            throw new AuthenticationFailed('Bearer token required.');
        }
        try {
            $claims = (array) JWT::decode($token, $this->keys());
        } catch (Throwable $e) {
            if (!$this->refetchKeys()) {
                throw new AuthenticationFailed('Invalid access token.', 0, $e);
            }
            try {
                $claims = (array) JWT::decode($token, $this->keys());
            } catch (Throwable $again) {
                throw new AuthenticationFailed('Invalid access token.', 0, $again);
            }
        }
        if (($claims['iss'] ?? null) !== $this->issuer) {
            throw new AuthenticationFailed('Wrong token issuer.');
        }
        $agent = $this->agentOf($claims['aud'] ?? null);
        if ($agent === null) {
            throw new AuthenticationFailed('Token issued to another client.');
        }
        $tokenOwner = $claims['email'] ?? null;
        if (
            ($claims['email_verified'] ?? false) !== true
            || !is_string($tokenOwner) || !hash_equals(strtolower($this->owner), strtolower($tokenOwner))
        ) {
            throw new AuthenticationFailed('Wrong or unverified token owner.');
        }
        $expires = $claims['exp'] ?? null;
        $issued = $claims['iat'] ?? null;
        $now = time();
        if (!is_int($expires) || !is_int($issued) || $issued > $now || $expires <= $now) {
            throw new AuthenticationFailed('Token lifetime claims required.');
        }
        $subject = $claims['sub'] ?? null;
        if (!is_string($subject) || $subject === '') {
            throw new AuthenticationFailed('Missing token subject.');
        }
        return new AuthenticatedPrincipal($subject, $tokenOwner, $agent);
    }

    /** The host requests must name: the resource's (lowercase). */
    public function resourceHost(): string
    {
        return strtolower((string) parse_url($this->resource, PHP_URL_HOST));
    }

    /** @return list<string> the origins a request may come from */
    public function trustedOrigins(): array
    {
        return $this->allowedOrigins;
    }

    /** @return array<string,string|list<string>> OAuth protected-resource metadata (RFC 9728). */
    public function protectedResourceMetadata(): array
    {
        return [
            'resource' => $this->resource,
            'authorization_servers' => [$this->issuer],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => explode(' ', self::SCOPES),
        ];
    }

    public function challenge(): string
    {
        $metadata = $this->origin($this->resource) . '/.well-known/oauth-protected-resource/mcp';
        return 'Bearer resource_metadata="' . $metadata . '", scope="' . self::SCOPES . '"';
    }

    /** @return array<string,Key> */
    private function keys(): array
    {
        if ($this->keys !== null) {
            return $this->keys;
        }
        $kept = $this->kept();
        if ($kept !== null && time() - $kept['fetched'] < self::KEYS_FRESH) {
            try {
                $this->use($kept['keys'], $kept['fetched']);
                return $this->keys ?? [];
            } catch (Throwable) {
                // kept keys that no longer parse are fetched again
            }
        }
        return $this->fetch();
    }

    /** Whether keys newer than the ones that failed are now in use. */
    private function refetchKeys(): bool
    {
        if ($this->fetchedAt === null) {
            return false;
        }
        $kept = $this->kept();
        if ($kept !== null && $kept['fetched'] > $this->fetchedAt) {
            $this->use($kept['keys'], $kept['fetched']);
            return true;
        }
        if (time() - $this->fetchedAt < self::REFETCH_AFTER) {
            return false;
        }
        try {
            $this->fetch();
        } catch (AuthenticationFailed) {
            return false;
        }
        return true;
    }

    /** @param list<mixed> $entries */
    private function use(array $entries, int $fetchedAt): void
    {
        $this->keys = JWK::parseKeySet(['keys' => $entries]);
        $this->fetchedAt = $fetchedAt;
    }

    /** @return array{fetched: int, keys: list<mixed>}|null the keys another request kept, for this issuer */
    private function kept(): ?array
    {
        try {
            $kept = is_file($this->keyCache) ? json_decode(file_get_contents($this->keyCache), true) : null;
        } catch (Throwable) {
            $kept = null;
        }
        if (
            !is_array($kept) || ($kept['issuer'] ?? null) !== $this->issuer
            || !is_int($kept['fetched'] ?? null) || !is_array($kept['keys'] ?? null) || !array_is_list($kept['keys'])
        ) {
            return null;
        }
        return ['fetched' => $kept['fetched'], 'keys' => $kept['keys']];
    }

    /**
     * Keeps the keys for the other requests: written beside the file and renamed over it, so a
     * reader sees the old keys or the new ones. A cache that cannot be written only costs a fetch.
     *
     * @param list<mixed> $entries
     */
    private function keep(array $entries): void
    {
        try {
            $next = tempnam(dirname($this->keyCache), 'issuer-keys');
            $document = ['issuer' => $this->issuer, 'fetched' => $this->fetchedAt, 'keys' => $entries];
            file_put_contents($next, json_encode($document));
            rename($next, $this->keyCache);
        } catch (Throwable) {
            return;
        }
    }

    /** @return array<string,Key> */
    private function fetch(): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->keysUrl ?? $this->discoveredKeysUrl());
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException('JWKS unavailable.');
            }
            $document = $response->toArray();
            $entries = $document['keys'] ?? null;
            if (!is_array($entries)) {
                throw new RuntimeException('Invalid JWKS.');
            }
            $keys = array_filter($entries, static fn(mixed $key) =>
                is_array($key) &&
                ($key['kty'] ?? null) === 'RSA' && ($key['alg'] ?? null) === 'RS256'
                && ($key['use'] ?? 'sig') === 'sig');
            $entries = array_values($keys);
            $this->use($entries, time());
            $this->keep($entries);
            return $this->keys ?? [];
        } catch (Throwable $e) {
            throw new AuthenticationFailed('Issuer key discovery failed.', 0, $e);
        }
    }

    /** The keys' address, from the issuer's discovery document. */
    private function discoveredKeysUrl(): string
    {
        $discovery = $this->httpClient->request(
            'GET',
            rtrim($this->issuer, '/') . '/.well-known/openid-configuration'
        );
        if ($discovery->getStatusCode() !== 200) {
            throw new RuntimeException('Issuer discovery unavailable.');
        }
        $configuration = $discovery->toArray();
        if (
            ($configuration['issuer'] ?? null) !== $this->issuer
            || !is_string($configuration['jwks_uri'] ?? null)
        ) {
            throw new RuntimeException('Invalid issuer discovery.');
        }
        if ($this->origin($configuration['jwks_uri']) !== $this->origin($this->issuer)) {
            throw new RuntimeException('JWKS URI is outside issuer origin.');
        }
        return $configuration['jwks_uri'];
    }

    /** The agent the token was issued to: its one audience, when that is an accepted client. */
    private function agentOf(mixed $audience): ?Agent
    {
        $audience = is_array($audience) && count($audience) === 1 ? $audience[0] ?? null : $audience;
        return is_string($audience) && in_array($audience, $this->clients, true) ? Agent::tryFrom($audience) : null;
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
