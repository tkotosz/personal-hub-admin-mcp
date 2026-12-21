<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Infrastructure\Operations;
use RuntimeException;

final readonly class Catalog
{
    public function __construct(private Operations $operations)
    {
    }

    /** @return array<string, Tool> */
    public static function tools(): array
    {
        $tools = [
            new Tools\Search(), new Tools\ActivityStatistics(), new Tools\GetSpending(),
            new Tools\GetAgenda(), new Tools\SetReminder(), new Tools\CompleteReminder(), new Tools\SnoozeReminder(),
            new Tools\GetContext(), new Tools\Remember(),
        ];
        $byName = [];
        foreach ($tools as $tool) {
            $byName[$tool->name()] = $tool;
        }
        return $byName;
    }

    public static function document(Tool $tool): string
    {
        return Operations::document($tool->operation());
    }

    public static function id(Tool $tool): string
    {
        return 'sha256:' . hash('sha256', self::document($tool));
    }

    /** @return non-empty-array<string, Tool> */
    public function enabled(): array
    {
        $documents = $this->operations->documents();
        $enabled = array_filter(self::tools(), static fn(Tool $tool) => isset($documents[self::id($tool)]));
        if ($enabled === [] || count($enabled) !== count($documents)) {
            throw new RuntimeException('Manifest mismatch');
        }
        return $enabled;
    }
}
