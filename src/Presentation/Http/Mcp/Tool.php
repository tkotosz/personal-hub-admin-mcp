<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

interface Tool
{
    public function name(): string;
    public function description(): string;
    /** @return array<string, mixed> */
    public function inputSchema(): array;
    /** @return array<string, mixed> */
    public function outputSchema(): array;
    public function readOnly(): bool;
    public function operation(): string;
}
