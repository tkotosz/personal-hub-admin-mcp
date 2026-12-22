<?php

declare(strict_types=1);

namespace App\Application\SaveGuidance\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\GuidanceRows;
use App\Application\Shared\MemoryFields;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveForApproval
{
    public const array ROLES = ['CORE', 'SKILL'];

    /** The parts of guidance and how long each may be; a core memory's text is shorter still (Brain says so). */
    public const array PARTS = [
        'name' => 100, 'appliesWhen' => 1000, 'why' => 1000, 'text' => 30000, 'origin' => MemoryFields::MAX_ORIGIN,
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $save = self::save($input->data);
        if ($save instanceof Problem) {
            return $save;
        }
        $payload = BrainPayload::read(
            $this->gateway->execute('SaveGuidance', ['input' => $save]),
            'saveBrainGuidance',
            true,
        );
        if ($payload instanceof Problem) {
            return $payload;
        }
        $saved = $payload['guidance'] ?? null;
        if (!is_array($saved) || !is_string($saved['memoryId'] ?? null) || !is_bool($saved['waits'] ?? null)) {
            return BrainPayload::unconfirmed(true);
        }
        $current = $saved['current'] ?? null;
        return new Reply([
            'memoryId' => $saved['memoryId'],
            'role' => $save['role'],
            'name' => is_array($current) ? $current['name'] ?? null : null,
            'waitsForApproval' => $saved['waits'],
            'anEarlierVersionIsInForce' => ($saved['inForce'] ?? null) !== null,
            'adminPath' => GuidanceRows::ADMIN_PATH,
            'actionId' => $payload['actionId'] ?? null,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>|Problem
     */
    private static function save(array $data): array|Problem
    {
        $role = $data['role'] ?? null;
        if (!is_string($role) || !in_array($role, self::ROLES, true)) {
            return new Problem('invalid_input', 'role must be CORE or SKILL.');
        }
        $save = ['role' => $role];
        if (isset($data['memoryId'])) {
            $memory = BrainMemoryId::fromAnyMind($data['memoryId']);
            if ($memory instanceof Problem) {
                return $memory;
            }
            $save['memoryId'] = $memory->asString();
        } elseif (!isset($data['name'])) {
            return new Problem('invalid_input', 'name is needed for new guidance; memoryId to change some.');
        }
        foreach (self::PARTS as $part => $longest) {
            if (isset($data[$part])) {
                $text = MemoryFields::text($data[$part], $part, $longest);
                if ($text instanceof Problem) {
                    return $text;
                }
                $save[$part] = $text;
            }
        }
        return $save;
    }
}
