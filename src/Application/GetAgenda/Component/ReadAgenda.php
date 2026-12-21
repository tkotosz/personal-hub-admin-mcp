<?php

declare(strict_types=1);

namespace App\Application\GetAgenda\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Safe\DateTimeImmutable;

final readonly class ReadAgenda
{
    public function __construct(private Gateway $gateway, private DateTimeZone $zone, private ClockInterface $clock)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('GetAgenda', $input->data);
        if ($result instanceof Problem) {
            return $result;
        }
        $agenda = $result->data['automationAgenda'] ?? null;
        if (
            !is_array($agenda) || !is_array($agenda['nodes'] ?? null)
            || !is_int($agenda['totalCount'] ?? null) || !is_array($agenda['pageInfo'] ?? null)
        ) {
            return new Problem('unavailable', 'The agenda is unavailable. Try again shortly.');
        }
        if (($agenda['userErrors'] ?? []) !== []) {
            return new Problem('invalid_input', 'The agenda request was refused. Check the date range.');
        }
        $now = $this->clock->now();
        $nodes = [];
        foreach ($agenda['nodes'] as $row) {
            if (!is_array($row) || !is_string($row['dueAt'] ?? null)) {
                return new Problem('unavailable', 'An occurrence is missing its due time.');
            }
            $row['overdue'] = ($row['status'] ?? null) === 'OPEN' && new DateTimeImmutable($row['dueAt']) < $now;
            $nodes[] = $row;
        }
        return new Reply([
            'from' => $input->data['from'], 'to' => $input->data['to'], 'zone' => $this->zone->getName(),
            'nodes' => $nodes, 'totalCount' => $agenda['totalCount'], 'pageInfo' => $agenda['pageInfo'],
        ]);
    }
}
