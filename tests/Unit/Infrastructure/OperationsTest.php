<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Infrastructure\Operations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function Safe\file_put_contents;
use function Safe\json_encode;
use function Safe\tempnam;
use function Safe\unlink;

final class OperationsTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function invalidManifests(): iterable
    {
        $text = 'query A { a }';
        $id = 'sha256:' . hash('sha256', $text);
        yield 'not an object' => ['"manifest"'];
        yield 'another version' => [json_encode(['version' => 2, 'operations' => [$id => $text]])];
        yield 'no operations' => ['{"version":1,"operations":"none"}'];
        yield 'document not text' => [json_encode(['version' => 1, 'operations' => [$id => 5]])];
        yield 'id of another document' => [json_encode(['version' => 1, 'operations' => [$id => 'query B { b }']])];
    }

    #[DataProvider('invalidManifests')]
    public function testAnInvalidManifestIsRefused(string $manifest): void
    {
        $file = tempnam(sys_get_temp_dir(), 'manifest');
        file_put_contents($file, $manifest);
        try {
            $this->expectException(RuntimeException::class);
            new Operations($file)->documents();
        } finally {
            unlink($file);
        }
    }

    public function testOnlyAPlainOperationNameIsRead(): void
    {
        $this->expectException(RuntimeException::class);
        Operations::document('../Search');
    }
}
