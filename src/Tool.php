<?php
declare(strict_types=1);

namespace App;

interface Tool
{
    public function name(): string;
    public function description(): string;
    public function inputSchema(): array;
    public function outputSchema(): array;
    public function readOnly(): bool;
    public function operation(): string;
    public function run(Gateway $gateway, array $arguments): array;
}
