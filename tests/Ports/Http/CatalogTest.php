<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\AsksEveryTime;
use App\Presentation\Http\Mcp\Catalog;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;
use PHPUnit\Framework\TestCase;

use function Safe\file_get_contents;
use function Safe\json_decode;

final class CatalogTest extends TestCase
{
    /** A client can cache a tool definition. Make interface changes explicit in review. */
    public function testPublishedToolContracts(): void
    {
        $expected = json_decode(file_get_contents(__DIR__ . '/../../fixtures/tools.json'), true);
        $contracts = [];
        foreach (Catalog::tools() as $name => $tool) {
            // a tool that calls other operations lists them as well
            $contracts[$name] = [
                $tool->description(),
                $tool->inputSchema(),
                $tool->outputSchema(),
                $tool->operation(),
                $tool->readOnly(),
                $tool->destructive(),
                $tool->idempotent(),
                ...($tool instanceof MoreOperations ? [$tool->moreOperations()] : []),
                ...($tool instanceof AsksEveryTime ? [AsksEveryTime::META] : []),
            ];
        }
        self::assertSame($expected, $contracts);
    }

    /** What publishes, or ends a public link, is asked about on every call. */
    public function testEveryToolForPublicLinksAsksEveryTime(): void
    {
        $asking = array_filter(Catalog::tools(), static fn(Tool $tool): bool => $tool instanceof AsksEveryTime);
        self::assertSame(['share_statement', 'share_page', 'end_share'], array_keys($asking));
        foreach ($asking as $tool) {
            self::assertTrue($tool->destructive(), $tool->name());
            self::assertFalse($tool->readOnly(), $tool->name());
        }
    }
}
