<?php
declare(strict_types=1);

namespace App;

final class ToolError extends \RuntimeException
{
    public function __construct(public readonly string $kind, string $safeMessage)
    {
        parent::__construct($safeMessage);
    }
}
