<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

/**
 * A tool that makes something public, or ends a public link: a person has to say yes to every call. Being
 * destructive alone is not enough, as a client may offer "always allow" for that or skip the question in some
 * modes. Claude Code asks on each call of a tool with this mark, whatever its rules and modes say
 * (https://code.claude.com/docs/en/mcp, "Require approval for a specific tool"); another client may not know it.
 */
interface AsksEveryTime
{
    public const array META = ['anthropic/requiresUserInteraction' => true];
}
