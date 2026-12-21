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
    /** A write that changes or ends what is there (not only adds): clients may ask before calling it. */
    public function destructive(): bool;
    /** Calling it again with the same arguments has no further effect (a key, an occurrence token). */
    public function idempotent(): bool;
    /** The registered gateway operation: operations/<name>.graphql, listed in the manifest. */
    public function operation(): string;
    /** @return class-string the use case a call runs */
    public function useCase(): string;
}
