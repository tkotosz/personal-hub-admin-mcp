<?php
declare(strict_types=1);

namespace App;

use App\Tools\{Search,ActivityStatistics,GetSpending,GetAgenda,SetReminder,CompleteReminder,SnoozeReminder};

final class Catalog
{
    /** @return array<string,Tool> */
    public static function tools(string $zone): array
    {
        new \DateTimeZone($zone);
        $tools = [new Search(), new ActivityStatistics(), new GetSpending(),
            new GetAgenda($zone), new SetReminder($zone), new CompleteReminder($zone), new SnoozeReminder($zone),
            new Tools\GetContext(), new Tools\Remember()];
        $byName = [];
        foreach ($tools as $tool) {
            $byName[$tool->name()] = $tool;
        }
        return $byName;
    }

    public static function document(Tool $tool): string
    {
        return file_get_contents(dirname(__DIR__).'/operations/'.$tool->operation().'.graphql');
    }

    public static function id(Tool $tool): string
    {
        return 'sha256:'.hash('sha256', self::document($tool));
    }

    /** Only advertise tools registered against the selected schema at build time. */
    public static function enabled(string $zone, string $manifest): array
    {
        $data = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
        $enabled = array_filter(self::tools($zone), fn(Tool $tool) => ($data['operations'][self::id($tool)] ?? null) === self::document($tool));
        if (($data['version'] ?? null) !== 1 || !$enabled || count($enabled) !== count($data['operations'])) {
            throw new \RuntimeException('Manifest mismatch');
        }
        return $enabled;
    }
}
