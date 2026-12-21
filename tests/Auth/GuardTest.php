<?php
declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\AuthenticationFailed;
use App\Auth\Guard;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

final class GuardTest extends TestCase
{
    private function guard(): Guard
    {
        return new Guard('https://auth.example.test', 'https://mcp.example.test/mcp', 'owner@example.test', new MockHttpClient(), ['https://client.example.test']);
    }

    public function testAdvertisesProtectedResourceAndChallenge(): void
    {
        $guard = $this->guard();
        self::assertSame([
            'resource' => 'https://mcp.example.test/mcp',
            'authorization_servers' => ['https://auth.example.test'],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => ['openid', 'email'],
        ], $guard->protectedResourceMetadata());
        self::assertSame('Bearer resource_metadata="https://mcp.example.test/.well-known/oauth-protected-resource/mcp", scope="openid email"', $guard->challenge());
    }

    public function testRejectsUntrustedOriginBeforeTokenDiscovery(): void
    {
        try {
            $this->guard()->authenticate('Bearer invalid', 'https://evil.example.test');
            self::fail('Expected untrusted origin to fail.');
        } catch (AuthenticationFailed $e) {
            self::assertSame('Untrusted origin.', $e->getMessage());
        }
    }

    public function testRejectsMissingBearerToken(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->guard()->authenticate('Basic abc');
    }
}
