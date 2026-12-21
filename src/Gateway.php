<?php
declare(strict_types=1);

namespace App;

interface Gateway
{
    /** Returns the GraphQL data object or throws ToolError. */
    public function execute(string $operation, array $variables): array;
}
