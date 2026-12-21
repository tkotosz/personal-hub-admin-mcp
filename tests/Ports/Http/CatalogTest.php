<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\Catalog;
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
            $contracts[$name] = [
                $tool->description(),
                $tool->inputSchema(),
                $tool->outputSchema(),
                $tool->operation(),
                $tool->readOnly(),
                $tool->destructive(),
                $tool->idempotent(),
            ];
        }
        self::assertSame($expected, $contracts);
    }
}
