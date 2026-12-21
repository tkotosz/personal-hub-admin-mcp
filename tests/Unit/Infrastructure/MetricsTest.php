<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Infrastructure\Metrics;
use PHPUnit\Framework\TestCase;

use function Safe\file_put_contents;
use function Safe\json_encode;
use function Safe\tempnam;
use function Safe\unlink;

final class MetricsTest extends TestCase
{
    private const string HEADER = "# TYPE admin_mcp_calls_total counter\n"
        . "# TYPE admin_mcp_duration_seconds_total counter\n";

    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'metrics');
        unlink($this->file);
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testCountsCallsAndAddsUpSecondsPerToolAndOutcome(): void
    {
        $metrics = new Metrics($this->file);
        $metrics->observe('search', 'ok', 1500);
        $metrics->observe('search', 'ok', 500);
        $metrics->observe('set_reminder', 'uncertain', 250);

        self::assertSame(
            self::HEADER
            . "admin_mcp_calls_total{tool=\"search\",outcome=\"ok\"} 2\n"
            . "admin_mcp_duration_seconds_total{tool=\"search\",outcome=\"ok\"} 2\n"
            . "admin_mcp_calls_total{tool=\"set_reminder\",outcome=\"uncertain\"} 1\n"
            . "admin_mcp_duration_seconds_total{tool=\"set_reminder\",outcome=\"uncertain\"} 0.25\n",
            $metrics->render(),
        );
    }

    public function testNothingObservedYetGivesTheHeaderOnly(): void
    {
        self::assertSame(self::HEADER, new Metrics($this->file)->render());
        file_put_contents($this->file, '');
        self::assertSame(self::HEADER, new Metrics($this->file)->render());
        file_put_contents($this->file, '5');
        self::assertSame(self::HEADER, new Metrics($this->file)->render());
    }

    public function testDamagedEntriesAreLeftOut(): void
    {
        file_put_contents($this->file, json_encode([
            '0' => [1, 1],
            'text' => 'x',
            'float count' => [1.5, 1],
            'text seconds' => [1, 'x'],
            'missing seconds' => [1],
            'fractional' => [2, 1.5],
            'whole' => [3, 4],
        ]));

        self::assertSame(
            self::HEADER
            . "admin_mcp_calls_totalfractional 2\nadmin_mcp_duration_seconds_totalfractional 1.5\n"
            . "admin_mcp_calls_totalwhole 3\nadmin_mcp_duration_seconds_totalwhole 4\n",
            new Metrics($this->file)->render(),
        );
    }
}
