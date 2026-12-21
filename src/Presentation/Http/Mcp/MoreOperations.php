<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

/**
 * A tool that carries out one change as several registered mutations (a memory made, then its aliases
 * and links added). Its own operation (Tool::operation()) is the first; these are the others it may
 * call. The manifest lists them all, and a tool is enabled only when it has all of them.
 */
interface MoreOperations
{
    /** @return list<string> operations/<name>.graphql */
    public function moreOperations(): array;
}
