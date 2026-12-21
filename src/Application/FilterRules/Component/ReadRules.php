<?php

declare(strict_types=1);

namespace App\Application\FilterRules\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\Intake;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

use function Safe\preg_match;

final readonly class ReadRules
{
    /** The brain gives every rule at once: the newest of them, this many. */
    public const int MOST = 100;

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $service = $input->data['service'] ?? null;
        if ($service !== null && (!is_string($service) || preg_match('~^[a-z0-9-]{1,50}$~D', $service) !== 1)) {
            return new Problem('invalid_input', 'service must be a service name: lowercase letters, digits and -.');
        }
        $result = $this->gateway->execute('FilterRules', ['service' => $service]);
        if ($result instanceof Problem) {
            return $result;
        }
        $rules = $result->data['brainFilterRules'] ?? null;
        if (!is_array($rules) || !array_is_list($rules)) {
            return BrainPayload::unconfirmed(false);
        }
        $nodes = [];
        foreach (array_slice($rules, 0, self::MOST) as $rule) {
            if (is_array($rule) && is_string($rule['id'] ?? null)) {
                $nodes[] = Intake::rule($rule);
            }
        }

        return new Reply(['nodes' => $nodes, 'totalCount' => count($rules), 'truncated' => count($rules) > self::MOST]);
    }
}
