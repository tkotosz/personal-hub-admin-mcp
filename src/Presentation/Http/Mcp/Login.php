<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Infrastructure\Auth\Guard;
use Closure;

final readonly class Login
{
    /** @param Closure():Guard $create */
    public function __construct(private Closure $create)
    {
    }

    public function guard(): Guard
    {
        return ($this->create)();
    }
}
