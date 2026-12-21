<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Auth\AuthenticationFailed;
use App\Infrastructure\Auth\Guard;
use Firebase\JWT\JWT;
use InvalidArgumentException;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\openssl_pkey_get_details;
use function Safe\openssl_pkey_new;

final class GuardTest extends TestCase
{
    private const ISSUER = 'https://auth.example.test';
    private const RESOURCE = 'https://mcp.example.test/mcp';
    private const OWNER = 'owner@example.test';

    private static OpenSSLAsymmetricKey $privateKey;
    /** @var array<string,mixed> */
    private static array $key;

    public static function setUpBeforeClass(): void
    {
        $pair = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        self::$privateKey = $pair;
        $details = openssl_pkey_get_details($pair);
        self::assertIsArray($details['rsa']);
        self::assertIsString($details['rsa']['n']);
        self::assertIsString($details['rsa']['e']);
        self::$key = [
            'kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'test-key',
            'n' => self::b64($details['rsa']['n']), 'e' => self::b64($details['rsa']['e']),
        ];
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
            ['https://client.example.test', ''],
        );
    }

    /** @param array<string,mixed> $overrides */
    private function token(array $overrides = []): string
    {
        return JWT::encode(array_merge([
            'iss' => self::ISSUER, 'aud' => self::RESOURCE, 'sub' => 'agent-123',
            'email' => self::OWNER, 'email_verified' => true, 'iat' => time(), 'exp' => time() + 300,
        ], $overrides), self::$privateKey, 'RS256', 'test-key');
    }

    public function testAcceptsBothAudienceRepresentationsAndReusesDiscoveredKeys(): void
    {
        $http = $this->http();
        $guard = $this->guard($http);
        $principal = $guard->authenticate('Bearer ' . $this->token(), 'https://client.example.test');
        self::assertSame('agent-123', $principal->subject);
        self::assertSame(self::OWNER, $principal->owner);
        $arrayAudience = '  bEaReR ' . $this->token(['aud' => [self::RESOURCE]]) . ' ';
        self::assertEquals($principal, $guard->authenticate($arrayAudience));
        self::assertSame(2, $http->getRequestsCount());
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidClaims(): iterable
    {
        $owner = 'Wrong or unverified token owner.';
        $audience = 'Wrong token resource.';
        $lifetime = 'Token lifetime claims required.';
        yield 'wrong owner' => [['email' => 'other@example.test'], $owner];
        yield 'invalid owner type' => [['email' => 7], $owner];
        yield 'unverified owner' => [['email_verified' => false], $owner];
        yield 'missing verification' => [['email_verified' => null], $owner];
        yield 'non-boolean verification' => [['email_verified' => 'true'], $owner];
        yield 'wrong issuer' => [['iss' => 'https://other.example.test'], 'Wrong token issuer.'];
        yield 'browser audience' => [['aud' => 'browser-client'], $audience];
        yield 'public audience' => [['aud' => 'public-mcp'], $audience];
        yield 'additional audience' => [['aud' => [self::RESOURCE, 'unrelated-client']], $audience];
        yield 'unrelated singleton audience' => [['aud' => ['browser-client']], $audience];
        yield 'non-list audience' => [['aud' => ['resource' => self::RESOURCE]], $audience];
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
            new Guard($issuer, $resource, $owner, new MockHttpClient());
            self::fail('An invalid setting was accepted.');
        } catch (InvalidArgumentException $failure) {
            self::assertSame($reason, $failure->getMessage());
        }
    }

    public function testLoopbackOriginIsAcceptedWithAPort(): void
    {
        $guard = new Guard('http://127.0.0.1:8080', 'http://localhost:9000/mcp', self::OWNER, new MockHttpClient());
        self::assertSame(
            'Bearer resource_metadata="http://localhost:9000/.well-known/oauth-protected-resource/mcp"'
            . ', scope="openid email offline_access"',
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
        $guard = new Guard($issuer, self::RESOURCE, self::OWNER, new MockHttpClient([$discovery, $keys]));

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
            'scopes_supported' => ['openid', 'email', 'offline_access'],
        ], $guard->protectedResourceMetadata());
        self::assertSame(
            'Bearer resource_metadata="https://mcp.example.test/.well-known/oauth-protected-resource/mcp"'
            . ', scope="openid email offline_access"',
            $guard->challenge()
        );
    }
}
