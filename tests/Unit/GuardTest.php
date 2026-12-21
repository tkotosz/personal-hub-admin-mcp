<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Auth\AuthenticationFailed;
use App\Infrastructure\Auth\Guard;
use Firebase\JWT\JWT;
use OpenSSLAsymmetricKey;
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
    private static array $jwks;

    public static function setUpBeforeClass(): void
    {
        $pair = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        self::$privateKey = $pair;
        $details = openssl_pkey_get_details($pair);
        self::assertIsArray($details['rsa']);
        self::assertIsString($details['rsa']['n']);
        self::assertIsString($details['rsa']['e']);
        self::$jwks = ['keys' => [[
            'kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'test-key',
            'n' => self::b64($details['rsa']['n']), 'e' => self::b64($details['rsa']['e']),
        ]]];
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function guard(?string $jwksUri = null, ?int $discoveryStatus = 200): Guard
    {
        $discovery = json_encode(
            ['issuer' => self::ISSUER, 'jwks_uri' => $jwksUri ?? self::ISSUER . '/keys'],
            JSON_THROW_ON_ERROR
        );
        $responses = [new MockResponse($discovery, ['http_code' => $discoveryStatus])];
        if ($discoveryStatus === 200) {
            $responses[] = new MockResponse(json_encode(self::$jwks, JSON_THROW_ON_ERROR));
        }
        return new Guard(
            self::ISSUER,
            self::RESOURCE,
            self::OWNER,
            new MockHttpClient($responses),
            ['https://client.example.test']
        );
    }

    /** @param array<string,mixed> $overrides */
    private function token(array $overrides = [], string $algorithm = 'RS256'): string
    {
        return JWT::encode(array_merge([
            'iss' => self::ISSUER, 'aud' => self::RESOURCE, 'sub' => 'agent-123',
            'email' => self::OWNER, 'email_verified' => true, 'iat' => time(), 'exp' => time() + 300,
        ], $overrides), self::$privateKey, $algorithm, 'test-key');
    }

    public function testAcceptsSignedTokenForVerifiedOwnerAndExactResource(): void
    {
        $principal = $this->guard()->authenticate('Bearer ' . $this->token(), 'https://client.example.test');
        self::assertSame('agent-123', $principal->subject);
        self::assertSame(self::OWNER, $principal->owner);
    }

    public function testRejectsWrongOwner(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['email' => 'other@example.test']));
    }

    public function testRejectsUnverifiedOwner(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['email_verified' => false]));
    }

    public function testRejectsExpiredToken(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['exp' => time() - 10]));
    }

    public function testRejectsWrongIssuer(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['iss' => 'https://other.example.test']));
    }

    public function testRejectsBrowserAudience(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['aud' => 'browser-client']));
    }

    public function testRejectsPublicAudience(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['aud' => 'public-mcp']));
    }

    public function testRejectsUnrelatedAudienceEvenWhenResourceIsAlsoPresent(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer ' . $this->token(['aud' => [self::RESOURCE, 'unrelated-client']]));
    }

    public function testRejectsFailedDiscovery(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard(discoveryStatus: 503)->authenticate('Bearer ' . $this->token());
    }

    public function testRejectsJwksUriAtAnotherOrigin(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard('https://attacker.example.test/keys')->authenticate('Bearer ' . $this->token());
    }

    public function testRejectsUntrustedOriginBeforeTokenDiscovery(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Bearer invalid', 'https://evil.example.test');
    }

    public function testAdvertisesScopesAndMetadataChallenge(): void
    {
        $guard = $this->guard();
        self::assertSame(
            ['openid', 'email', 'offline_access'],
            $guard->protectedResourceMetadata()['scopes_supported']
        );
        self::assertSame(
            'Bearer resource_metadata="https://mcp.example.test/.well-known/oauth-protected-resource/mcp"'
            . ', scope="openid email offline_access"',
            $guard->challenge()
        );
    }
}
