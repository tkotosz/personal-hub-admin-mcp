<?php

declare(strict_types=1);

namespace App\Application\ReviewPile\Component;

use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

final readonly class CheckPile
{
    public const string SERVICE_PATTERN = '^[a-z0-9-]{1,50}$';

    public function __invoke(Input $input): Input|Problem
    {
        $service = $input->data['service'] ?? null;
        if (
            $service !== null && (!is_string($service) || preg_match(
                '~' . self::SERVICE_PATTERN . '~D',
                $service
            ) !== 1)
        ) {
            return new Problem('invalid_input', 'service must be a service name: lowercase letters, digits and -.');
        }
        $first = $input->data['first'] ?? 20;
        if (!is_int($first) || $first < 1 || $first > 50) {
            return new Problem('invalid_input', 'first must be between 1 and 50.');
        }
        $after = $input->data['after'] ?? null;
        if ($after !== null && MemoryFields::text($after, 'after', 500) instanceof Problem) {
            return new Problem('invalid_input', 'after must be the cursor of the previous page.');
        }

        return new Input(['service' => $service, 'first' => $first, 'after' => $after]);
    }
}
