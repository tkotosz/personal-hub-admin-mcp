<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Agent;
use App\Infrastructure\Auth\AuthenticationFailed;
use App\Infrastructure\Auth\Guard;
use Firebase\JWT\JWT;
use InvalidArgumentException;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\file_get_contents;
use function Safe\file_put_contents;
use function Safe\json_decode;
use function Safe\json_encode;
use function Safe\openssl_pkey_get_details;
use function Safe\openssl_pkey_new;
use function Safe\unlink;

final class GuardTest extends TestCase
{
    private const ISSUER = 'https://auth.example.test';
    private const RESOURCE = 'https://mcp.example.test/mcp';
    private const OWNER = 'owner@example.test';
    private const CLIENTS = ['claude', 'chatgpt'];

    private static OpenSSLAsymmetricKey $privateKey;
    /** @var array<string,mixed> */
    private static array $key;
    /** the key the issuer rotates in */
    private static OpenSSLAsymmetricKey $rotatedPrivateKey;
    /** @var array<string,mixed> */
    private static array $rotatedKey;

    private string $cache;

    public static function setUpBeforeClass(): void
    {
        [self::$privateKey, self::$key] = self::keyPair('test-key');
        [self::$rotatedPrivateKey, self::$rotatedKey] = self::keyPair('rotated-key');
    }

    /** @return array{OpenSSLAsymmetricKey, array<string,mixed>} */
    private static function keyPair(string $id): array
    {
        $pair = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $details = openssl_pkey_get_details($pair);
        self::assertIsArray($details['rsa']);
        self::assertIsString($details['rsa']['n']);
        self::assertIsString($details['rsa']['e']);
        return [$pair, [
            'kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => $id,
            'n' => self::b64($details['rsa']['n']), 'e' => self::b64($details['rsa']['e']),
        ]];
    }

    protected function setUp(): void
    {
        $this->cache = sys_get_temp_dir() . '/issuer-keys-' . bin2hex(random_bytes(6)) . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->cache)) {
            unlink($this->cache);
        }
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * @param array<string, mixed>|null $discovery
     * @param array<string, mixed>|null $jwks
     */
    private function http(
        ?array $discovery = null,
        ?array $jwks = null,
        int $discoveryStatus = 200,
        int $keyStatus = 200,
    ): MockHttpClient {
        $configuration = $discovery ?? ['issuer' => self::ISSUER, 'jwks_uri' => self::ISSUER . '/keys'];
        return new MockHttpClient([
            new MockResponse(
                json_encode($configuration, JSON_THROW_ON_ERROR),
                ['http_code' => $discoveryStatus],
            ),
            new MockResponse(
                json_encode($jwks ?? ['keys' => [self::$key]], JSON_THROW_ON_ERROR),
                ['http_code' => $keyStatus]
            ),
        ]);
    }

    private function guard(?MockHttpClient $http = null): Guard
    {
        return new Guard(
            self::ISSUER,
            self::RESOURCE,
            self::OWNER,
            $http ?? $this->http(),
            $this->cache,
            self::CLIENTS,
            ['https://client.example.test', ''],
        );
    }

    /** @param array<string,mixed> $overrides */
    private function token(array $overrides = [], bool $rotated = false): string
    {
        $claims = array_merge([
            'iss' => self::ISSUER, 'aud' => 'claude', 'sub' => 'agent-123',
            'email' => self::OWNER, 'email_verified' => true, 'iat' => time(), 'exp' => time() + 300,
        ], $overrides);
        return $rotated
            ? JWT::encode($claims, self::$rotatedPrivateKey, 'RS256', 'rotated-key')
            : JWT::encode($claims, self::$privateKey, 'RS256', 'test-key');
    }

    private function cachedGuard(MockHttpClient $http): Guard
    {
        return new Guard(self::ISSUER, self::RESOURCE, self::OWNER, $http, $this->cache, self::CLIENTS);
    }

    /** @param list<array<string,mixed>> $keys */
    private function keep(array $keys, int $age, string $issuer = self::ISSUER): void
    {
        $kept = ['issuer' => $issuer, 'fetched' => time() - $age, 'keys' => $keys];
        file_put_contents($this->cache, json_encode($kept));
    }

    public function testAcceptsBothAudienceRepresentationsAndReusesDiscoveredKeys(): void
    {
        $http = $this->http();
        $guard = $this->guard($http);
        $principal = $guard->authenticate('Bearer ' . $this->token(), 'https://client.example.test');
        self::assertSame('agent-123', $principal->subject);
        self::assertSame(self::OWNER, $principal->owner);
        self::assertSame(Agent::Claude, $principal->agent);
        $arrayAudience = '  bEaReR ' . $this->token(['aud' => ['claude']]) . ' ';
        self::assertEquals($principal, $guard->authenticate($arrayAudience));
        self::assertSame(2, $http->getRequestsCount());
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidClaims(): iterable
    {
        $owner = 'Wrong or unverified token owner.';
        $audience = 'Token issued to another client.';
        $lifetime = 'Token lifetime claims required.';
        yield 'wrong owner' => [['email' => 'other@example.test'], $owner];
        yield 'invalid owner type' => [['email' => 7], $owner];
        yield 'unverified owner' => [['email_verified' => false], $owner];
        yield 'missing verification' => [['email_verified' => null], $owner];
        yield 'non-boolean verification' => [['email_verified' => 'true'], $owner];
        yield 'wrong issuer' => [['iss' => 'https://other.example.test'], 'Wrong token issuer.'];
        yield 'browser audience' => [['aud' => 'admin'], $audience];
        yield 'public audience' => [['aud' => 'public-mcp'], $audience];
        yield 'resource as audience' => [['aud' => self::RESOURCE], $audience];
        yield 'additional audience' => [['aud' => ['claude', 'admin']], $audience];
        yield 'unrelated singleton audience' => [['aud' => ['admin']], $audience];
        yield 'non-list audience' => [['aud' => ['client' => 'claude']], $audience];
        yield 'client name in another case' => [['aud' => 'Claude'], $audience];
        yield 'missing audience' => [['aud' => null], $audience];
        yield 'missing issue time' => [['iat' => null], $lifetime];
        yield 'issue time is numeric string' => [['iat' => '100'], $lifetime];
        yield 'missing expiry' => [['exp' => null], $lifetime];
        yield 'expiry is numeric string' => [['exp' => '4000000000'], $lifetime];
        yield 'expired' => [['exp' => 1], 'Invalid access token.'];
        yield 'future issue time despite valid not-before' => [['iat' => 4000000000, 'nbf' => 1], $lifetime];
        yield 'empty subject' => [['sub' => ''], 'Missing token subject.'];
        yield 'wrong subject type' => [['sub' => 1], 'Missing token subject.'];
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('invalidClaims')]
    public function testRejectsInvalidClaims(array $claims, string $reason): void
    {
        try {
            $this->guard()->authenticate('Bearer ' . $this->token($claims));
            self::fail('An invalid claim was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame($reason, $failure->getMessage());
            self::assertSame(0, $failure->getCode());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAuthorization(): iterable
    {
        yield 'empty' => [''];
        yield 'prefix' => ['extra Bearer valid'];
        yield 'suffix' => ['Bearer valid extra'];
        yield 'syntax' => ['Basic valid'];
    }

    #[DataProvider('invalidAuthorization')]
    public function testInvalidAuthorizationStopsBeforeDiscovery(string $authorization): void
    {
        $http = new MockHttpClient();
        try {
            $this->guard($http)->authenticate($authorization);
            self::fail('An invalid authorization header was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame('Bearer token required.', $failure->getMessage());
            self::assertSame(0, $http->getRequestsCount());
        }
    }

    public function testUntrustedOriginStopsBeforeDiscovery(): void
    {
        $http = new MockHttpClient();
        foreach (['https://evil.example.test', ''] as $origin) {
            try {
                $this->guard($http)->authenticate('Bearer ' . $this->token(), $origin);
                self::fail('An invalid origin was accepted.');
            } catch (AuthenticationFailed $failure) {
                self::assertSame('Untrusted origin.', $failure->getMessage());
                self::assertSame(0, $http->getRequestsCount());
            }
        }
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function invalidSettings(): iterable
    {
        $url = 'Issuer and resource must use HTTPS, except on loopback.';
        yield 'insecure issuer' => ['http://auth.example.test', self::RESOURCE, self::OWNER, $url];
        yield 'insecure resource' => [self::ISSUER, 'http://mcp.example.test/mcp', self::OWNER, $url];
        yield 'wrong loopback scheme' => ['ftp://localhost', self::RESOURCE, self::OWNER, $url];
        yield 'invalid HTTPS URL' => ['https://invalid host.test', self::RESOURCE, self::OWNER, $url];
        yield 'wrong resource path' => [
            self::ISSUER, 'https://mcp.example.test/', self::OWNER, 'Resource must identify /mcp.',
        ];
        yield 'empty owner' => [self::ISSUER, self::RESOURCE, '', 'Owner must not be empty.'];
    }

    #[DataProvider('invalidSettings')]
    public function testRejectsInvalidSettings(string $issuer, string $resource, string $owner, string $reason): void
    {
        try {
            new Guard($issuer, $resource, $owner, new MockHttpClient(), $this->cache, self::CLIENTS);
            self::fail('An invalid setting was accepted.');
        } catch (InvalidArgumentException $failure) {
            self::assertSame($reason, $failure->getMessage());
        }
    }

    public function testReportsTheResourceHostAndTheTrustedOrigins(): void
    {
        $guard = new Guard(
            self::ISSUER,
            'https://MCP.example.test:8443/mcp',
            self::OWNER,
            new MockHttpClient(),
            $this->cache,
            self::CLIENTS,
            ['https://client.example.test'],
        );
        self::assertSame('mcp.example.test', $guard->resourceHost());
        self::assertSame(['https://client.example.test'], $guard->trustedOrigins());
    }

    public function testLoopbackOriginIsAcceptedWithAPort(): void
    {
        $guard = new Guard(
            'http://127.0.0.1:8080',
            'http://localhost:9000/mcp',
            self::OWNER,
            new MockHttpClient(),
            $this->cache,
            self::CLIENTS,
        );
        self::assertSame(
            'Bearer resource_metadata="http://localhost:9000/.well-known/oauth-protected-resource/mcp"'
            . ', scope="openid email profile offline_access"',
            $guard->challenge()
        );
    }

    /** @return iterable<string, array{array<string, mixed>, int, array<string, mixed>, int, string}> */
    public static function failedDiscovery(): iterable
    {
        $valid = ['issuer' => self::ISSUER, 'jwks_uri' => self::ISSUER . '/keys'];
        yield 'discovery HTTP error' => [$valid, 503, [], 200, 'Issuer discovery unavailable.'];
        yield 'mismatched issuer' => [
            array_replace($valid, ['issuer' => 'https://other.test']), 200, [], 200, 'Invalid issuer discovery.',
        ];
        yield 'missing URI' => [['issuer' => self::ISSUER], 200, [], 200, 'Invalid issuer discovery.'];
        $outsideOrigins = [
            'https://attacker.example.test/keys',
            'https://auth.example.test:8443/keys',
            'http://auth.example.test/keys',
        ];
        foreach ($outsideOrigins as $uri) {
            yield $uri => [
                array_replace($valid, ['jwks_uri' => $uri]), 200, [], 200, 'JWKS URI is outside issuer origin.',
            ];
        }
        yield 'relative URI' => [
            array_replace($valid, ['jwks_uri' => '/keys']), 200, [], 200, 'Invalid URL.',
        ];
        yield 'JWKS HTTP error' => [$valid, 200, [], 503, 'JWKS unavailable.'];
        yield 'missing keys' => [$valid, 200, [], 200, 'Invalid JWKS.'];
        yield 'wrong keys type' => [$valid, 200, ['keys' => 'wrong type'], 200, 'Invalid JWKS.'];
    }

    /**
     * @param array<string, mixed> $discovery
     * @param array<string, mixed> $jwks
     */
    #[DataProvider('failedDiscovery')]
    public function testRejectsFailedDiscovery(
        array $discovery,
        int $discoveryStatus,
        array $jwks,
        int $keyStatus,
        string $reason,
    ): void {
        try {
            $this->guard($this->http($discovery, $jwks, $discoveryStatus, $keyStatus))
                ->authenticate('Bearer ' . $this->token());
            self::fail('Invalid discovery was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame('Invalid access token.', $failure->getMessage());
            self::assertSame(0, $failure->getCode());
            $discoveryFailure = $failure->getPrevious();
            self::assertInstanceOf(AuthenticationFailed::class, $discoveryFailure);
            self::assertSame('Issuer key discovery failed.', $discoveryFailure->getMessage());
            self::assertSame(0, $discoveryFailure->getCode());
            self::assertSame($reason, $discoveryFailure->getPrevious()?->getMessage());
        }
    }

    public function testDiscoversKeysAtTheConfiguredPathAndIgnoresUnusableEntries(): void
    {
        $issuer = 'https://Auth.example.test:8443/dex/';
        $keyUri = 'https://auth.example.test:8443/dex/keys';
        $key = self::$key;
        unset($key['use']);
        $discovery = new MockResponse(json_encode(['issuer' => $issuer, 'jwks_uri' => $keyUri], JSON_THROW_ON_ERROR));
        $keys = new MockResponse(json_encode(['keys' => [
            'malformed',
            ['kty' => 'EC', 'alg' => 'RS256'],
            ['kty' => 'RSA', 'alg' => 'RS512'],
            ['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'enc'],
            $key,
        ]], JSON_THROW_ON_ERROR));
        $http = new MockHttpClient([$discovery, $keys]);
        $guard = new Guard($issuer, self::RESOURCE, self::OWNER, $http, $this->cache, self::CLIENTS);

        self::assertSame(self::OWNER, $guard->authenticate('Bearer ' . $this->token(['iss' => $issuer]))->owner);
        self::assertSame('GET', $discovery->getRequestMethod());
        self::assertSame(
            'https://auth.example.test:8443/dex/.well-known/openid-configuration',
            $discovery->getRequestUrl(),
        );
        self::assertSame('GET', $keys->getRequestMethod());
        self::assertSame($keyUri, $keys->getRequestUrl());
    }

    public function testAdvertisesScopesAndMetadataChallenge(): void
    {
        $guard = $this->guard();
        self::assertSame([
            'resource' => self::RESOURCE,
            'authorization_servers' => [self::ISSUER],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => ['openid', 'email', 'profile', 'offline_access'],
        ], $guard->protectedResourceMetadata());
        self::assertSame(
            'Bearer resource_metadata="https://mcp.example.test/.well-known/oauth-protected-resource/mcp"'
            . ', scope="openid email profile offline_access"',
            $guard->challenge()
        );
    }

    public function testFetchedKeysAreKeptForTheNextRequests(): void
    {
        $first = $this->cachedGuard($this->http())->authenticate('Bearer ' . $this->token());
        self::assertSame(self::OWNER, $first->owner);
        $kept = json_decode(file_get_contents($this->cache), true);
        self::assertIsArray($kept);
        self::assertSame(self::ISSUER, $kept['issuer']);
        self::assertSame([self::$key], $kept['keys']);
        self::assertIsInt($kept['fetched']);
        self::assertEqualsWithDelta(time(), $kept['fetched'], 2);

        $next = new MockHttpClient();
        self::assertSame(self::OWNER, $this->cachedGuard($next)->authenticate('Bearer ' . $this->token())->owner);
        self::assertSame(0, $next->getRequestsCount());
    }

    public function testKeptKeysAreUsedForFifteenMinutes(): void
    {
        $this->keep([self::$key], 890);
        $http = new MockHttpClient();
        $this->cachedGuard($http)->authenticate('Bearer ' . $this->token());
        self::assertSame(0, $http->getRequestsCount());

        $this->keep([self::$key], 900);
        $http = $this->http();
        $this->cachedGuard($http)->authenticate('Bearer ' . $this->token());
        self::assertSame(2, $http->getRequestsCount());
    }

    /** @return iterable<string, array{string}> */
    public static function unusableCaches(): iterable
    {
        // the test's signing key replaces the placeholder: the provider runs before the key is made
        $valid = ['issuer' => self::ISSUER, 'fetched' => time(), 'keys' => ['signing key']];
        yield 'not JSON' => ['{'];
        yield 'not an object' => ['5'];
        yield 'another issuer' => [json_encode(['issuer' => 'https://other.test'] + $valid)];
        yield 'no fetch time' => [json_encode(['fetched' => '1'] + $valid)];
        yield 'keys not an array' => [json_encode(['keys' => 'none'] + $valid)];
        yield 'keys not a list' => [json_encode(['keys' => ['a' => 'signing key']] + $valid)];
        yield 'no usable key' => [json_encode(['keys' => []] + $valid)];
    }

    #[DataProvider('unusableCaches')]
    public function testAnUnusableCacheIsFetchedAgain(string $cache): void
    {
        file_put_contents($this->cache, str_replace('"signing key"', json_encode(self::$key), $cache));
        $http = $this->http();
        self::assertSame(self::OWNER, $this->cachedGuard($http)->authenticate('Bearer ' . $this->token())->owner);
        self::assertSame(2, $http->getRequestsCount());
    }

    public function testARotatedKeyIsFetchedWhenTheKeptKeysAreAMinuteOld(): void
    {
        $this->keep([self::$key], 60);
        $http = $this->http(jwks: ['keys' => [self::$key, self::$rotatedKey]]);
        $principal = $this->cachedGuard($http)->authenticate('Bearer ' . $this->token(rotated: true));
        self::assertSame(self::OWNER, $principal->owner);
        self::assertSame(2, $http->getRequestsCount());
    }

    public function testKeysAreNotFetchedAgainWithinAMinute(): void
    {
        $this->keep([self::$key], 50);
        $http = new MockHttpClient();
        try {
            $this->cachedGuard($http)->authenticate('Bearer ' . $this->token(rotated: true));
            self::fail('A token signed with an unknown key was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame('Invalid access token.', $failure->getMessage());
            self::assertSame(0, $http->getRequestsCount());
        }
    }

    public function testAnUnknownKeyStaysRefusedAfterFetchingAgain(): void
    {
        $this->keep([self::$key], 120);
        $http = $this->http();
        try {
            $this->cachedGuard($http)->authenticate('Bearer ' . $this->token(rotated: true));
            self::fail('A token signed with an unknown key was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame('Invalid access token.', $failure->getMessage());
            self::assertSame(0, $failure->getCode());
            self::assertSame(2, $http->getRequestsCount());
        }
    }

    public function testAFailedFetchAgainKeepsTheRefusal(): void
    {
        $this->keep([self::$key], 120);
        $http = $this->http(discoveryStatus: 503);
        try {
            $this->cachedGuard($http)->authenticate('Bearer ' . $this->token(rotated: true));
            self::fail('A token signed with an unknown key was accepted.');
        } catch (AuthenticationFailed $failure) {
            self::assertSame('Invalid access token.', $failure->getMessage());
            self::assertSame(1, $http->getRequestsCount());
        }
    }

    public function testKeysAnotherRequestFetchedMeanwhileAreUsed(): void
    {
        $this->keep([self::$key], 30);
        $http = new MockHttpClient();
        $guard = $this->cachedGuard($http);
        $guard->authenticate('Bearer ' . $this->token());
        $this->keep([self::$key, self::$rotatedKey], 5);

        self::assertSame(self::OWNER, $guard->authenticate('Bearer ' . $this->token(rotated: true))->owner);
        self::assertSame(0, $http->getRequestsCount());
    }

    public function testAFailedFirstFetchIsNotRepeated(): void
    {
        $http = $this->http(discoveryStatus: 503);
        try {
            $this->cachedGuard($http)->authenticate('Bearer ' . $this->token());
            self::fail('A token was accepted without keys.');
        } catch (AuthenticationFailed) {
            self::assertSame(1, $http->getRequestsCount());
        }
    }

    public function testKeysLeftAfterUnusableEntriesAreKeptAsAList(): void
    {
        $this->cachedGuard($this->http(jwks: ['keys' => [['kty' => 'EC'], self::$key]]))
            ->authenticate('Bearer ' . $this->token());
        $next = new MockHttpClient();
        $this->cachedGuard($next)->authenticate('Bearer ' . $this->token());
        self::assertSame(0, $next->getRequestsCount());
    }

    public function testTheOwnerEmailIsComparedIgnoringCase(): void
    {
        $principal = $this->guard()->authenticate('Bearer ' . $this->token(['email' => 'Owner@Example.TEST']));
        self::assertSame('Owner@Example.TEST', $principal->owner);

        $owner = 'Owner@Example.TEST';
        $configured = new Guard(self::ISSUER, self::RESOURCE, $owner, $this->http(), $this->cache, self::CLIENTS);
        self::assertSame(self::OWNER, $configured->authenticate('Bearer ' . $this->token())->owner);
    }

    public function testATokenOfAnotherAcceptedClientIsAccepted(): void
    {
        $principal = $this->guard()->authenticate('Bearer ' . $this->token(['aud' => 'chatgpt']));
        self::assertSame('agent-123', $principal->subject);
        self::assertSame(Agent::ChatGpt, $principal->agent);
    }

    public function testATokenOfAnAgentWhoseClientIsNotAcceptedIsRefused(): void
    {
        $this->expectExceptionObject(new AuthenticationFailed('Token issued to another client.'));
        $this->guard()->authenticate('Bearer ' . $this->token(['aud' => 'gemini']));
    }

    public function testAnAcceptedClientMustBeAnAgents(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('No agent has the client admin.'));
        new Guard(self::ISSUER, self::RESOURCE, self::OWNER, new MockHttpClient(), $this->cache, ['claude', 'admin']);
    }

    /** @return iterable<string, array{list<string>}> */
    public static function noClients(): iterable
    {
        yield 'none' => [[]];
        yield 'an empty name' => [['claude', '']];
    }

    /** @param list<string> $clients */
    #[DataProvider('noClients')]
    public function testTheAcceptedClientsMustBeNamed(array $clients): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Name the clients whose tokens are accepted.'));
        new Guard(self::ISSUER, self::RESOURCE, self::OWNER, new MockHttpClient(), $this->cache, $clients);
    }

    public function testKeysComeFromTheConfiguredAddressWithoutDiscovery(): void
    {
        $keys = new MockResponse(json_encode(['keys' => [self::$key]]));
        $guard = new Guard(
            self::ISSUER,
            self::RESOURCE,
            self::OWNER,
            new MockHttpClient([$keys]),
            $this->cache,
            self::CLIENTS,
            [],
            'http://identity:5556/dex/keys',
        );
        self::assertSame(self::OWNER, $guard->authenticate('Bearer ' . $this->token())->owner);
        self::assertSame('GET', $keys->getRequestMethod());
        self::assertSame('http://identity:5556/dex/keys', $keys->getRequestUrl());
    }
}
