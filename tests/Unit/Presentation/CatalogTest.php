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

    public function testAToolWithMoreOperationsIsIdentifiedByAllOfThem(): void
    {
        $tool = new Tools\CreateMemory();
        $expected = [];
        $operations = [
            'CreateMemory', 'FindByAddress', 'AddMemoryNote', 'AddMemoryAlias', 'LinkMemories', 'AddMemoryReference',
        ];
        foreach ($operations as $operation) {
            $document = Operations::document($operation);
            $expected['sha256:' . hash('sha256', $document)] = $document;
        }
        self::assertSame(Catalog::id($tool), array_key_first($expected));
        self::assertSame(
            $expected,
            Catalog::documents($tool),
        );
        $search = new Tools\Search();
        self::assertSame([Catalog::id($search) => Operations::document('Search')], Catalog::documents($search));
    }

    public function testAToolIsEnabledWithAllItsOperationsOnly(): void
    {
        $tool = new Tools\CreateMemory();
        self::assertSame(['create_memory'], array_keys($this->catalog(Catalog::documents($tool))->enabled()));

        $own = [Catalog::id($tool) => Catalog::document($tool)];
        $this->expectExceptionObject(new RuntimeException('Manifest mismatch'));
        $this->catalog($own)->enabled();
    }

    public function testAnOperationOfNoEnabledToolIsAMismatch(): void
    {
        $search = new Tools\Search();
        $alias = Operations::document('AddMemoryAlias');
        $this->expectExceptionObject(new RuntimeException('Manifest mismatch'));
        // the alias operation belongs to create_memory and change_memory, neither enabled
        $this->catalog([
            Catalog::id($search) => Catalog::document($search),
            'sha256:' . hash('sha256', $alias) => $alias,
        ])->enabled();
    }
}
