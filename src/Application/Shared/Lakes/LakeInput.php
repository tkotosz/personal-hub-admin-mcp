<?php

declare(strict_types=1);

namespace App\Application\Shared\Lakes;

/** What the tools for lakes are given, where the trips service wants it in another way. */
final readonly class LakeInput
{
    /** The most rides a lap is made of. */
    public const int MAX_RIDES = 60;

    /**
     * A text given as null is taken away: the service does that when it is given an empty one.
     *
     * @param array<string, mixed> $given what was checked, without what is null
     * @param array<string, mixed> $data as the agent gave it
     * @param list<string> $texts
     * @return array<string, mixed>
     */
    public static function withTextsTakenAway(array $given, array $data, array $texts): array
    {
        foreach ($texts as $text) {
            if (array_key_exists($text, $data) && $data[$text] === null) {
                $given[$text] = '';
            }
        }

        return $given;
    }
}
