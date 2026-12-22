<?php

declare(strict_types=1);

namespace App\Application\LoadMind\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\GuidanceRows;
use App\Application\Shared\MemoryRows;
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
        $rules = GuidanceRows::read($result->data['rules'] ?? null);
        $skills = GuidanceRows::read($result->data['skills'] ?? null);
        $core = $result->data['brainCore'] ?? null;
        if ($rules === null || $skills === null || !is_array($core) || !is_array($core['memories'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        return new Reply([
            'rules' => self::inForce($rules),
            'knowledge' => MemoryRows::each($core['memories'], static fn(array $memory): array => [
                'memoryId' => $memory['memoryId'] ?? null, 'kind' => $memory['kind'] ?? null,
                'title' => $memory['title'] ?? null, 'appliesWhen' => $memory['appliesWhen'] ?? null,
                'text' => $memory['text'] ?? null, 'isCut' => ($memory['isCut'] ?? null) === true,
            ]),
            'skills' => self::inForce($skills),
            'waitingForApproval' => count(array_filter(
                [...$rules, ...$skills],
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
