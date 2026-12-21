<?php
declare(strict_types=1);

namespace App\Tests;

use App\{Catalog, RegisteredGateway, ToolError};
use App\Tools\{Search, SetReminder};
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RegisteredGatewayTest extends TestCase
{
    private const URL = 'http://gateway-admin/internal/admin-mcp/graphql';

    public function testRetryOnlyOnTransientReadFailure(): void
    {
        $first = new MockResponse('', ['http_code'=>503]);
        $second = new MockResponse('{"data":{"search":{}}}');
        $http = new MockHttpClient([$first,$second]);
        $tool = new Search();
        $gateway = new RegisteredGateway($http, self::URL, str_repeat('a',64), 'trace', $tool);
        $args = ['query'=>'bike'];
        self::assertSame(['search'=>[]], $gateway->execute('Search', $args));
        self::assertSame(2,$http->getRequestsCount());
        self::assertSame(['id'=>Catalog::id($tool),'variables'=>$args],
            json_decode($second->getRequestOptions()['body'],true));
    }

    public function testTimeoutNeverReplaysMutation(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['error'=>'private debug detail']));
        $gateway = new RegisteredGateway($http,self::URL,str_repeat('a',64),'trace',new SetReminder('UTC'));
        try {
            $gateway->execute('SetReminder', []);
            self::fail('Expected uncertain result');
        } catch (ToolError $e) {
            self::assertSame('uncertain',$e->kind);
            self::assertStringNotContainsString('private debug detail',$e->getMessage());
        }
        self::assertSame(1,$http->getRequestsCount());
    }

    public function testGatewayAuthFailureStopsImmediately(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code'=>401]));
        $gateway = new RegisteredGateway($http,self::URL,str_repeat('a',64),'trace',new Search());
        try {
            $gateway->execute('Search', []);
            self::fail('Expected failure');
        } catch (ToolError $e) {
            self::assertSame('unavailable',$e->kind);
        }
        self::assertSame(1,$http->getRequestsCount());
    }

    public function testCatalogDependsOnlyOnManifest(): void
    {
        $path = tempnam(sys_get_temp_dir(),'manifest');
        try {
            $tool = new Search();
            file_put_contents($path,json_encode(['version'=>1,'operations'=>[Catalog::id($tool)=>Catalog::document($tool)]]));
            self::assertSame(['search'],array_keys(Catalog::enabled('UTC',$path)));
            file_put_contents($path,json_encode(['version'=>1,'operations'=>[Catalog::id($tool)=>'{ other }']]));
            $this->expectException(\RuntimeException::class);
            Catalog::enabled('UTC',$path);
        } finally {
            unlink($path);
        }
    }
}
