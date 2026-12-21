<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use App\Infrastructure\Operations;
use App\Presentation\Http\Mcp\Catalog;
use App\Presentation\Http\Mcp\Tools;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function Safe\file_put_contents;
use function Safe\json_encode;
use function Safe\tempnam;
use function Safe\unlink;

final class CatalogTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);
    }

    /** @param array<string, string> $operations */
    private function catalog(array $operations): Catalog
    {
        $file = tempnam(sys_get_temp_dir(), 'manifest');
        file_put_contents($file, json_encode(['version' => 1, 'operations' => $operations]));
        $this->files[] = $file;
        return new Catalog(new Operations($file));
    }

    public function testAToolIsIdentifiedByTheHashOfItsDocument(): void
    {
        $tool = new Tools\Search();
        self::assertSame(Operations::document('Search'), Catalog::document($tool));
        self::assertSame('sha256:' . hash('sha256', Operations::document('Search')), Catalog::id($tool));
    }

    public function testOnlyTheToolsInTheManifestAreEnabled(): void
    {
        $search = new Tools\Search();
        $reminder = new Tools\SetReminder();
        $catalog = $this->catalog([
            Catalog::id($search) => Catalog::document($search),
            Catalog::id($reminder) => Catalog::document($reminder),
        ]);
        self::assertSame(['search', 'set_reminder'], array_keys($catalog->enabled()));
    }

    public function testAnEmptyManifestIsAMismatch(): void
    {
        $this->expectExceptionObject(new RuntimeException('Manifest mismatch'));
        $this->catalog([])->enabled();
    }

    public function testAnOperationNoToolKnowsIsAMismatch(): void
    {
        $search = new Tools\Search();
        $unknown = 'query Unknown { unknown }';
        $this->expectExceptionObject(new RuntimeException('Manifest mismatch'));
        $this->catalog([
            Catalog::id($search) => Catalog::document($search),
            'sha256:' . hash('sha256', $unknown) => $unknown,
        ])->enabled();
    }
}
