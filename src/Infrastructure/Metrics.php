<?php

declare(strict_types=1);

namespace App\Infrastructure;

use Throwable;

use function Safe\fclose;
use function Safe\flock;
use function Safe\fopen;
use function Safe\ftruncate;
use function Safe\fwrite;
use function Safe\json_decode;
use function Safe\json_encode;
use function Safe\rewind;
use function Safe\stream_get_contents;

/**
 * Per-container counters by tool and outcome, kept in one file shared by the server's workers.
 * A telemetry failure must never change a write receipt.
 */
final readonly class Metrics
{
    public function __construct(private string $file)
    {
    }

    public function observe(string $tool, string $outcome, float $ms): void
    {
        try {
            $file = fopen($this->file, 'c+');
            try {
                flock($file, LOCK_EX);
                $values = self::read(stream_get_contents($file));
                $key = sprintf('{tool="%s",outcome="%s"}', $tool, $outcome);
                [$count, $seconds] = $values[$key] ?? [0, 0];
                $values[$key] = [$count + 1, $seconds + $ms / 1000];
                rewind($file);
                ftruncate($file, 0);
                fwrite($file, json_encode($values));
            } finally {
                fclose($file);
            }
        } catch (Throwable) {
            return;
        }
    }

    /** @return array<string,array{int,float|int}> */
    private static function read(string $raw): array
    {
        $values = [];
        $entries = $raw === '' ? [] : json_decode($raw, true);
        if (!is_array($entries)) {
            return [];
        }
        foreach ($entries as $key => $pair) {
            if (
                is_string($key) && is_array($pair) && is_int($pair[0] ?? null)
                && (is_float($pair[1] ?? null) || is_int($pair[1] ?? null))
            ) {
                $values[$key] = [$pair[0], $pair[1]];
            }
        }
        return $values;
    }

    public function render(): string
    {
        $text = "# TYPE admin_mcp_calls_total counter\n# TYPE admin_mcp_duration_seconds_total counter\n";
        if (!is_file($this->file)) {
            return $text;
        }
        $file = fopen($this->file, 'r');
        try {
            flock($file, LOCK_SH);
            $values = self::read(stream_get_contents($file));
        } finally {
            fclose($file);
        }
        foreach ($values as $labels => [$count, $seconds]) {
            $text .= "admin_mcp_calls_total$labels $count\nadmin_mcp_duration_seconds_total$labels $seconds\n";
        }
        return $text;
    }
}
