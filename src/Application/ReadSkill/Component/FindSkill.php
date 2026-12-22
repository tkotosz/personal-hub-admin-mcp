<?php

declare(strict_types=1);

namespace App\Application\ReadSkill\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\GuidanceRows;
use App\Application\Shared\MemoryFields;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class FindSkill
{
    public const int MAX_NAME = 100;

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $name = MemoryFields::text($input->data['name'] ?? null, 'name', self::MAX_NAME);
        if ($name instanceof Problem) {
            return $name;
        }
        $result = $this->gateway->execute('ReadSkill', ['name' => $name]);
        if ($result instanceof Problem) {
            return $result;
        }
        $rows = GuidanceRows::read($result->data['brainGuidance'] ?? null);
        if ($rows === null) {
            return BrainPayload::unconfirmed(false);
        }
        // the one in force first: a skill that only waits to take a name must not hide it
        usort($rows, static fn(array $a, array $b): int => ($b['inForce'] !== null) <=> ($a['inForce'] !== null));
        $skill = $rows[0] ?? null;
        if ($skill === null) {
            return new Problem('not_found', "There is no skill called \"$name\". load_mind lists the skills.");
        }
        $current = GuidanceRows::text($skill['row']['current'] ?? null);
        if ($current === null) {
            return BrainPayload::unconfirmed(false);
        }
        return new Reply([
            'memoryId' => $skill['memoryId'],
            'approvedAt' => $skill['row']['approvedAt'] ?? null,
            'skill' => $skill['inForce'],
            'notApproved' => $skill['waits'] ? $current : null,
        ]);
    }
}
