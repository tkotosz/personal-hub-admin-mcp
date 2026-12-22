<?php

declare(strict_types=1);

namespace App\Application\LoadMind\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\GuidanceRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadMind
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('LoadMind', []);
        if ($result instanceof Problem) {
            return $result;
        }
        $core = GuidanceRows::read($result->data['core'] ?? null);
        $skills = GuidanceRows::read($result->data['skills'] ?? null);
        if ($core === null || $skills === null) {
            return BrainPayload::unconfirmed(false);
        }
        return new Reply([
            'core' => self::inForce($core),
            'skills' => self::inForce($skills),
            'waitingForApproval' => count(array_filter(
                [...$core, ...$skills],
                static fn(array $row): bool => $row['waits'],
            )),
            'adminPath' => GuidanceRows::ADMIN_PATH,
        ]);
    }

    /**
     * @param list<array{memoryId: string, waits: bool, inForce: array<string, mixed>|null, row: array<mixed>}> $rows
     * @return list<array<string, mixed>>
     */
    private static function inForce(array $rows): array
    {
        $given = [];
        foreach ($rows as $row) {
            if ($row['inForce'] !== null) {
                $given[] = [
                    'memoryId' => $row['memoryId'],
                    ...$row['inForce'],
                    'newerVersionWaits' => $row['waits'],
                ];
            }
        }
        return $given;
    }
}
