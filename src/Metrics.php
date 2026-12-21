<?php
declare(strict_types=1);

namespace App;

/** Bounded counters shared by local PHP workers. No request values or durable state. */
final class Metrics
{
    private static function file(): string
    {
        return dirname(__DIR__).'/var/metrics.json';
    }

    public static function observe(string $tool, string $outcome, float $ms): void
    {
        $file = @fopen(self::file(), 'c+');
        if (!$file) return;
        try {
            if (!flock($file, LOCK_EX)) return;
            $values = json_decode(stream_get_contents($file), true) ?: [];
            $key = sprintf('{tool="%s",outcome="%s"}', $tool, $outcome);
            $values[$key] ??= [0, 0];
            ++$values[$key][0];
            $values[$key][1] += $ms / 1000;
            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($values));
        } finally {
            fclose($file);
        }
    }

    public static function render(): string
    {
        $file = @fopen(self::file(), 'r');
        $text = "# TYPE admin_mcp_calls_total counter\n# TYPE admin_mcp_duration_seconds_total counter\n";
        if (!$file) return $text;
        flock($file, LOCK_SH);
        $values = json_decode(stream_get_contents($file), true) ?: [];
        fclose($file);
        foreach ($values as $labels => [$count, $seconds]) {
            $text .= "admin_mcp_calls_total$labels $count\nadmin_mcp_duration_seconds_total$labels $seconds\n";
        }
        return $text;
    }
}
